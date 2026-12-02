import { useId, useState } from 'react';
import { autoUpdate, flip, FloatingFocusManager, offset, shift, useClick, useDismiss, useFloating, useInteractions, useRole } from '@floating-ui/react';
import Icon from '../icons/Icon';
import Button from '../ui/Button';
import DropdownMenu from '../ui/DropdownMenu';
import { ALL, emptyFilter } from '../../lib/modul-c/analytics';

const ALL_PROGRAMS = 'Semua (sesuai otorisasi)';

/** Kotak dropdown Figma Analisis: tinggi 54, radius 12, teks 18. */
const fieldBox =
    'flex h-[54px] w-full items-center justify-between gap-3 rounded-tile border border-fg-subtle bg-surface pr-4 pl-5 text-left text-[18px] leading-normal text-fg-ink transition hover:border-border-strong focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link';

const toOptions = (values) => values.map((option) => ({ value: option, label: option }));

function programSummary(programs, programIds) {
    const names = programs.filter((program) => programIds.includes(program.id)).map((program) => program.name);
    if (names.length === 0) return { text: ALL_PROGRAMS, names };
    return { text: names.length === 1 ? names[0] : `${names.length} prodi dipilih`, names };
}

function FieldValue({ text }) {
    return (
        <>
            <span className="truncate">{text}</span>
            <Icon name="dropArrow" size={24} className="text-fg-ink" />
        </>
    );
}

function Field({ label, children }) {
    return (
        <div className="flex min-w-0 flex-1 flex-col gap-1.5">
            <span className="text-[14px] leading-normal font-medium text-fg-body">{label}</span>
            {children}
        </div>
    );
}

/** Dropdown Fakultas/Prodi: panel chip Program Studi (pola panel Filter MoU). Pilihan baru berlaku saat Terapkan. */
function ProgramPicker({ programs, selectedIds, onApply }) {
    const groupId = useId();
    const [open, setOpen] = useState(false);
    const [draft, setDraft] = useState(selectedIds);

    const setPanelOpen = (next) => {
        if (next) setDraft(selectedIds);
        setOpen(next);
    };

    const { refs: { setReference, setFloating }, floatingStyles, context } = useFloating({
        open,
        onOpenChange: setPanelOpen,
        placement: 'bottom-end',
        strategy: 'fixed',
        middleware: [offset(8), flip({ padding: 8 }), shift({ padding: 8 })],
        whileElementsMounted: autoUpdate,
    });
    const { getReferenceProps, getFloatingProps } = useInteractions([useClick(context), useDismiss(context), useRole(context, { role: 'dialog' })]);

    const toggle = (id) => setDraft((current) => (current.includes(id) ? current.filter((programId) => programId !== id) : [...current, id]));
    const apply = () => {
        // Urutan mengikuti daftar prodi agar teks chip filter aktif stabil.
        onApply(programs.filter((program) => draft.includes(program.id)).map((program) => program.id));
        setOpen(false);
    };

    const { text } = programSummary(programs, selectedIds);

    return (
        <>
            <button ref={setReference} type="button" aria-label={`Fakultas/Prodi: ${text}`} className={fieldBox} {...getReferenceProps()}>
                <FieldValue text={text} />
            </button>
            {open ? (
                <FloatingFocusManager context={context} modal={false}>
                    <div
                        ref={setFloating}
                        style={floatingStyles}
                        aria-label="Pilih program studi"
                        className="z-50 w-[468px] max-w-[calc(100vw-16px)] rounded-tile border border-border-soft bg-surface font-inter shadow-popover"
                        {...getFloatingProps()}
                    >
                        <h2 className="flex h-[47px] items-center border-b border-divider px-[18px] text-[14px] font-bold text-fg">Fakultas/Prodi</h2>
                        <div role="group" aria-labelledby={groupId} className="border-b border-divider px-[18px] pt-3 pb-4">
                            <div className="flex items-center justify-between gap-3">
                                <span id={groupId} className="text-[12px] font-bold text-fg-label">
                                    Program Studi
                                </span>
                                {draft.length ? <span className="text-[11px] text-fg-subtle">{draft.length} dipilih</span> : null}
                            </div>
                            <div className="mt-2.5 flex flex-wrap gap-1.5">
                                {programs.map((program) => {
                                    const checked = draft.includes(program.id);

                                    return (
                                        <label key={program.id} className="cursor-pointer">
                                            <input type="checkbox" checked={checked} onChange={() => toggle(program.id)} className="peer sr-only" />
                                            <span className="inline-flex h-[26px] items-center gap-1 rounded-full border border-border bg-bg px-[11px] text-[11.5px] text-fg-body peer-checked:border-primary-border peer-checked:bg-primary peer-checked:text-on-primary peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-link hover:border-border-strong">
                                                {checked ? <span aria-hidden="true">✓</span> : null}
                                                {program.name}
                                            </span>
                                        </label>
                                    );
                                })}
                            </div>
                            <p className="mt-2.5 text-[10.5px] text-fg-subtle">Tanpa pilihan = semua prodi sesuai otorisasi peran Anda.</p>
                        </div>
                        <div className="flex items-center justify-between gap-3 px-[18px] py-4">
                            <button type="button" onClick={() => setDraft([])} className="text-[12px] font-semibold text-link hover:underline focus-visible:outline-2 focus-visible:outline-link">
                                Reset filter
                            </button>
                            <div className="flex gap-2.5">
                                <Button variant="ghost" onClick={() => setOpen(false)}>
                                    Batal
                                </Button>
                                <Button onClick={apply}>{draft.length ? `Terapkan (${draft.length})` : 'Terapkan'}</Button>
                            </div>
                        </div>
                    </div>
                </FloatingFocusManager>
            ) : null}
        </>
    );
}

