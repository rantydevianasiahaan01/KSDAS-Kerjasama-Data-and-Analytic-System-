import { useId, useMemo, useState } from 'react';
import { autoUpdate, FloatingFocusManager, FloatingOverlay, FloatingPortal, offset, shift, size, useDismiss, useFloating, useInteractions, useRole } from '@floating-ui/react';
import NaskahIcon, { MenuIcon } from '../shared/NaskahIcon';
import { countFilters, EMPTY_FILTERS, INSTITUTION_ID, relationFilterFor, STATUS_META, STATUS_ORDER } from '../lib/naskah-utils';

/** Chip pilihan (Figma: chip abu; terpilih = navy dengan centang). */
function ToggleChip({ selected, onClick, disabled, children }) {
    return (
        <button
            type="button"
            aria-pressed={selected}
            disabled={disabled}
            onClick={onClick}
            className={`inline-flex h-[26px] items-center gap-1 rounded-full border px-[11px] text-[11.5px] leading-none whitespace-nowrap focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-link ${
                selected ? 'border-primary bg-primary text-on-primary' : 'border-(--modul-b-chip-border) bg-(--modul-b-chip-bg) text-(--modul-b-chip-fg) enabled:hover:border-fg-subtle'
            } ${disabled ? `cursor-not-allowed ${selected ? '' : 'opacity-45'}` : ''}`}
        >
            {selected ? <NaskahIcon name="check" size={11} strokeWidth={2.5} /> : null}
            {children}
        </button>
    );
}

function Section({ title, aside, children, hint }) {
    const id = useId();
    return (
        <div role="group" aria-labelledby={id} className="border-t border-divider px-[19px] py-[13px]">
            <div className="mb-[9px] flex items-center justify-between gap-3">
                <h3 id={id} className="text-[12px] leading-none font-bold text-menu-fg">
                    {title}
                </h3>
                {aside ? <span className="text-[10.5px] leading-none text-fg-subtle">{aside}</span> : null}
            </div>
            {children}
            {hint ? <p className="mt-1.5 text-[10px] leading-none text-fg-subtle">{hint}</p> : null}
        </div>
    );
}

function Select({ label, value, onChange, placeholder, options, className = '', icon = 'chevron' }) {
    return (
        <label className={`relative block ${className}`}>
            <span className="sr-only">{label}</span>
            <select
                value={value}
                onChange={(event) => onChange(event.target.value)}
                className={`h-[31px] w-full appearance-none rounded-[7px] border border-border bg-surface pr-8 pl-2.5 text-[11.5px] focus:border-link focus:outline-none ${value ? 'text-menu-fg' : 'text-fg-subtle'}`}
            >
                <option value="">{placeholder}</option>
                {options.map((option) => (
                    <option key={option.value} value={option.value}>
                        {option.label}
                    </option>
                ))}
            </select>
            {icon === 'calendar' ? (
                <MenuIcon name="calendar" size={13} className="pointer-events-none absolute top-1/2 right-2.5 -translate-y-1/2 text-fg-subtle" />
            ) : (
                <NaskahIcon name="chevronDown" size={12} className="pointer-events-none absolute top-1/2 right-2.5 -translate-y-1/2 text-fg-subtle" />
            )}
        </label>
    );
}

const toggle = (list, id) => (list.includes(id) ? list.filter((value) => value !== id) : [...list, id]);

/**
 * Panel filter daftar naskah (Figma 2001:1573 di atas 2001:1306).
 * Pilihan disimpan sebagai draf dan baru diterapkan saat "Terapkan (n)".
 * Label "BARU" di Figma dianggap anotasi perancang dan tidak dirender (K-14).
 */
/**
 * Opsi User (Figma 2001:13947, 2001:14484, 2001:14781): `statuses` tanpa Draft, `showProdi` = false,
 * `institutionChip` = chip "Institusi", `lockedFakultasIds` = Fakultas terkunci sesuai cakupan (Dekan, alternatif).
 */
