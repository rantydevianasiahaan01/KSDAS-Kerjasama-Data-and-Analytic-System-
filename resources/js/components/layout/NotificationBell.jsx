import { useState } from 'react';
import { autoUpdate, flip, FloatingFocusManager, offset, shift, useClick, useDismiss, useFloating, useInteractions, useRole } from '@floating-ui/react';
import Icon from '../icons/Icon';
import Button from '../ui/Button';
import Dialog from '../ui/Dialog';
import { formatRelative, initialOf } from '../../lib/format';
import { useClock } from '../../hooks/useClock';

/**
 * Modul C (US-5.4): notifikasi komentar ketidaksesuaian baru. Centang = komentar "Sudah Ditindaklanjuti"
 * (PATCH /modul-c/komentar/{commentId}/tindaklanjuti; endpoint itu juga menandai notifikasinya terbaca).
 * Notifikasi lain tetap memakai /module-a/notifications/{id}/read.
 * N7 (audit, keputusan PM 14/12 pilihan B): tindak lanjut komentar TIDAK lagi terjadi saat baris diklik. Hanya tombol
 * centang yang menindaklanjuti, dan selalu lewat dialog konfirmasi, karena statusnya tidak bisa dibatalkan.
 */
const isCommentFollowUp = (item) => item.type === 'KOMENTAR_BARU' && Boolean(item.commentId);

const patch = (url) =>
    fetch(url, {
        method: 'PATCH',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '',
        },
    });

async function markNotificationRead(id) {
    const response = await patch(`/module-a/notifications/${encodeURIComponent(id)}/read`);
    if (!response.ok) {
        throw new Error(`Notification update failed with status ${response.status}`);
    }
}

async function followUpComment(notification) {
    const response = await patch(`/modul-c/komentar/${encodeURIComponent(notification.commentId)}/tindaklanjuti`);
    const body = await response.json().catch(() => null);
    if (body?.ok === true) {
        return;
    }
    if (response.status === 404) {
        await markNotificationRead(notification.id);
        return;
    }
    const error = new Error(`Comment follow-up failed with status ${response.status}`);
    error.userMessage = body?.message;
    throw error;
}

/** Avatar inisial + teks + waktu satu notifikasi (sama untuk semua jenis notifikasi). */
function NotificationText({ item, now }) {
    return (
        <>
            <span aria-hidden="true" className="mt-2 flex size-[21px] shrink-0 items-center justify-center rounded-full bg-avatar text-[10px] font-bold text-on-primary">
                {initialOf(item.actor.name)}
            </span>
            <span className="min-w-0 flex-1">
                <span className="block text-xs leading-snug text-fg-ink">
                    <strong>
                        {item.actor.name} {item.action} {item.target}
                    </strong>{' '}
                    &rdquo;{item.excerpt}&rdquo;
                </span>
                <time dateTime={item.createdAt} className="mt-1 block text-[11px] leading-none text-fg-subtle">
                    {formatRelative(item.createdAt, now)}
                </time>
            </span>
        </>
    );
}

const ROW = 'flex w-full items-start gap-3 px-[11px] pt-1 pb-[5px] text-left';

/**
 * Panel notifikasi (frame #3). Item unread berlatar `surface-muted`; centang abu saat belum, hijau saat sudah.
 * - `onRead(id)`: notifikasi biasa, seluruh baris = tombol tandai dibaca (tidak berubah).
 * - `onFollowUp(id)`: notifikasi komentar (N7): baris tidak bisa diklik; hanya tombol centang yang memanggil ini
 *   (NotificationBell lalu membuka dialog konfirmasi). Bawaan = `onRead`, untuk pemakai lama tanpa prop ini.
 */
