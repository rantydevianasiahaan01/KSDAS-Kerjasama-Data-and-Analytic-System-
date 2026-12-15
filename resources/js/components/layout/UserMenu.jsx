import { useState } from 'react';
import { autoUpdate, flip, FloatingFocusManager, offset, shift, useClick, useDismiss, useFloating, useInteractions, useRole } from '@floating-ui/react';
import { initialsOf } from '../../lib/format';

const roleSubtitles = { admin: 'Admin Kerja Sama', user: 'Pengguna' };

/** Profil di header (nama, peran, avatar inisial) + menu akun. Tema diatur lewat ThemeToggle. */
export default function UserMenu({ user, logoutHref }) {
    const [open, setOpen] = useState(false);
    const {
        refs: { setReference, setFloating },
        floatingStyles,
        context,
    } = useFloating({
        open,
        onOpenChange: setOpen,
        placement: 'bottom-end',
        strategy: 'fixed',
        middleware: [offset(10), flip({ padding: 8 }), shift({ padding: 8 })],
        whileElementsMounted: autoUpdate,
    });
    const { getReferenceProps, getFloatingProps } = useInteractions([useClick(context), useDismiss(context), useRole(context, { role: 'menu' })]);
    const subtitle = user.subtitle ?? roleSubtitles[user.role] ?? user.role;

    return (
        <>
            <button
                ref={setReference}
                type="button"
                className="inline-flex min-h-11 items-center gap-2.5 rounded-control-sm px-1.5 py-1 text-fg hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link"
                {...getReferenceProps()}
            >
                <span className="sr-only">Menu akun: </span>
                <span className="flex flex-col items-end max-md:sr-only">
                    <span className="text-[13px] leading-4 font-bold">{user.name}</span>
                    <span className="text-[10.5px] leading-3.5 text-fg-subtle">{subtitle}</span>
                </span>
                <span aria-hidden="true" className="flex size-8 items-center justify-center rounded-full bg-primary text-[11px] font-bold text-on-primary">
                    {initialsOf(user.name)}
                </span>
            </button>
            {open ? (
                <FloatingFocusManager context={context} modal={false}>
                    <div
                        ref={setFloating}
                        style={floatingStyles}
                        {...getFloatingProps()}
                        className="z-50 flex w-[220px] flex-col gap-0.5 rounded-control-sm border border-border-menu bg-surface p-1 shadow-menu"
                    >
                        <div className="px-3 pt-2 pb-2.5">
                            <p className="text-[13px] font-bold text-fg">{user.name}</p>
                            <p className="mt-0.5 text-[11px] text-fg-muted">{subtitle}</p>
                        </div>
                        <a
                            href={logoutHref}
                            role="menuitem"
                            className="flex h-9 items-center rounded-[6px] px-3 text-[12px] text-danger-text outline-none hover:bg-surface-muted focus-visible:bg-surface-muted"
                        >
                            Keluar
                        </a>
                    </div>
                </FloatingFocusManager>
            ) : null}
        </>
    );
}
