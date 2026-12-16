import { useCallback, useEffect, useId, useLayoutEffect, useRef, useState } from 'react';
import Icon from '../icons/Icon';

const TOP = 71; // posisi kartu di Figma (frame #10)

function measure(ref) {
    const rect = ref?.current?.getBoundingClientRect();
    return rect ? { left: rect.left, top: rect.top, width: rect.width, height: rect.height } : null;
}

/**
 * Modal tanpa backdrop gelap (frame #10 "Tambahkan Hak Akses").
 * - `<dialog>` + showModal(): fokus terkunci di dalam modal, Esc menutup.
 * - Kartu dipusatkan pada `boundsRef` (area konten), bukan viewport.
 * - `backAnchorRef`: posisi tombol kembali (chevron) di samping judul halaman.
 */
export default function Modal({ open, onClose, title, children, footer, boundsRef, backAnchorRef, width = 687 }) {
    const dialogRef = useRef(null);
    const titleId = useId();
    const [layout, setLayout] = useState({ bounds: null, anchor: null });

    const update = useCallback(() => setLayout({ bounds: measure(boundsRef), anchor: measure(backAnchorRef) }), [boundsRef, backAnchorRef]);

    useEffect(() => {
        const dialog = dialogRef.current;
        if (!dialog) return undefined;
        if (open && !dialog.open) dialog.showModal();
        if (!open && dialog.open) dialog.close();
        if (!open) return undefined;

        const root = document.documentElement;
        const previous = root.style.overflow;
        root.style.overflow = 'hidden';
        return () => {
            root.style.overflow = previous;
        };
    }, [open]);

    useLayoutEffect(() => {
        if (!open) return undefined;
        const raf = window.requestAnimationFrame(update);
        window.addEventListener('resize', update);
        return () => {
            window.cancelAnimationFrame(raf);
            window.removeEventListener('resize', update);
        };
    }, [open, update]);

    const { bounds, anchor } = layout;
    const ready = !boundsRef || bounds !== null;
    const cardWidth = bounds ? Math.min(width, bounds.width - 48) : width;
    const cardLeft = bounds ? bounds.left + (bounds.width - cardWidth) / 2 : undefined;

    return (
        <dialog
            ref={dialogRef}
            aria-labelledby={titleId}
            onCancel={(event) => {
                event.preventDefault();
                onClose();
            }}
            className="fixed inset-0 m-0 h-screen max-h-none w-screen max-w-none bg-transparent p-0 backdrop:bg-transparent"
        >
            {open && ready ? (
                <>
                    {anchor ? (
                        <button
                            type="button"
                            onClick={onClose}
                            aria-label="Kembali"
                            title="Kembali"
                            className="fixed inline-flex items-center justify-center rounded-control-sm text-fg hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link"
                            style={{ left: anchor.left, top: anchor.top, width: anchor.width, height: anchor.height }}
                        >
                            <Icon name="chevronBack" size={anchor.height} />
                        </button>
                    ) : null}
                    <div
                        className="fixed flex flex-col overflow-hidden rounded-table border-[3px] border-border bg-surface"
                        style={{
                            left: cardLeft ?? '50%',
                            transform: cardLeft === undefined ? 'translateX(-50%)' : undefined,
                            top: TOP,
                            width: cardWidth,
                            maxHeight: `calc(100vh - ${TOP + 32}px)`,
                        }}
                    >
                        <h2 id={titleId} className="m-0 flex h-[50px] shrink-0 items-center justify-center bg-hero text-[20px] leading-none font-bold text-on-primary">
                            {title}
                        </h2>
                        <div className="min-h-0 flex-1 overflow-y-auto px-[18px] pt-[27px] pb-[28px]">{children}</div>
                        {footer ? <div className="flex shrink-0 justify-end gap-3 border-t border-divider px-[18px] py-4">{footer}</div> : null}
                    </div>
                </>
            ) : null}
        </dialog>
    );
}