export default function FilterPanel({
    anchor,
    open,
    onClose,
    onApply,
    applied,
    typeCode,
    institutionNote,
    years,
    options,
    showDerivatives,
    type = 'mou',
    statuses = STATUS_ORDER,
    showProdi = true,
    institutionChip = false,
    lockedFakultasIds = null,
    lockedNote = null,
    // Filter User (Figma KSDAS 150:15042): ikon kalender, tanpa keterangan. Admin (150:2691): chevron + keterangan.
    yearIcon = 'chevron',
    yearHint = true,
}) {
    const [draft, setDraft] = useState(applied);
    const { refs: { setFloating }, floatingStyles, context } = useFloating({
        open,
        onOpenChange: (value) => !value && onClose(),
        elements: { reference: anchor },
        placement: 'bottom-end',
        strategy: 'fixed',
        middleware: [
            offset(8),
            shift({ padding: 12 }),
            size({
                padding: 12,
                apply({ availableHeight, elements }) {
                    elements.floating.style.maxHeight = `${Math.max(320, availableHeight)}px`;
                },
            }),
        ],
        whileElementsMounted: autoUpdate,
    });
    const { getFloatingProps } = useInteractions([useDismiss(context), useRole(context, { role: 'dialog' })]);

    const prodiOptions = useMemo(() => {
        const list = draft.fakultasIds.length ? options.fakultas.filter((item) => draft.fakultasIds.includes(item.id)) : options.fakultas;
        return list.flatMap((item) => item.prodi.map((prodi) => ({ value: prodi.id, label: prodi.label })));
    }, [draft.fakultasIds, options.fakultas]);

    if (!open) return null;

    // `patch` boleh berupa fungsi dari state terbaru, agar klik beruntun tidak saling menimpa.
    const set = (patch) => setDraft((current) => ({ ...current, ...(typeof patch === 'function' ? patch(current) : patch) }));
    const toggleIn = (key, id) => set((current) => ({ [key]: toggle(current[key], id) }));
    const toggleFakultas = (id) =>
        set((current) => {
            const fakultasIds = toggle(current.fakultasIds, id);
            const allowed = options.fakultas.filter((item) => !fakultasIds.length || fakultasIds.includes(item.id)).flatMap((item) => item.prodi.map((prodi) => prodi.id));
            return { fakultasIds, prodiId: allowed.includes(current.prodiId) ? current.prodiId : '' };
        });
    const yearOptions = years.map((year) => ({ value: String(year), label: String(year) }));
    const count = countFilters(draft);

    return (
        <FloatingPortal>
            <FloatingOverlay lockScroll className="z-40 bg-(--modul-b-overlay-filter)" />
            <FloatingFocusManager context={context}>
                <div
                    ref={setFloating}
                    style={floatingStyles}
                    aria-label={`Filter ${typeCode}`}
                    {...getFloatingProps()}
                    className="z-50 flex w-[470px] max-w-[calc(100vw-16px)] flex-col overflow-hidden rounded-[11px] border border-border-soft bg-surface font-inter shadow-(--modul-b-shadow-panel)"
                >
                    <div className="flex items-center justify-between px-[19px] py-[15px]">
                        <h2 className="text-[14px] leading-none font-bold text-fg">Filter {typeCode}</h2>
                        <span className="rounded-full bg-flow-pill-bg px-2.5 py-[3px] text-[10px] leading-none font-bold text-flow-pill-fg">Jenis: {typeCode}</span>
                    </div>

                    <div className="min-h-0 flex-1 overflow-y-auto">
                        <Section title="Status" aside={draft.statuses.length ? `${draft.statuses.length} dipilih` : null}>
                            <div className="flex flex-wrap gap-1.5">
                                {statuses.map((key) => (
                                    <ToggleChip key={key} selected={draft.statuses.includes(key)} onClick={() => toggleIn('statuses', key)}>
                                        {STATUS_META[key].filterLabel}
                                    </ToggleChip>
                                ))}
                            </div>
                        </Section>

                        <Section title="Masa berlaku" hint={yearHint ? `Menampilkan ${typeCode} yang berlaku di rentang tahun ini.` : null}>
                            <div className="flex items-center gap-2">
                                <Select className="flex-1" label="Tahun mulai" placeholder="Tahun mulai" value={draft.startYear} onChange={(startYear) => set({ startYear })} options={yearOptions} icon={yearIcon} />
                                <span aria-hidden="true" className="text-fg-subtle">
                                    –
                                </span>
                                <Select className="flex-1" label="Tahun berakhir" placeholder="Tahun berakhir" value={draft.endYear} onChange={(endYear) => set({ endYear })} options={yearOptions} icon={yearIcon} />
                            </div>
                        </Section>

                        {showDerivatives ? (
                            <Section title={relationFilterFor(type).title}>
                                <div className="flex flex-wrap gap-1.5">
                                    {relationFilterFor(type).options.map((option) => (
                                        <ToggleChip key={option.id} selected={draft.derivatives.includes(option.id)} onClick={() => toggleIn('derivatives', option.id)}>
                                            {option.label}
                                        </ToggleChip>
                                    ))}
                                </div>
                            </Section>
                        ) : null}

                        <Section title="Fakultas" aside={lockedFakultasIds ? 'terkunci' : institutionNote}>
                            <div className="flex flex-wrap gap-1.5">
                                {institutionChip ? (
                                    <ToggleChip
                                        selected={lockedFakultasIds ? true : draft.fakultasIds.includes(INSTITUTION_ID)}
                                        disabled={Boolean(lockedFakultasIds)}
                                        onClick={() => toggleIn('fakultasIds', INSTITUTION_ID)}
                                    >
                                        Institusi
                                    </ToggleChip>
                                ) : null}
                                {options.fakultas.map((item) => (
                                    <ToggleChip
                                        key={item.id}
                                        selected={lockedFakultasIds ? lockedFakultasIds.includes(item.id) : draft.fakultasIds.includes(item.id)}
                                        disabled={Boolean(lockedFakultasIds)}
                                        onClick={() => toggleFakultas(item.id)}
                                    >
                                        {item.code}
                                    </ToggleChip>
                                ))}
                            </div>
                            {lockedFakultasIds && lockedNote ? (
                                <p className="mt-1.5 flex items-center gap-1 text-[10px] text-fg-subtle">
                                    <NaskahIcon name="lock" size={10} /> {lockedNote}
                                </p>
                            ) : null}
                        </Section>

                        {showProdi ? (
                            <Section title="Program Studi" hint="Daftar prodi menyesuaikan fakultas yang dipilih.">
                                <Select label="Program studi" placeholder="Pilih program studi (opsional)" value={draft.prodiId} onChange={(prodiId) => set({ prodiId })} options={prodiOptions} />
                            </Section>
                        ) : null}

                        <Section title="Bidang mitra">
                            <div className="flex flex-wrap gap-1.5">
                                {options.bidangMitra.map((item) => (
                                    <ToggleChip key={item.id} selected={draft.fields.includes(item.id)} onClick={() => toggleIn('fields', item.id)}>
                                        {item.label}
                                    </ToggleChip>
                                ))}
                            </div>
                        </Section>

                        <Section title="Asal mitra">
                            <div className="flex flex-wrap gap-1.5">
                                {options.asalMitra.map((item) => (
                                    <ToggleChip key={item.id} selected={draft.origins.includes(item.id)} onClick={() => toggleIn('origins', item.id)}>
                                        {item.label}
                                    </ToggleChip>
                                ))}
                            </div>
                        </Section>
                    </div>

                    <div className="flex items-center justify-between gap-3 border-t border-divider px-[19px] py-[13px]">
                        <button type="button" onClick={() => setDraft(EMPTY_FILTERS)} className="text-[12px] font-bold text-link hover:underline focus-visible:outline-2 focus-visible:outline-link">
                            Reset filter
                        </button>
                        <div className="flex gap-2">
                            <button type="button" onClick={onClose} className="h-[34px] rounded-[7px] border border-border bg-surface px-4 text-[12px] font-bold text-menu-fg hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link">
                                Batal
                            </button>
                            <button type="button" onClick={() => onApply(draft)} className="h-[34px] rounded-[7px] border border-primary bg-primary px-4 text-[12px] font-bold text-on-primary hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link">
                                Terapkan{count ? ` (${count})` : ''}
                            </button>
                        </div>
                    </div>
                </div>
            </FloatingFocusManager>
        </FloatingPortal>
    );
}