export function NotificationPanel({ notifications, onRead, onFollowUp = onRead, readError }) {
    const now = useClock(60_000);

    return (
        <div className="flex max-h-[371px] w-[377px] max-w-[calc(100vw-16px)] flex-col overflow-hidden rounded-control-sm border-2 border-border bg-surface">
            <h2 className="flex h-[34px] shrink-0 items-center border-b-2 border-border px-[13px] text-[15px] leading-none font-bold text-fg-ink">Notification</h2>
            {readError ? <p role="alert" className="border-b border-border px-3 py-2 text-xs text-danger">{readError}</p> : null}
            {notifications.length ? (
                <ul className="min-h-0 overflow-y-auto">
                    {notifications.map((item) => (
                        <li key={item.id} className="border-b border-border last:border-b-0">
                            {isCommentFollowUp(item) ? (
                                <div className={`${ROW} ${item.read ? '' : 'bg-surface-muted'}`}>
                                    <NotificationText item={item} now={now} />
                                    {item.read ? (
                                        <Icon name="checkCircle" size={18} className="mt-2 text-success-strong" title="Sudah ditindaklanjuti" />
                                    ) : (
                                        // Tombol 26 px; margin negatif agar ikon 18 px tetap di posisi yang sama dengan ikon baris lain.
                                        <button
                                            type="button"
                                            onClick={() => onFollowUp(item.id)}
                                            aria-label={`Tandai komentar ${item.actor.name} sudah ditindaklanjuti`}
                                            title="Tandai sudah ditindaklanjuti"
                                            className="-mr-1 mt-1 inline-flex size-[26px] shrink-0 items-center justify-center rounded-full text-fg-subtle hover:bg-surface hover:text-success-strong focus-visible:outline-2 focus-visible:outline-link"
                                        >
                                            <Icon name="checkCircle" size={18} />
                                        </button>
                                    )}
                                </div>
                            ) : (
                                <button
                                    type="button"
                                    onClick={() => onRead(item.id)}
                                    className={`${ROW} hover:bg-surface-muted focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-link ${item.read ? '' : 'bg-surface-muted'}`}
                                >
                                    <NotificationText item={item} now={now} />
                                    <Icon name="checkCircle" size={18} className={`mt-2 ${item.read ? 'text-success-strong' : 'text-fg-subtle'}`} title={item.read ? 'Sudah dibaca' : 'Belum dibaca'} />
                                </button>
                            )}
                        </li>
                    ))}
                </ul>
            ) : (
                <p className="px-4 py-8 text-center text-[13px] text-fg-muted">Belum ada notifikasi.</p>
            )}
        </div>
    );
}

/**
 * Konfirmasi tindak lanjut komentar (N7, pilihan B). ASUMSI: dialog ini tidak ada di desain; memakai ui/Dialog seperti
 * dialog Ubah Password di header. Isi kalimat sesuai perilaku BE (NaskahCommentController::followUp): status menjadi
 * "Sudah Ditindaklanjuti", pelapor diberi tahu, dan tidak ada cara membatalkan.
 */
function FollowUpDialog({ notification, busy, onConfirm, onClose }) {
    // Esc cukup menutup dialog: tidak diteruskan ke dokumen, agar panel notifikasi di belakangnya tidak ikut tertutup.
    return (
        <div onKeyDown={(event) => event.key === 'Escape' && event.stopPropagation()}>
            <Dialog
                open={notification !== null}
                onClose={busy ? () => {} : onClose}
                title="Tandai sudah ditindaklanjuti?"
                width={440}
                actions={
                    <>
                        <Button variant="ghost" size="sm" onClick={onClose} disabled={busy}>
                            Batal
                        </Button>
                        <Button size="sm" onClick={onConfirm} disabled={busy} aria-busy={busy || undefined}>
                            {busy ? 'Menyimpan…' : 'Ya, tandai'}
                        </Button>
                    </>
                }
            >
                {notification ? (
                    <div className="flex flex-col gap-3 text-[13px] leading-5 text-fg">
                        <p>
                            Komentar dari <strong>{notification.actor.name}</strong> akan ditandai &ldquo;Sudah Ditindaklanjuti&rdquo; dan pelapor akan diberi tahu.
                        </p>
                        {notification.excerpt ? <p className="rounded-control-sm bg-surface-muted px-3 py-2 text-[12px] text-fg-muted">&ldquo;{notification.excerpt}&rdquo;</p> : null}
                        <p className="text-[12px] text-fg-subtle">Status ini tidak dapat dibatalkan.</p>
                    </div>
                ) : null}
            </Dialog>
        </div>
    );
}

