import { useEffect, useId, useRef } from 'react';
import UiIcon from '../icons/UiIcon';

/**
 * Modal terpusat dengan latar redup (admin.pdf: Edit Pejabat, Edit Fakultas, Tambah Akses).
 * - `<dialog>` + showModal(): fokus terkunci di dalam modal.
 * - Esc menutup modal, kecuali sudah ditangani popover di dalamnya (event.defaultPrevented).
 * - `badge`: chip di samping judul; `note`: teks kecil di kiri footer.
 * - `dim={false}`: latar tidak digelapkan (halaman Panduan & SOP).
 */
export default function Dialog({ open, onClose, title, description, badge, note, actions, children, width = 520, dim = true }) {
    const dialogRef = useRef(null);
    const titleId = useId();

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

    return (
        <dialog
            ref={dialogRef}
            aria-labelledby={titleId}
            onCancel={(event) => event.preventDefault()}
            onKeyDown={(event) => {
                if (event.key === 'Escape' && !event.defaultPrevented) {
                    event.preventDefault();
                    onClose();
                }
            }}
            onMouseDown={(event) => {
                // Klik di latar (di luar kartu) menutup modal.
                if (event.target === dialogRef.current) onClose();
            }}
            className={`m-auto max-h-[calc(100dvh-24px)] w-[calc(100vw-24px)] overflow-visible rounded-dialog bg-transparent p-0 text-fg ${dim ? 'backdrop:bg-[rgb(15_23_42/0.38)]' : 'backdrop:bg-transparent'}`}
            style={{ maxWidth: width }}
        >
            {open ? (
                <div className="flex max-h-[calc(100dvh-24px)] flex-col overflow-hidden rounded-dialog border border-border-soft bg-surface shadow-popover">
                    <div className="flex shrink-0 items-start gap-3 border-b border-divider px-6 pt-5 pb-4">
                        <div className="min-w-0 flex-1">
                            <div className="flex flex-wrap items-center gap-x-3 gap-y-1.5">
                                <h2 id={titleId} className="text-[18px] leading-6 font-bold text-fg">
                                    {title}
                                </h2>
                                {badge}
                            </div>
                            {description ? <p className="mt-1 text-[12.5px] leading-5 text-fg-subtle">{description}</p> : null}
                        </div>
                        <button
                            type="button"
                            onClick={onClose}
                            aria-label="Tutup"
                            title="Tutup"
                            className="-mr-1.5 inline-flex size-8 shrink-0 items-center justify-center rounded-full text-fg-subtle hover:bg-surface-muted hover:text-fg focus-visible:outline-2 focus-visible:outline-link"
                        >
                            <UiIcon name="x" size={18} />
                        </button>
                    </div>
                    <div className="min-h-0 flex-1 overflow-y-auto px-6 py-5">{children}</div>
                    {actions ? (
                        <div className="flex shrink-0 flex-wrap items-center justify-between gap-3 border-t border-divider px-6 py-4">
                            <p className="text-[11.5px] text-fg-subtle">{note}</p>
                            <div className="ml-auto flex items-center gap-2.5">{actions}</div>
                        </div>
                    ) : null}
                </div>
            ) : null}
        </dialog>
    );
}

/** Chip di samping judul modal, mis. "Wakil Rektor I · 2025–2029". */
export function DialogBadge({ tone = 'info', children }) {
    const tones = {
        info: 'bg-surface-selected text-fg',
        warning: 'bg-warning-icon-bg text-warning-icon',
    };
    return <span className={`inline-flex h-6 items-center rounded-full px-2.5 text-[11px] font-semibold whitespace-nowrap ${tones[tone]}`}>{children}</span>;
}
