import { useState } from 'react';
import { autoUpdate, flip, FloatingFocusManager, offset, shift, useClick, useDismiss, useFloating, useInteractions, useRole } from '@floating-ui/react';
import Icon from '../../icons/Icon';
import NaskahIcon, { MenuIcon } from '../shared/NaskahIcon';

/** Ikon item: path gambar (diawali "/"), nama NaskahIcon (diawali "n:"), atau nama Icon bersama. */
function ItemIcon({ name, size = 14 }) {
    if (!name) return <span style={{ width: size }} />;
    if (name.startsWith('/')) return <img src={name} alt="" width={size} height={size} className="shrink-0 object-contain" />;
    if (name.startsWith('n:')) return <NaskahIcon name={name.slice(2)} size={size} />;
    return <Icon name={name} size={size - 1} />;
}

/**
 * Gaya per ukuran menu.
 * - `sm`: menu 200px tanpa keterangan, daftar Admin MoU/PKS/IA (Figma KSDAS 403:1530 Draf, 403:1721 Aktif/Akan berakhir, 403:2026 Nonaktif).
 * - `md`: menu 250px (revisi tim 7 Des 2026: daftar Admin MoU/PKS/IA; juga menu User).
 * - `lg`: komponen "Menu Aksi / Draf|Aktif|Nonaktif" 300px (Figma KSDAS 147:9269, 147:9584, 147:30746).
 */
const SIZES = {
    sm: {
        panel: 'w-[200px] rounded-[10px] border-(--modul-b-menu-sm-border) p-[5px] shadow-(--modul-b-shadow-menu-sm)',
        divider: <div role="separator" className="mx-1.5 my-[5px] h-px bg-(--modul-b-menu-sm-divider)" />,
        section: 'px-3 pt-1.5 pb-1 text-[10px] font-semibold tracking-[0.3px] text-fg-subtle uppercase',
        item: 'h-[37px] items-center gap-2.5 rounded-[7px] px-3',
        hover: 'enabled:hover:bg-(--modul-b-menu-sm-hover) focus-visible:bg-(--modul-b-menu-sm-hover)',
        iconSize: 16,
        label: 'text-[14px] leading-[17px] font-medium',
        description: 'mt-0.5 text-[11px] leading-[13px]',
        descriptionTone: 'text-fg-subtle',
        tone: { disabled: 'text-(--modul-b-disabled-fg)', danger: 'text-(--modul-b-menu-sm-danger)', normal: 'text-(--modul-b-menu-sm-fg)' },
    },
    md: {
        panel: 'w-[250px] rounded-control-sm border-border-soft p-[5px] shadow-(--modul-b-shadow-menu)',
        divider: <div role="separator" className="mx-2.5 my-[5px] h-px bg-divider" />,
        section: 'px-2.5 pt-1.5 pb-1 text-[10px] font-semibold tracking-[0.3px] text-fg-subtle uppercase',
        item: 'gap-2.5 rounded-[6px] px-2.5 py-[7px]',
        label: 'text-[12.5px] leading-[15px]',
        description: 'mt-0.5 text-[10.5px] leading-[13px]',
        descriptionTone: 'text-fg-subtle',
        tone: { disabled: 'text-(--modul-b-disabled-fg)', danger: 'text-danger-text', normal: 'text-menu-fg' },
    },
    lg: {
        panel: 'w-[300px] rounded-[12px] border-(--modul-b-menu-border) py-1.5 shadow-(--modul-b-shadow-menu-lg)',
        divider: (
            <div role="separator" className="flex h-[9px] items-center px-4">
                <span className="h-px w-full bg-(--modul-b-menu-border)" />
            </div>
        ),
        section: 'px-4 pt-2 pb-1 text-[11px] font-semibold tracking-[0.33px] whitespace-nowrap text-(--modul-b-menu-desc) uppercase',
        item: 'gap-3 px-4',
        label: 'text-[14px] leading-[17px] font-medium',
        description: 'mt-0.5 text-[12px] leading-[15px]',
        descriptionTone: 'text-(--modul-b-menu-desc)',
        tone: { disabled: 'text-(--modul-b-menu-disabled)', danger: 'text-(--modul-b-menu-danger)', normal: 'text-fg' },
    },
};

/**
 * Menu ⋮ aksi baris naskah: tiap item punya keterangan kecil, item nonaktif diberi gembok.
 * Versi Modul B; RowActionsMenu bersama tidak diubah agar tidak bentrok.
 *
 * `actions`: [{ key, label, description?, icon?, tone?: 'danger', disabled?, disabledHint?, dividerBefore?, sectionBefore?, onSelect }]
 * `sectionBefore`: label bagian (huruf kapital kecil) di atas item, mis. "Manfaat nyata & bukti asesor".
 * `disabledHint`: tooltip gelap di kiri item nonaktif saat disorot (Figma 2001:13080 "Hanya bisa diunduh oleh Fakultas FB…").
 * `size`: 'sm', 'md' (default) atau 'lg' (lihat SIZES). Pada 'lg', `icon` adalah nama MenuIcon (grid 18px).
 */
export default function NaskahActionsMenu({ label, actions, onOpenChange, size = 'md' }) {
    const [open, setOpen] = useState(false);
    const style = SIZES[size] ?? SIZES.md;
    const large = size === 'lg';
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
                        className={`z-50 flex max-h-[calc(100vh-16px)] flex-col overflow-y-auto border bg-surface font-inter ${style.panel}`}
                    >
                        {actions.map((action) => {
                            const tone = action.disabled ? style.tone.disabled : action.tone === 'danger' ? style.tone.danger : style.tone.normal;
                            // Figma lg: item berketerangan rata atas (py 10), item satu baris rata tengah (py 11).
                            const align = large ? (action.description ? 'items-start py-2.5' : 'items-center py-[11px]') : size === 'sm' ? '' : 'items-start';
                            return (
                                <div key={action.key} className="group relative">
                                    {action.dividerBefore ? style.divider : null}
                                    {action.sectionBefore ? (
                                        <p role="presentation" className={style.section}>
                                            {action.sectionBefore}
                                        </p>
                                    ) : null}
                                    <button
                                        type="button"
                                        role="menuitem"
                                        disabled={action.disabled}
                                        aria-disabled={action.disabled || undefined}
                                        onClick={() => {
                                            changeOpen(false);
                                            action.onSelect?.();
                                        }}
                                        className={`flex w-full text-left outline-none ${style.hover ?? 'enabled:hover:bg-(--modul-b-row-active) focus-visible:bg-(--modul-b-row-active)'} disabled:cursor-not-allowed ${style.item} ${align} ${tone}`}
                                    >
                                        {large ? (
                                            <MenuIcon name={action.icon} size={18} />
                                        ) : style.iconSize ? (
                                            <ItemIcon name={action.icon} size={style.iconSize} />
                                        ) : (
                                            <span className="mt-px flex h-[15px] items-center">
                                                <ItemIcon name={action.icon} />
                                            </span>
                                        )}
                                        <span className="min-w-0 flex-1">
                                            <span className={`block ${style.label}`}>{action.label}</span>
                                            {action.description ? (
                                                <span className={`block ${style.description} ${action.disabled ? '' : style.descriptionTone}`}>{action.description}</span>
                                            ) : null}
                                        </span>
                                        {action.disabled ? (large ? <MenuIcon name="lock" size={14} /> : <NaskahIcon name="lock" size={12} className="mt-0.5" />) : null}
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
                            );
                        })}
                    </div>
                </FloatingFocusManager>
            ) : null}
        </>
    );
}
