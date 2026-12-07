import { useState } from 'react';
import { autoUpdate, flip, FloatingFocusManager, offset, shift, useClick, useDismiss, useFloating, useInteractions, useRole } from '@floating-ui/react';
import { initialsOf } from '../../lib/format';
import { useToast } from '../ui/Toast';
import ChangePasswordDialog from './ChangePasswordDialog';

const roleSubtitles = { admin: 'Admin Kerja Sama', user: 'Pengguna' };

/** Profil di header (nama, peran, avatar inisial) + menu akun. Tema diatur lewat ThemeToggle. */
export default function UserMenu({ user, logoutHref }) {
    const [open, setOpen] = useState(false);
    const [passwordOpen, setPasswordOpen] = useState(false);
    const toast = useToast();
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
    const isMasterAdmin = Boolean(user?.isMasterAdmin);

    return (
        <>
            <button
                ref={setReference}
                type="button"
                aria-label={`Menu akun ${user.name}`}
                className="inline-flex items-center gap-2.5 rounded-control-sm py-1 pl-1 text-fg hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link"
                {...getReferenceProps()}
            >
                <span className="flex flex-col items-end max-md:hidden">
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
                        {isMasterAdmin ? (
                            <>
                                <div className="my-1 border-t border-divider" role="separator" />
                                <button
                                    type="button"
                                    role="menuitem"
                                    onClick={() => {
                                        setOpen(false);
                                        setPasswordOpen(true);
                                    }}
                                    className="flex h-9 w-full items-center rounded-[6px] px-3 text-left text-[12px] font-medium text-fg outline-none hover:bg-surface-muted focus-visible:bg-surface-muted"
                                >
                                    Ubah Password
                                </button>
                            </>
                        ) : null}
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
            {passwordOpen ? (
                <ChangePasswordDialog
                    onClose={() => setPasswordOpen(false)}
                    onSaved={(msg) => {
                        setPasswordOpen(false);
                        toast.show(msg);
                    }}
                />
            ) : null}
        </>
    );
}
