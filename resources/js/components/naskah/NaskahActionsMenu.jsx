import { useState } from 'react';
import { autoUpdate, flip, FloatingFocusManager, offset, shift, useClick, useDismiss, useFloating, useInteractions, useRole } from '@floating-ui/react';
import Icon from '../icons/Icon';
import NaskahIcon from './NaskahIcon';

/** Ikon item: nama dari Icon bersama, atau dari NaskahIcon bila diawali "n:". */
function ItemIcon({ name }) {
    if (!name) return <span className="w-[14px]" />;
    if (name.startsWith('n:')) return <NaskahIcon name={name.slice(2)} size={14} />;
    return <Icon name={name} size={13} />;
}

/**
 * Menu ⋮ aksi baris naskah (Figma 2001:275, 2001:570, 2001:866): lebar 250px,
 * tiap item punya keterangan kecil, item nonaktif diberi gembok.
 * Versi Modul B; RowActionsMenu bersama tidak diubah agar tidak bentrok.
 *
 * `actions`: [{ key, label, description?, icon?, tone?: 'danger', disabled?, disabledHint?, dividerBefore?, onSelect }]
 * `disabledHint`: tooltip gelap di kiri item nonaktif saat disorot (Figma 2001:13080 "Hanya bisa diunduh oleh Fakultas FB…").
 */
export default function NaskahActionsMenu({ label, actions, onOpenChange }) {
    const [open, setOpen] = useState(false);
    const changeOpen = (value) => {
        setOpen(value);
        onOpenChange?.(value);
    };
    const { refs: { setReference, setFloating }, floatingStyles, context } = useFloating({
        open,
        onOpenChange: changeOpen,
        placement: 'bottom-end',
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
                className={`inline-flex size-[26px] items-center justify-center rounded-[6px] border text-menu-fg hover:bg-surface focus-visible:outline-2 focus-visible:outline-link ${open ? 'border-(--modul-b-chip-border) bg-surface' : 'border-transparent'}`}
                {...getReferenceProps()}
            >
                <Icon name="kebab" size={14} />
            </button>
            {open ? (
                <FloatingFocusManager context={context} modal={false}>
                    <div
                        ref={setFloating}
                        style={floatingStyles}
                        {...getFloatingProps()}
                        className="z-50 flex w-[250px] flex-col rounded-control-sm border border-border-soft bg-surface p-[5px] font-inter shadow-(--modul-b-shadow-menu)"
                    >
                        {actions.map((action) => (
                            <div key={action.key} className="group relative">
                                {action.dividerBefore ? <div role="separator" className="mx-2.5 my-[5px] h-px bg-divider" /> : null}
                                <button
                                    type="button"
                                    role="menuitem"
                                    disabled={action.disabled}
                                    aria-disabled={action.disabled || undefined}
                                    onClick={() => {
                                        changeOpen(false);
                                        action.onSelect?.();
                                    }}
                                    className={`flex w-full items-start gap-2.5 rounded-[6px] px-2.5 py-[7px] text-left outline-none enabled:hover:bg-(--modul-b-row-active) focus-visible:bg-(--modul-b-row-active) disabled:cursor-not-allowed ${
                                        action.disabled ? 'text-(--modul-b-disabled-fg)' : action.tone === 'danger' ? 'text-danger-text' : 'text-menu-fg'
                                    }`}
                                >
                                    <span className="mt-px flex h-[15px] items-center">
                                        <ItemIcon name={action.icon} />
                                    </span>
                                    <span className="min-w-0 flex-1">
                                        <span className="block text-[12.5px] leading-[15px]">{action.label}</span>
                                        {action.description ? (
                                            <span className={`mt-0.5 block text-[10.5px] leading-[13px] ${action.disabled ? '' : 'text-fg-subtle'}`}>{action.description}</span>
                                        ) : null}
                                    </span>
                                    {action.disabled ? <NaskahIcon name="lock" size={12} className="mt-0.5" /> : null}
                                    {action.disabled && action.disabledHint ? <span className="sr-only">. {action.disabledHint}</span> : null}
                                </button>
                                {action.disabled && action.disabledHint ? (
                                    <span
                                        role="tooltip"
                                        className="pointer-events-none absolute top-1/2 right-full mr-2 hidden w-[210px] -translate-y-1/2 rounded-[6px] bg-fg px-2.5 py-2 text-[10.5px] leading-[14px] text-on-primary shadow-(--modul-b-shadow-menu) group-hover:block"
                                    >
                                        {action.disabledHint}
                                    </span>
                                ) : null}
                            </div>
                        ))}
                    </div>
                </FloatingFocusManager>
            ) : null}
        </>
    );
}
