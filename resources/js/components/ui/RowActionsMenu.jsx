import { Fragment, useState } from 'react';
import { autoUpdate, flip, FloatingFocusManager, offset, shift, useClick, useDismiss, useFloating, useInteractions, useRole } from '@floating-ui/react';
import Icon from '../icons/Icon';
import UiIcon from '../icons/UiIcon';

const toneClass = { danger: 'text-danger-text', success: 'text-success' };

/**
 * Tombol ⋮ + popover aksi baris (frame #5, "Ubah" / "Hapus").
 * `actions`: [{ key, label, icon | uiIcon, tone?: 'danger' | 'success', separated?, onSelect }]
 * `icon` = ikon Figma (Icon), `uiIcon` = ikon garis (UiIcon); `separated` memberi garis di atas aksi.
 */
export default function RowActionsMenu({ label, actions, placement = 'left-start', triggerClassName = '' }) {
    const [open, setOpen] = useState(false);
    const { refs: { setReference, setFloating }, floatingStyles, context } = useFloating({
        open,
        onOpenChange: setOpen,
        placement,
        strategy: 'fixed',
        middleware: [offset(6), flip({ padding: 8 }), shift({ padding: 8 })],
        whileElementsMounted: autoUpdate,
    });
    const { getReferenceProps, getFloatingProps } = useInteractions([useClick(context), useDismiss(context), useRole(context, { role: 'menu' })]);

    return (
        <>
            <button
                ref={setReference}
                type="button"
                aria-label={label}
                title={label}
                className={`inline-flex size-7 items-center justify-center rounded-control-sm text-fg-ink hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link ${triggerClassName}`}
                {...getReferenceProps()}
            >
                <Icon name="kebab" size={16} />
            </button>
            {open ? (
                <FloatingFocusManager context={context} modal={false}>
                    <div ref={setFloating} style={floatingStyles} {...getFloatingProps()} className="z-50 flex min-w-[156px] flex-col rounded-control-sm border border-border-menu bg-surface p-1 shadow-popover">
                        {actions.map((action) => (
                            <Fragment key={action.key}>
                                {action.separated ? <div role="separator" className="mx-2 my-1 border-t border-divider" /> : null}
                                <button
                                    type="button"
                                    role="menuitem"
                                    disabled={Boolean(action.disabled)}
                                    onClick={() => {
                                        if (action.disabled) return;
                                        setOpen(false);
                                        action.onSelect?.();
                                    }}
                                    className={`flex h-8 items-center gap-2.5 rounded-[6px] px-3 text-left text-[13px] leading-none font-medium outline-none hover:bg-surface-muted focus-visible:bg-surface-muted disabled:cursor-not-allowed disabled:opacity-45 disabled:hover:bg-transparent ${toneClass[action.tone] ?? 'text-menu-fg'}`}
                                >
                                    {action.icon ? <Icon name={action.icon} size={14} /> : null}
                                    {action.uiIcon ? <UiIcon name={action.uiIcon} size={15} /> : null}
                                    {action.label}
                                </button>
                            </Fragment>
                        ))}
                    </div>
                </FloatingFocusManager>
            ) : null}
        </>
    );
}
