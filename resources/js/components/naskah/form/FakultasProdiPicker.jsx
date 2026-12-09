import { useMemo, useState } from 'react';
import { autoUpdate, flip, FloatingFocusManager, offset, size, useClick, useDismiss, useFloating, useInteractions, useRole } from '@floating-ui/react';
import NaskahIcon from '../shared/NaskahIcon';
import { changedClass, inputBase } from './FormControls';

/** Ringkasan pilihan di tombol (Figma: "FV · D4 Teknologi Rekayasa Perangkat Lunak; FITE · S1 Informatika"). */
export function scopeSummary(scope, fakultas) {
    if (scope.institutionLevel) return 'Tingkat institusi';
    return fakultas
        .map((fak) => ({ fak, prodi: fak.prodi.filter((prodi) => scope.prodiIds.includes(prodi.id)) }))
        .filter((group) => group.prodi.length)
        .map((group) => `${group.fak.code} · ${group.prodi.map((prodi) => prodi.label).join(', ')}`)
        .join('; ');
}

/** Fakultas = semua fakultas yang punya minimal satu prodi terpilih. */
function withFakultas(prodiIds, fakultas) {
    return { institutionLevel: false, prodiIds, fakultasIds: fakultas.filter((fak) => fak.prodi.some((prodi) => prodiIds.includes(prodi.id))).map((fak) => fak.id) };
}

function Box({ state }) {
    return (
        <span
            aria-hidden="true"
            className={`inline-flex size-[14px] shrink-0 items-center justify-center rounded-[3px] border ${state !== 'off' ? 'border-fg bg-fg text-on-primary' : 'border-fg-subtle bg-surface'}`}
        >
            {state === 'on' ? <NaskahIcon name="check" size={10} strokeWidth={3} /> : state === 'some' ? <span className="h-[2px] w-[7px] bg-on-primary" /> : null}
        </span>
    );
}

/**
 * Dropdown Fakultas / Prodi (Figma 2001:2002): pencarian, opsi "Tingkat institusi (semua fakultas)",
 * centang fakultas = pilih semua prodinya, penghitung "0/3" per fakultas.
 */
