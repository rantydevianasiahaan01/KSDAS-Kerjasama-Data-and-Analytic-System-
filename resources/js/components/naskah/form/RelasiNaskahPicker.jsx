import { useState } from 'react';
import { autoUpdate, flip, FloatingFocusManager, offset, size, useClick, useDismiss, useFloating, useInteractions, useRole } from '@floating-ui/react';
import NaskahIcon from '../shared/NaskahIcon';
import { inputClass } from './FormControls';
import { TYPE_META } from '../lib/naskah-utils';

/**
 * Pilih naskah turunan yang sudah ada (Figma 2001:2419: "Doc-18 · PKS · Program magang mandiri").
 * Kandidat = naskah dengan nama mitra yang sama; Draft tidak bisa dipilih. Bisa lebih dari satu.
 * `single`: hanya satu pilihan (MoU induk untuk PKS, Figma 2001:6948); `hint` di bawah tombol, `footer` di bawah daftar.
 */
export default function RelasiNaskahPicker({ type, partnerName, candidates, value, onChange, single = false, hint, footer, placeholder, emptyText, compact = false }) {
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');
    const code = TYPE_META[type].code;
    const {
        refs: { setReference, setFloating },
        floatingStyles,
        context,
    } = useFloating({
        open,
        onOpenChange: setOpen,
        placement: 'bottom-start',
        strategy: 'fixed',
        middleware: [
            offset(4),
            flip({ padding: 12 }),
            size({
                padding: 12,
                apply({ rects, elements }) {
                    elements.floating.style.width = `${rects.reference.width}px`;
                },
            }),
        ],
        whileElementsMounted: autoUpdate,
    });
    const { getReferenceProps, getFloatingProps } = useInteractions([useClick(context), useDismiss(context), useRole(context, { role: 'listbox' })]);

    const sameType = candidates.filter((item) => item.type === type);
    const ofPartner = sameType.filter((item) => partnerName && item.partnerName.toLowerCase() === partnerName.trim().toLowerCase());
    const q = query.trim().toLowerCase();
    const shown = ofPartner.filter((item) => !q || `${item.id} ${item.title}`.toLowerCase().includes(q));
    const selected = sameType.filter((item) => value.includes(item.id));
    const summary = selected.map((item) => `${item.id} · ${code} · ${item.title}${single ? ` (${item.partnerName})` : ''}`).join(', ');
    const toggle = (idItem) => {
        if (single) {
            onChange(value.includes(idItem) ? [] : [idItem]);
            setOpen(false);
            return;
        }
        onChange(value.includes(idItem) ? value.filter((v) => v !== idItem) : [...value, idItem]);
    };

    return (
        <div className={compact ? '' : 'mt-2'}>
            <button
                ref={setReference}
                type="button"
                aria-label={`Pilih ${code} turunan`}
                aria-haspopup="listbox"
                aria-expanded={open}
                className={`${inputClass} flex items-center justify-between gap-2 text-left ${open ? 'border-link ring-2 ring-link/30' : 'border-border'}`}
                {...getReferenceProps()}
            >
                <span className={`truncate ${summary ? '' : 'text-fg-subtle'}`}>{summary || placeholder || `Pilih ${code}`}</span>
                <NaskahIcon name="chevronDown" size={13} className={`shrink-0 text-fg-subtle transition ${open ? 'rotate-180' : ''}`} />
            </button>
            <p className="mt-1 text-[10.5px] text-fg-subtle">{hint ?? `Bisa pilih lebih dari satu ${code}.`}</p>
            {open ? (
                <FloatingFocusManager context={context} modal={false} initialFocus={-1}>
                    <div ref={setFloating} style={floatingStyles} {...getFloatingProps()} className="z-50 overflow-hidden rounded-control-sm border border-border-soft bg-surface font-inter shadow-(--modul-b-shadow-menu)">
                        <div className="p-2">
                            <input
                                type="search"
                                aria-label={`Cari ID atau judul ${code}`}
                                value={query}
                                onChange={(event) => setQuery(event.target.value)}
                                placeholder={`⌕ Cari ID atau judul ${code}`}
                                className="h-8 w-full rounded-[6px] border border-border px-2.5 text-[12px] placeholder:text-fg-subtle focus:border-link focus:outline-none"
                            />
                        </div>
                        <p className="px-3 pb-1 text-[10px] font-bold tracking-[0.04em] text-fg-subtle uppercase">
                            {code} dengan mitra {partnerName || '—'}
                        </p>
                        <div className="max-h-[220px] overflow-y-auto px-2 pb-2">
                            {shown.map((item) => {
                                const isSelected = value.includes(item.id);
                                return (
                                    <button
                                        key={item.id}
                                        type="button"
                                        role="option"
                                        aria-selected={isSelected}
                                        aria-disabled={item.isDraft || undefined}
                                        disabled={item.isDraft}
                                        onClick={() => toggle(item.id)}
                                        className={`flex w-full items-center gap-2 rounded-[6px] px-2 py-2 text-left text-[12px] enabled:hover:bg-surface-muted disabled:cursor-not-allowed disabled:text-(--modul-b-disabled-fg) ${isSelected ? 'bg-surface-muted' : ''}`}
                                    >
                                        <span aria-hidden="true" className={`inline-flex size-[14px] shrink-0 items-center justify-center rounded-[3px] border ${isSelected ? 'border-fg bg-fg text-on-primary' : 'border-fg-subtle'}`}>
                                            {isSelected ? <NaskahIcon name="check" size={10} strokeWidth={3} /> : null}
                                        </span>
                                        <span className="min-w-0 flex-1 truncate font-bold">
                                            {item.id} · {item.title}
                                        </span>
                                        <span className="text-[11px] text-fg-subtle">{item.period}</span>
                                        <span
                                            className={`inline-flex h-[17px] items-center rounded-full px-2 text-[10.5px] font-bold ${item.isDraft ? 'bg-(--modul-b-draft-bg) text-(--modul-b-draft-fg)' : 'bg-badge-active-bg text-badge-active-fg'}`}
                                        >
                                            {item.isDraft ? 'Draft' : 'Aktif'}
                                        </span>
                                    </button>
                                );
                            })}
                            {!shown.length ? (
                                <p className="px-2 py-2 text-[11.5px] text-fg-subtle">{partnerName ? (emptyText ?? `Belum ada ${code} dengan mitra ini.`) : 'Isi Nama Mitra dulu untuk melihat pilihan.'}</p>
                            ) : null}
                        </div>
                        <p className="border-t border-divider px-3 py-2 text-[10.5px] text-fg-subtle">
                            {footer ?? `Bisa pilih lebih dari satu ${code}. ${code} yang masih Draft belum bisa dipilih.`}
                        </p>
                    </div>
                </FloatingFocusManager>
            ) : null}
        </div>
    );
}
