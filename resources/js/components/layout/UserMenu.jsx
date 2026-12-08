import { useState } from 'react';
import { autoUpdate, flip, FloatingFocusManager, offset, shift, useClick, useDismiss, useFloating, useInteractions, useRole } from '@floating-ui/react';
import { MaskIcon } from '../icons/Icon';

const roleLabels = { admin: 'Administrator', user: 'Pengguna' };

/**
 * Nama + avatar di header. Menu-nya belum didesain di Figma; berisi tautan keluar,
 * memakai gaya dropdown yang sudah ada. Mode gelap dihapus (permintaan tim 8 Des 2026).
 */
export default function UserMenu({ user, logoutHref }) {
    const [open, setOpen] = useState(false);
    const { refs: { setReference, setFloating }, floatingStyles, context } = useFloating({
        open,
        onOpenChange: setOpen,
        placement: 'bottom-end',
        strategy: 'fixed',
        middleware: [offset(12), flip({ padding: 8 }), shift({ padding: 8 })],
        whileElementsMounted: autoUpdate,
    });
    const { getReferenceProps, getFloatingProps } = useInteractions([useClick(context), useDismiss(context), useRole(context, { role: 'menu' })]);

    return (
        <>
            <button
                ref={setReference}
                type="button"
                aria-label={`Menu akun ${user.name}`}
                className="inline-flex items-center gap-[22px] rounded-control-sm py-1 pl-1 text-fg hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link"
                {...getReferenceProps()}
            >
                {user.initials ? (
                    // Varian Modul B (Figma KSDAS 150:13759–13762): nama + keterangan + avatar inisial.
                    <span className="flex items-center gap-2 font-inter">
                        <span className="flex flex-col items-end text-right">
                            <span className="text-[13px] leading-[15.6px] font-bold text-(--modul-b-header-name)">{user.name}</span>
                            {user.subtitle ? <span className="text-[11px] leading-[13.2px] text-(--modul-b-header-sub)">{user.subtitle}</span> : null}
                        </span>
                        <span aria-hidden="true" className="flex size-[30px] shrink-0 items-center justify-center rounded-full bg-(--modul-b-avatar) text-[11px] font-bold text-white">
                            {user.initials}
                        </span>
                    </span>
                ) : (
                    <>
                        <span className="text-[14px] leading-none font-bold">{user.name}</span>
                        <MaskIcon src="/images/ksdas/avatar-default.png" width={30} height={30} className="text-icon" />
                    </>
                )}
            </button>
            {open ? (
                <FloatingFocusManager context={context} modal={false}>
                    <div ref={setFloating} style={floatingStyles} {...getFloatingProps()} className="z-50 flex w-[220px] flex-col gap-0.5 rounded-control-sm border border-border-menu bg-surface p-1 shadow-menu">
                        <div className="px-3 pt-2 pb-2.5">
                            <p className="text-[13px] font-bold text-fg">{user.name}</p>
                            <p className="mt-0.5 text-[11px] text-fg-muted">{user.subtitle ?? roleLabels[user.role] ?? user.role}</p>
                        </div>
                        <a href={logoutHref} role="menuitem" className="flex h-9 items-center rounded-[6px] px-3 text-[12px] text-danger-text outline-none hover:bg-surface-muted focus-visible:bg-surface-muted">
                            Keluar
                        </a>
                    </div>
                </FloatingFocusManager>
            ) : null}
        </>
    );
}