/** Baris "Filter aktif:" (pola Figma "MoU Hasil filter"): satu chip per kategori, ✕ menghapus kategori itu. */
function ActiveFilters({ chips, onClearAll }) {
    if (chips.length === 0) return null;

    return (
        <div className="mt-3.5 flex flex-wrap items-center gap-2 font-inter text-[11.5px] leading-normal">
            <span className="text-fg-subtle">Filter aktif:</span>
            {chips.map((chip) => (
                <button
                    key={chip.key}
                    type="button"
                    onClick={chip.onRemove}
                    aria-label={`Hapus filter ${chip.text}`}
                    title={chip.text}
                    className="inline-flex h-[23px] max-w-full items-center gap-1 rounded-2xl border border-border bg-surface px-2.5 font-semibold text-fg-ink hover:border-border-strong focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link"
                >
                    <span className="truncate">{chip.text}</span>
                    <span aria-hidden="true">✕</span>
                </button>
            ))}
            <button type="button" onClick={onClearAll} className="font-semibold text-link hover:underline focus-visible:outline-2 focus-visible:outline-link">
                Hapus semua filter
            </button>
        </div>
    );
}

/**
 * UI-C01 ProdiFilterBar (US-1.1). Baris filter Figma Analisis (785:2032): Jenis · Tahun · Fakultas/Prodi,
 * lalu chip "Filter aktif" + "Hapus semua filter". Jenis & Tahun langsung berlaku; prodi berlaku saat Terapkan.
 * Bisa dipasang di Analisis maupun Beranda; data masuk lewat props, perubahan keluar lewat `onChange`.
 *
 * Props:
 * - programs: { id: string, name: string }[] = []   daftar prodi sesuai otorisasi (dari BE)
 * - typeOptions: string[] = ['Semua']                 pilihan Jenis (typeOptions() di lib/modul-c/analytics.js)
 * - yearOptions: string[] = ['Semua']                 pilihan Tahun (yearOptions())
 * - value: { programIds: string[], type: string, year: string }   filter yang sedang berlaku
 * - onChange: (nextValue) => void                     dipanggil saat Jenis/Tahun dipilih, Terapkan, ✕, atau Hapus semua
 *
 * Contoh (Beranda/Analisis):
 *   const [filter, setFilter] = useState(() => emptyFilter(defaultProgramIds));
 *   <ProdiFilterBar programs={programs} typeOptions={typeOptions(documents)} yearOptions={yearOptions(documents)} value={filter} onChange={setFilter} />
 */
export default function ProdiFilterBar({ programs = [], typeOptions = [ALL], yearOptions = [ALL], value = emptyFilter(), onChange = () => {} }) {
    const { names } = programSummary(programs, value.programIds);
    const chips = [
        value.type !== ALL && { key: 'type', text: `Jenis: ${value.type}`, onRemove: () => onChange({ ...value, type: ALL }) },
        value.year !== ALL && { key: 'year', text: `Tahun: ${value.year}`, onRemove: () => onChange({ ...value, year: ALL }) },
        names.length > 0 && { key: 'prodi', text: `Prodi: ${names.join(', ')}`, onRemove: () => onChange({ ...value, programIds: [] }) },
    ].filter(Boolean);

    return (
        <div role="group" aria-label="Filter analisis">
            <div className="flex gap-5">
                <Field label="Jenis">
                    <DropdownMenu
                        label={`Jenis: ${value.type}`}
                        options={toOptions(typeOptions)}
                        value={value.type}
                        onChange={(type) => onChange({ ...value, type })}
                        triggerClassName={fieldBox}
                        renderTrigger={() => <FieldValue text={value.type} />}
                    />
                </Field>
                <Field label="Tahun">
                    <DropdownMenu
                        label={`Tahun: ${value.year}`}
                        options={toOptions(yearOptions)}
                        value={value.year}
                        onChange={(year) => onChange({ ...value, year })}
                        triggerClassName={fieldBox}
                        renderTrigger={() => <FieldValue text={value.year} />}
                    />
                </Field>
                <Field label="Fakultas/Prodi">
                    <ProgramPicker programs={programs} selectedIds={value.programIds} onApply={(programIds) => onChange({ ...value, programIds })} />
                </Field>
            </div>

            <ActiveFilters chips={chips} onClearAll={() => onChange(emptyFilter())} />
        </div>
    );
}
