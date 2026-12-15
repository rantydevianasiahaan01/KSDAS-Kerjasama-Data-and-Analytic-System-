import { useId } from 'react';
import { FloatingFocusManager, FloatingOverlay, FloatingPortal, useDismiss, useFloating, useInteractions, useRole } from '@floating-ui/react';
import NaskahIcon from './NaskahIcon';
import PdfFrame from './PdfFrame';

/**
 * Pratinjau isi PDF naskah / adendum memakai penampil PDF bawaan browser (BUG-020).
 * Belum ada node Figma untuk dialog ini; gaya mengikuti dialog Modul B lain.
 *
 * Props: `pdf` ({ name, downloadUrl }), `title`, `onClose()`.
 */
export default function PdfPreviewDialog({ pdf, title, onClose }) {
    const titleId = useId();

    const {
        refs: { setFloating },
        context,
    } = useFloating({ open: true, onOpenChange: (open) => !open && onClose() });
    const { getFloatingProps } = useInteractions([useDismiss(context), useRole(context, { role: 'dialog' })]);

    return (
        <FloatingPortal>
            <FloatingOverlay lockScroll className="z-50 grid place-items-center bg-(--modul-b-overlay-modal) p-6 max-sm:p-3">
                <FloatingFocusManager context={context}>
                    <div
                        ref={setFloating}
                        aria-labelledby={titleId}
                        {...getFloatingProps()}
                        className="flex h-[calc(100vh-48px)] w-[960px] max-w-full flex-col overflow-hidden rounded-[9px] bg-surface font-inter shadow-(--modul-b-shadow-modal)"
                    >
                        <header className="flex items-center justify-between gap-4 border-b border-divider px-5 py-3">
                            <div className="min-w-0">
                                <h2 id={titleId} className="truncate text-[14px] font-bold text-fg">
                                    {title}
                                </h2>
                                <p className="truncate text-[11px] text-fg-subtle">{pdf.name}</p>
                            </div>
                            <div className="flex shrink-0 items-center gap-2">
                                <a
                                    href={pdf.downloadUrl}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="inline-flex h-[34px] items-center gap-1.5 rounded-[7px] border border-border bg-surface px-3.5 text-[12px] font-bold text-menu-fg hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link"
                                >
                                    <NaskahIcon name="download" size={12} /> Unduh
                                </a>
                                <button type="button" aria-label="Tutup pratinjau" onClick={onClose} className="inline-flex size-[34px] items-center justify-center rounded-[7px] text-fg-subtle hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link">
                                    <NaskahIcon name="x" size={15} />
                                </button>
                            </div>
                        </header>
                        <div className="min-h-0 flex-1 bg-(--modul-b-preview-bg)">
                            <PdfFrame pdf={pdf} />
                        </div>
                    </div>
                </FloatingFocusManager>
            </FloatingOverlay>
        </FloatingPortal>
    );
}
