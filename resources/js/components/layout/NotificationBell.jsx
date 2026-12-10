import { useState } from 'react';
import { autoUpdate, flip, FloatingFocusManager, offset, shift, useClick, useDismiss, useFloating, useInteractions, useRole } from '@floating-ui/react';
import Icon from '../icons/Icon';
import { formatRelative, initialOf } from '../../lib/format';
import { useClock } from '../../hooks/useClock';

/**
 * Modul C (US-5.4): notifikasi komentar ketidaksesuaian baru. Centang = komentar "Sudah Ditindaklanjuti"
 * (PATCH /modul-c/komentar/{commentId}/tindaklanjuti; endpoint itu juga menandai notifikasinya terbaca).
 * Notifikasi lain tetap memakai /module-a/notifications/{id}/read. Dipasang Modul C atas izin Alberto (09/12).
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
        // Komentar sudah dihapus pelapor: cukup tandai notifikasinya terbaca.
        await markNotificationRead(notification.id);
        return;
    }
    const error = new Error(`Comment follow-up failed with status ${response.status}`);
    error.userMessage = body?.message;
    throw error;
}

/** Panel notifikasi (frame #3). Item unread berlatar `surface-muted` dan centang hijau. */
export function NotificationPanel({ notifications, onRead, readError }) {
    const now = useClock(60_000);

    return (
        <div className="flex max-h-[371px] w-[377px] max-w-[calc(100vw-16px)] flex-col overflow-hidden rounded-control-sm border-2 border-border bg-surface">
            <h2 className="flex h-[34px] shrink-0 items-center border-b-2 border-border px-[13px] text-[15px] leading-none font-bold text-fg-ink">Notification</h2>
            {readError ? <p role="alert" className="border-b border-border px-3 py-2 text-xs text-danger">{readError}</p> : null}
            {notifications.length ? (
                <ul className="min-h-0 overflow-y-auto">
                    {notifications.map((item) => (
                        <li key={item.id} className="border-b border-border last:border-b-0">
                            <button
                                type="button"
                                onClick={() => onRead(item.id)}
                                className={`flex w-full items-start gap-3 px-[11px] pt-1 pb-[5px] text-left hover:bg-surface-muted focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-link ${item.read ? '' : 'bg-surface-muted'}`}
                            >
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
                                <Icon
                                    name="checkCircle"
                                    size={18}
                                    className={`mt-2 ${item.read ? 'text-success-strong' : 'text-fg-subtle'}`}
                                    title={isCommentFollowUp(item) ? (item.read ? 'Sudah ditindaklanjuti' : 'Tandai sudah ditindaklanjuti') : item.read ? 'Sudah dibaca' : 'Belum dibaca'}
                                />
                            </button>
                        </li>
                    ))}
                </ul>
            ) : (
                <p className="px-4 py-8 text-center text-[13px] text-fg-muted">Belum ada notifikasi.</p>
            )}
        </div>
    );
}

export default function NotificationBell({ notifications: initial = [] }) {
    const [notifications, setNotifications] = useState(initial);
    const [open, setOpen] = useState(false);
    const [readError, setReadError] = useState('');
    const { refs: { setReference, setFloating }, floatingStyles, context } = useFloating({
        open,
        onOpenChange: setOpen,
        placement: 'bottom-end',
        strategy: 'fixed',
        middleware: [offset(21), flip({ padding: 8 }), shift({ padding: 8 })],
        whileElementsMounted: autoUpdate,
    });
    const { getReferenceProps, getFloatingProps } = useInteractions([useClick(context), useDismiss(context), useRole(context, { role: 'dialog' })]);

    const unread = notifications.filter((item) => !item.read).length;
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
                {/* admin.pdf: badge merah berangka; jumlah juga dibacakan lewat aria-label. */}
                {unread ? (
                    <span aria-hidden="true" className="absolute top-0.5 right-0.5 flex h-[16px] min-w-[16px] items-center justify-center rounded-full bg-notify px-1 text-[9.5px] leading-none font-bold text-on-primary ring-2 ring-bg">
                        {unread > 9 ? '9+' : unread}
                    </span>
                ) : null}
            </button>
            {open ? (
                <FloatingFocusManager context={context} modal={false}>
                    <div ref={setFloating} style={floatingStyles} className="z-50" aria-label="Notifikasi" {...getFloatingProps()}>
                        <NotificationPanel notifications={notifications} onRead={markRead} readError={readError} />
                    </div>
                </FloatingFocusManager>
            ) : null}
        </>
    );
}
