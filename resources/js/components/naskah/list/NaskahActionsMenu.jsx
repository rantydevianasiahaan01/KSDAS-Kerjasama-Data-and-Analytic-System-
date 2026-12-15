import { useState } from 'react';
import { autoUpdate, flip, FloatingFocusManager, offset, shift, useClick, useDismiss, useFloating, useInteractions, useRole } from '@floating-ui/react';
import Icon from '../../icons/Icon';
import NaskahIcon, { MenuIcon } from '../shared/NaskahIcon';

/**
 * Ikon item: path gambar (diawali "/"), nama NaskahIcon ("n:"), nama MenuIcon grid 18 ("m:"), atau nama Icon bersama.
 * `box`: lebar kotak ikon; ikon yang lebih besar (mis. Edit 20px) dipusatkan tanpa menggeser teks.
 */
function ItemIcon({ name, size = 14, box }) {
    if (box && box !== size) {
        return (
            <span className="flex shrink-0 justify-center" style={{ width: box }}>
                <ItemIcon name={name} size={size} />
            </span>
        );
    }
    if (!name) return <span style={{ width: size }} />;
    if (name.startsWith('/')) {
        const avifSrc = name.endsWith('.png') ? `${name.slice(0, -4)}.avif` : null;
        return avifSrc ? (
            <picture className="shrink-0">
                <source type="image/avif" srcSet={avifSrc} />
                <img src={name} alt="" width={size} height={size} loading="lazy" decoding="async" className="shrink-0 object-contain dark:brightness-0 dark:invert" />
            </picture>
        ) : (
            <img src={name} alt="" width={size} height={size} loading="lazy" decoding="async" className="shrink-0 object-contain dark:brightness-0 dark:invert" />
        );
    }
    if (name.startsWith('n:')) return <NaskahIcon name={name.slice(2)} size={size} />;
    if (name.startsWith('m:')) return <MenuIcon name={name.slice(2)} size={size} />;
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
        // Bagian "Manfaat nyata & bukti asesor" di menu IA (Figma KSDAS 594:34232, 594:34413, 594:34797, 9 Des 2026).
        wide: 'w-[300px]',
        sectionDivider: <div role="separator" className="mx-1.5 my-1 h-px bg-(--modul-b-menu-border)" />,
        featureSection: 'px-4 pt-2 pb-1 font-sans text-[12px] leading-4 font-medium text-(--modul-b-menu-desc) uppercase',
        featureItem: 'items-center gap-3 rounded-[7px] px-4 py-[11px]',
        featureLabel: 'font-sans text-[14px] leading-5 font-medium',
        featureIconSize: 18,
        // Item sekunder IA (Edit, Lihat Detail): Inter Regular 12.5px (Figma 594:34578, 594:34579, 594:34964).
        minorLabel: 'text-[12.5px] leading-[15px] font-normal text-(--modul-b-header-name)',
    },
    // Menu User IA 270px (Figma KSDAS 594:42603, 594:42795).
    user: {
        panel: 'w-[270px] rounded-[10px] border-(--modul-b-menu-border) py-1.5 shadow-(--modul-b-shadow-menu-user)',
        divider: (
            <div role="separator" className="flex h-[9px] items-center px-3.5">
                <span className="h-px w-full bg-(--modul-b-menu-border)" />
            </div>
        ),
        section: 'px-3.5 pt-1.5 pb-1 text-[10.5px] font-semibold tracking-[0.315px] whitespace-nowrap text-(--modul-b-menu-desc) uppercase',
        item: 'gap-3 px-3.5 py-[9px]',
        hover: 'enabled:hover:bg-(--modul-b-menu-sm-hover) focus-visible:bg-(--modul-b-menu-sm-hover)',
        iconSize: 16,
        label: 'text-[13px] leading-4',
        description: 'mt-0.5 text-[11px] leading-[13px]',
        descriptionTone: 'text-(--modul-b-menu-desc)',
        tone: { disabled: 'text-(--modul-b-menu-disabled)', danger: 'text-(--modul-b-menu-danger)', normal: 'text-fg' },
    },
    // Menu User MoU/PKS 230px (Figma KSDAS 594:38429 dalam cakupan, 594:38706 luar cakupan; 9 Des 2026).
    md: {
        panel: 'w-[230px] rounded-[8px] border-(--modul-b-menu-md-border) p-[5px] shadow-(--modul-b-shadow-menu)',
        divider: <div role="separator" className="my-[5px] h-px bg-(--modul-b-menu-md-divider)" />,
        section: 'px-2.5 pt-1.5 pb-1 text-[10px] font-semibold tracking-[0.3px] text-fg-subtle uppercase',
        item: 'gap-2 rounded-[6px] px-2.5 py-[7px]',
        hover: 'enabled:hover:bg-(--modul-b-menu-md-hover) focus-visible:bg-(--modul-b-menu-md-hover)',
        iconSize: 17,
        label: 'text-[12.5px] leading-[15px]',
        description: 'mt-0.5 text-[10.5px] leading-[13px]',
        descriptionTone: 'text-(--modul-b-menu-md-desc)',
        tone: { disabled: 'text-(--modul-b-disabled-fg)', danger: 'text-danger-text', normal: 'text-(--modul-b-header-name)' },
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
 * `actions`: [{ key, label, description?, icon?, tone?: 'danger', disabled?, disabledHint?, dividerBefore?, sectionBefore?, feature?, onSelect }]
 * `sectionBefore`: label bagian (huruf kapital kecil) di atas item, mis. "Manfaat nyata & bukti asesor".
 * `feature`: item bagian fitur IA (Plus Jakarta Sans 14px, ikon 18px); pada menu `sm` panel melebar ke 300px.
 * `minor`: item sekunder menu `sm` IA (12.5px reguler). `iconSize`: ukuran ikon khusus item (kotak ikon tetap).
 * `disabledHint`: tooltip gelap di kiri item nonaktif saat disorot (Figma 2001:13080 "Hanya bisa diunduh oleh Fakultas FB…").
 * `size`: 'sm', 'md' (default) atau 'lg' (lihat SIZES). Pada 'lg', `icon` adalah nama MenuIcon (grid 18px).
 * `triggerClassName`: kelas pengganti tombol ⋮, mis. tombol 36px di halaman Detail; null = tombol 26px baris tabel.
 */
export default function NaskahActionsMenu({ label, actions, onOpenChange, size = 'md', triggerClassName = null }) {
    const [open, setOpen] = useState(false);
    const style = SIZES[size] ?? SIZES.md;
    const large = size === 'lg';
    const hasFeature = Boolean(style.featureItem) && actions.some((action) => action.feature);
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
                className={triggerClassName ?? `inline-flex size-[26px] items-center justify-center rounded-[6px] border text-menu-fg hover:bg-surface focus-visible:outline-2 focus-visible:outline-link ${open ? 'border-(--modul-b-chip-border) bg-surface' : 'border-transparent'}`}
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
                        className={`z-50 flex max-h-[calc(100vh-16px)] flex-col overflow-y-auto border bg-surface text-left font-inter ${style.panel} ${hasFeature ? style.wide : ''}`}
                    >
                        {actions.map((action) => {
                            const tone = action.disabled ? style.tone.disabled : action.tone === 'danger' ? style.tone.danger : style.tone.normal;
                            // Figma lg: item berketerangan rata atas (py 10), item satu baris rata tengah (py 11).
                            const align = large ? (action.description ? 'items-start py-2.5' : 'items-center py-[11px]') : size === 'sm' ? '' : size === 'user' ? (action.description ? 'items-start' : 'items-center') : 'items-start';
                            const feature = action.feature && style.featureItem;
                            return (
                                <div key={action.key} className="group relative">
                                    {action.dividerBefore ? (feature ? style.sectionDivider : style.divider) : null}
                                    {action.sectionBefore ? (
                                        <p role="presentation" className={feature ? style.featureSection : style.section}>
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
                                        className={`flex w-full text-left outline-none ${style.hover ?? 'enabled:hover:bg-(--modul-b-row-active) focus-visible:bg-(--modul-b-row-active)'} disabled:cursor-not-allowed ${feature ? style.featureItem : `${style.item} ${align}`} ${feature && !action.disabled && action.tone !== 'danger' ? 'text-fg' : tone}`}
                                    >
                                        {large ? (
                                            <MenuIcon name={action.icon} size={18} />
                                        ) : style.iconSize ? (
                                            <ItemIcon name={action.icon} size={feature ? style.featureIconSize : (action.iconSize ?? style.iconSize)} box={feature ? undefined : style.iconSize} />
                                        ) : (
                                            <span className="mt-px flex h-[15px] items-center">
                                                <ItemIcon name={action.icon} />
                                            </span>
                                        )}
                                        <span className="min-w-0 flex-1">
                                            <span className={`block ${feature ? style.featureLabel : action.minor && style.minorLabel ? style.minorLabel : style.label}`}>{action.label}</span>
                                            {action.description ? (
                                                <span className={`block ${style.description} ${action.disabled ? '' : style.descriptionTone}`}>{action.description}</span>
                                            ) : null}
                                        </span>
                                        {action.disabled ? (large ? <MenuIcon name="lock" size={14} /> : size === 'user' ? <MenuIcon name="lock" size={13} className="self-center" /> : <NaskahIcon name="lock" size={12} className="mt-0.5" />) : null}
                                        {action.disabled && action.disabledHint ? <span className="sr-only">. {action.disabledHint}</span> : null}
                                    </button>
                                    {action.disabled && action.disabledHint ? (
                                        <span
                                            role="tooltip"
                                            className="pointer-events-none absolute top-1/2 right-full mr-2 hidden w-[210px] -translate-y-1/2 rounded-[6px] bg-fg px-2.5 py-2 text-[10.5px] leading-[14px] text-surface shadow-(--modul-b-shadow-menu) group-hover:block"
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