export default function NotificationBell({ notifications: initial = [] }) {
    const [notifications, setNotifications] = useState(initial);
    const [open, setOpen] = useState(false);
    const [readError, setReadError] = useState('');
    // Notifikasi komentar yang sedang dikonfirmasi (N7); null = dialog tertutup.
    const [confirmingId, setConfirmingId] = useState(null);
    const [saving, setSaving] = useState(false);
    const { refs: { setReference, setFloating }, floatingStyles, context } = useFloating({
        open,
        onOpenChange: setOpen,
        placement: 'bottom-end',
        strategy: 'fixed',
        middleware: [offset(21), flip({ padding: 8 }), shift({ padding: 8 })],
        whileElementsMounted: autoUpdate,
    });
    // Selama dialog konfirmasi terbuka, klik di dialog tidak menutup panel notifikasi (hasilnya tetap terlihat di panel).
    const { getReferenceProps, getFloatingProps } = useInteractions([useClick(context), useDismiss(context, { enabled: confirmingId === null }), useRole(context, { role: 'dialog' })]);

    const unread = notifications.filter((item) => !item.read).length;
    const confirming = notifications.find((item) => item.id === confirmingId) ?? null;
    const markRead = async (id) => {
        const notification = notifications.find((item) => item.id === id);
        if (!notification || notification.read) {
            return;
        }

        try {
            if (notification.persisted) {
                if (isCommentFollowUp(notification)) {
                    await followUpComment(notification);
                } else {
                    await markNotificationRead(id);
                }
            }
            setNotifications((list) => list.map((item) => (item.id === id ? { ...item, read: true } : item)));
            setReadError('');
        } catch (error) {
            setReadError(error?.userMessage || 'Gagal menyimpan status notifikasi. Silakan coba lagi.');
        }
    };
    // Dialog ditutup setelah mencoba menyimpan; bila gagal, pesannya tampil di panel (readError).
    const confirmFollowUp = async () => {
        setSaving(true);
        await markRead(confirmingId);
        setSaving(false);
        setConfirmingId(null);
    };

    return (
        <>
            <button
                ref={setReference}
                type="button"
                aria-label={unread ? `Notifikasi, ${unread} belum dibaca` : 'Notifikasi'}
                className="relative inline-flex size-9 items-center justify-center rounded-control-sm text-icon hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link"
                {...getReferenceProps()}
            >
                <Icon name="bell" size={21} />
                {unread ? (
                    <span aria-hidden="true" className="absolute top-0.5 right-0.5 flex h-[16px] min-w-[16px] items-center justify-center rounded-full bg-notify px-1 text-[9.5px] leading-none font-bold text-on-primary ring-2 ring-bg">
                        {unread > 9 ? '9+' : unread}
                    </span>
                ) : null}
            </button>
            {open ? (
                <FloatingFocusManager context={context} modal={false} closeOnFocusOut={confirmingId === null}>
                    <div ref={setFloating} style={floatingStyles} className="z-50" aria-label="Notifikasi" {...getFloatingProps()}>
                        <NotificationPanel notifications={notifications} onRead={markRead} onFollowUp={setConfirmingId} readError={readError} />
                    </div>
                </FloatingFocusManager>
            ) : null}
            <FollowUpDialog notification={confirming} busy={saving} onConfirm={confirmFollowUp} onClose={() => setConfirmingId(null)} />
        </>
    );
}