export default function FakultasProdiPicker({ id, describedBy, changed = false, value, onChange, fakultas }) {
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');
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
                apply({ rects, availableHeight, elements }) {
                    Object.assign(elements.floating.style, { width: `${rects.reference.width}px`, maxHeight: `${Math.max(240, availableHeight)}px` });
                },
            }),
        ],
        whileElementsMounted: autoUpdate,
    });
    const { getReferenceProps, getFloatingProps } = useInteractions([useClick(context), useDismiss(context), useRole(context, { role: 'listbox' })]);

    const total = fakultas.reduce((sum, fak) => sum + fak.prodi.length, 0);
    const filtered = useMemo(() => {
        const q = query.trim().toLowerCase();
        if (!q) return fakultas;
        return fakultas
            .map((fak) => (fak.code.toLowerCase().includes(q) || fak.name.toLowerCase().includes(q) ? fak : { ...fak, prodi: fak.prodi.filter((prodi) => prodi.label.toLowerCase().includes(q)) }))
            .filter((fak) => fak.prodi.length);
    }, [fakultas, query]);

    const toggleProdi = (prodiId) => {
        const next = value.prodiIds.includes(prodiId) ? value.prodiIds.filter((idItem) => idItem !== prodiId) : [...value.prodiIds, prodiId];
        onChange(withFakultas(next, fakultas));
    };
    const toggleFakultas = (fak) => {
        const ids = fak.prodi.map((prodi) => prodi.id);
        const all = ids.every((prodiId) => value.prodiIds.includes(prodiId));
        const next = all ? value.prodiIds.filter((prodiId) => !ids.includes(prodiId)) : [...new Set([...value.prodiIds, ...ids])];
        onChange(withFakultas(next, fakultas));
    };
    const summary = scopeSummary(value, fakultas);

    return (
        <>
            <button
                id={id}
                ref={setReference}
                type="button"
                aria-describedby={describedBy}
                aria-haspopup="listbox"
                aria-expanded={open}
                className={`${inputBase} flex items-center justify-between gap-2 text-left ${open ? 'border-link bg-surface ring-2 ring-link/30' : changed ? changedClass : 'border-border bg-surface'}`}
                {...getReferenceProps()}
            >
                <span className={`truncate ${summary ? '' : 'text-fg-subtle'}`}>{summary || 'Pilih fakultas atau prodi'}</span>
                <NaskahIcon name="chevronDown" size={13} className={`shrink-0 text-fg-subtle transition ${open ? 'rotate-180' : ''}`} />
            </button>
            {open ? (
                <FloatingFocusManager context={context} modal={false} initialFocus={-1}>
                    <div ref={setFloating} style={floatingStyles} {...getFloatingProps()} className="z-50 flex flex-col overflow-hidden rounded-control-sm border border-border-soft bg-surface font-inter shadow-(--modul-b-shadow-menu)">
                        <div className="p-2">
                            <label className="relative block">
                                <span className="sr-only">Cari fakultas atau prodi</span>
                                <input
                                    type="search"
                                    value={query}
                                    onChange={(event) => setQuery(event.target.value)}
                                    placeholder="⌕ Cari fakultas atau prodi"
                                    className="h-8 w-full rounded-[6px] border border-border px-2.5 text-[12px] placeholder:text-fg-subtle focus:border-link focus:outline-none"
                                />
                            </label>
                        </div>
                        <div className="min-h-0 flex-1 overflow-y-auto px-2 pb-2 text-[12px] text-menu-fg">
                            <button
                                type="button"
                                role="option"
                                aria-selected={value.institutionLevel}
                                onClick={() => onChange({ institutionLevel: true, fakultasIds: [], prodiIds: [] })}
                                className={`flex w-full items-center gap-2 rounded-[6px] px-2 py-1.5 text-left hover:bg-surface-muted ${value.institutionLevel ? 'bg-surface-muted font-bold' : ''}`}
                            >
                                <span aria-hidden="true" className={`size-[6px] rounded-full ${value.institutionLevel ? 'bg-fg' : 'bg-transparent'}`} />
                                Tingkat institusi (semua fakultas)
                            </button>
                            {filtered.map((fak) => {
                                const original = fakultas.find((item) => item.id === fak.id);
                                const chosen = original.prodi.filter((prodi) => value.prodiIds.includes(prodi.id)).length;
                                const state = chosen === 0 ? 'off' : chosen === original.prodi.length ? 'on' : 'some';
                                return (
                                    <div key={fak.id} className="mt-1 border-t border-divider pt-1">
                                        <button type="button" onClick={() => toggleFakultas(original)} aria-pressed={state === 'on'} className="flex w-full items-center gap-2 rounded-[6px] px-2 py-1.5 text-left hover:bg-surface-muted">
                                            <Box state={state} />
                                            <span className="font-bold">{fak.code}</span>
                                            <span className="flex-1 truncate text-[11px] text-fg-subtle">{fak.name}</span>
                                            <span className="text-[11px] text-fg-subtle">
                                                {chosen}/{original.prodi.length}
                                            </span>
                                        </button>
                                        {fak.prodi.map((prodi) => {
                                            const selected = value.prodiIds.includes(prodi.id);
                                            return (
                                                <button key={prodi.id} type="button" role="option" aria-selected={selected} onClick={() => toggleProdi(prodi.id)} className="flex w-full items-center gap-2 rounded-[6px] py-1.5 pr-2 pl-7 text-left hover:bg-surface-muted">
                                                    <Box state={selected ? 'on' : 'off'} />
                                                    {prodi.label}
                                                </button>
                                            );
                                        })}
                                    </div>
                                );
                            })}
                            {!filtered.length ? <p className="px-2 py-3 text-[11.5px] text-fg-subtle">Tidak ada fakultas atau prodi yang cocok.</p> : null}
                        </div>
                        <p className="border-t border-divider px-3 py-2 text-[10.5px] text-fg-subtle">
                            {total} prodi sesuai Data Kerja Sama AMI TA 25/26 · {value.institutionLevel ? 'Institusi dipilih' : `${value.prodiIds.length} dipilih`}. Centang nama fakultas untuk memilih semua prodinya.
                        </p>
                    </div>
                </FloatingFocusManager>
            ) : null}
        </>
    );
}
