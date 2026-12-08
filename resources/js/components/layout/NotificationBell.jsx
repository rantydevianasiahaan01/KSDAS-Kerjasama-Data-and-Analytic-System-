import { useState } from 'react';
import { autoUpdate, flip, FloatingFocusManager, offset, shift, useClick, useDismiss, useFloating, useInteractions, useRole } from '@floating-ui/react';
import Icon from '../icons/Icon';
import { formatRelative, initialOf } from '../../lib/format';
import { useClock } from '../../hooks/useClock';

/** Panel notifikasi (frame #3). Item unread berlatar `surface-muted` dan centang hijau. */
export function NotificationPanel({ notifications, onRead }) {
    const now = useClock(60_000);

    return (
        <div className="flex max-h-[371px] w-[377px] flex-col overflow-hidden rounded-control-sm border-2 border-border bg-surface">
            <h2 className="flex h-[34px] shrink-0 items-center border-b-2 border-border px-[13px] text-[15px] leading-none font-bold text-fg-ink">Notification</h2>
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
                                    <span className="block text-[10px] leading-[1.054] text-fg-ink">
                                        <strong>
                                            {item.actor.name} {item.action} {item.target}
                                        </strong>{' '}
                                        &rdquo;{item.excerpt}&rdquo;
                                    </span>
                                    <time dateTime={item.createdAt} className="mt-0.5 block text-[6px] leading-none font-light text-fg-ink italic opacity-60">
                                        {formatRelative(item.createdAt, now)}
                                    </time>
                                </span>
                                <Icon name="checkCircle" size={18} className={`mt-2 ${item.read ? 'text-fg-subtle' : 'text-success-strong'}`} title={item.read ? 'Sudah dibaca' : 'Belum dibaca'} />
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

export default function NotificationBell({ notifications: initial }) {
    const [notifications, setNotifications] = useState(initial);
    const [open, setOpen] = useState(false);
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
    const markRead = (id) => setNotifications((list) => list.map((item) => (item.id === id ? { ...item, read: true } : item)));

    return (
        <>
            <button
                ref={setReference}
                type="button"
                aria-label={unread ? `Notifikasi, ${unread} belum dibaca` : 'Notifikasi'}
                className="relative inline-flex size-9 items-center justify-center rounded-control-sm text-(--modul-b-avatar) hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link"
                {...getReferenceProps()}
            >
                <Icon name="bellModulB" size={16} />
                {/* I-15: angka 4px di Figma tidak terbaca; cukup titik, jumlah dibacakan lewat aria-label. */}
                {unread ? <span aria-hidden="true" className="absolute top-[8px] right-[9px] size-[6px] rounded-full bg-notify" /> : null}
            </button>
            {open ? (
                <FloatingFocusManager context={context} modal={false}>
                    <div ref={setFloating} style={floatingStyles} className="z-50" aria-label="Notifikasi" {...getFloatingProps()}>
                        <NotificationPanel notifications={notifications} onRead={markRead} />
                    </div>
                </FloatingFocusManager>
            ) : null}
        </>
    );
}
