import { useId } from 'react';
import { FloatingFocusManager, FloatingOverlay, FloatingPortal, useDismiss, useFloating, useInteractions, useRole } from '@floating-ui/react';

/**
 * Dialog konfirmasi sederhana Modul B (BUG-026 Hapus Draft, BUG-040 Batal form berisi).
 * Gaya sama dengan NaskahDuplicateDialog (modal konfirmasi impor, Figma 2001:3950).
 *
 * Props:
 * - `title`, `children` (isi penjelasan), `confirmLabel`, `cancelLabel`.
 * - `danger`: tombol konfirmasi merah (aksi tidak bisa dibatalkan).
 * - `busy`: sedang memproses (tombol dikunci), `busyLabel`.
 * - `error`: pesan gagal dari induk, tampil di dalam dialog.
 * - `confirmDisabled`: kunci tombol konfirmasi (mis. Draft masih punya turunan).
 * - `onCancel()`, `onConfirm()`.
 */
export default function NaskahConfirmDialog({
    title,
    children,
    confirmLabel = 'Ya',
    cancelLabel = 'Batal',
    danger = false,
    busy = false,
    busyLabel = 'Memproses…',
    error = '',
    confirmDisabled = false,
    onCancel,
    onConfirm,
}) {
    const titleId = useId();
    const descId = useId();

    const {
        refs: { setFloating },
        context,
    } = useFloating({ open: true, onOpenChange: (open) => !open && !busy && onCancel() });
    const { getFloatingProps } = useInteractions([useDismiss(context, { outsidePress: !busy }), useRole(context, { role: 'alertdialog' })]);

    return (
        <FloatingPortal>
            <FloatingOverlay lockScroll className="z-50 grid place-items-center bg-(--modul-b-overlay-modal) p-6">
                <FloatingFocusManager context={context}>
                    <div
                        ref={setFloating}
                        aria-labelledby={titleId}
                        aria-describedby={descId}
                        {...getFloatingProps()}
                        className="w-[420px] max-w-full rounded-[9px] bg-surface px-5 py-[18px] font-inter shadow-(--modul-b-shadow-modal)"
                    >
                        <h2 id={titleId} className="text-[16px] font-bold text-fg">
                            {title}
                        </h2>
                        <div id={descId} className="mt-1.5 text-[12px] leading-relaxed text-fg-subtle">
                            {children}
                        </div>

                        {error ? (
                            <div role="alert" className="mt-3 rounded-[6px] border border-danger bg-danger-soft px-3 py-2 text-[12px] font-semibold text-danger-text">
                                {error}
                            </div>
                        ) : null}

                        <div className="mt-4 flex justify-end gap-2">
                            <button
                                type="button"
                                onClick={onCancel}
                                disabled={busy}
                                className="h-[34px] rounded-[7px] border border-border bg-surface px-4 text-[12px] font-bold text-menu-fg hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link disabled:opacity-50"
                            >
                                {cancelLabel}
                            </button>
                            <button
                                type="button"
                                onClick={onConfirm}
                                disabled={busy || confirmDisabled}
                                className={`h-[34px] rounded-[7px] px-4 text-[12px] font-bold hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link disabled:cursor-not-allowed disabled:opacity-50 ${
                                    danger ? 'bg-danger text-surface' : 'bg-primary text-on-primary'
                                }`}
                            >
                                {busy ? busyLabel : confirmLabel}
                            </button>
                        </div>
                    </div>
                </FloatingFocusManager>
            </FloatingOverlay>
        </FloatingPortal>
    );
}
