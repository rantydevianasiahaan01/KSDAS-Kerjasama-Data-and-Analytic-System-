import { useId, useState } from 'react';
import Button from '../ui/Button';
import DropdownMenu from '../ui/DropdownMenu';
import { ALL, academicYearLabel, emptyFilter, STATUS_OPTIONS } from '../../lib/modul-c/analytics';
import AssetIcon from './AssetIcon';
import calendarIcon from './icons/calendar.svg';
import checkWhiteIcon from './icons/check-white.svg';
import chevronDownIcon from './icons/chevron-down.svg';
import documentIcon from './icons/document.svg';
import emptyChartIcon from './icons/empty-chart.svg';
import filterChartIcon from './icons/filter-chart.svg';
import infoIcon from './icons/info.svg';
import sparkleSmallIcon from './icons/sparkle-small.svg';
import sparkleIcon from './icons/sparkle.svg';
import statusIcon from './icons/status.svg';

/**
 * Ikon dari Figma KSDAS, dipakai apa adanya. `box` = ukuran bingkai ikon di Figma; `left`/`top` = posisi
 * gambar di dalam bingkai (hasil inset layer Figma), sehingga letaknya sama persis dengan desain.
 */
const ICONS = {
    filterChart: { src: filterChartIcon, box: 18, width: 16.5, height: 13.5, left: 0.75, top: 2.25 },
    calendar: { src: calendarIcon, box: 15, width: 12.5, height: 13.75, left: 1.25, top: 0.625 },
    document: { src: documentIcon, box: 15, width: 10, height: 12.5, left: 2.5, top: 1.25 },
    status: { src: statusIcon, box: 15, width: 12.5, height: 12.5, left: 1.25, top: 1.25 },
    chevronDown: { src: chevronDownIcon, box: 15, width: 8.75, height: 5, left: 3.125, top: 5 },
    checkWhite: { src: checkWhiteIcon, box: 13, width: 9.96667, height: 7.25833, left: 1.5167, top: 2.6 },
    info: { src: infoIcon, box: 15, width: 12.5, height: 12.5, left: 1.25, top: 1.25 },
    sparkle: { src: sparkleIcon, box: 16, width: 14, height: 13.3333, left: 1.3333, top: 1.3333 },
    emptyChart: { src: emptyChartIcon, box: 34, width: 31.1667, height: 25.5, left: 1.4167, top: 4.25 },
    sparkleSmall: { src: sparkleSmallIcon, box: 14, width: 12.25, height: 11.6667, left: 1.1667, top: 1.1667 },
};

/** Tombol filter 35 px (Figma 106:3346): border #ccccc9, radius 8, ikon 15 kiri + chevron kanan, Inter Medium 12,5. */
const filterBox =
    'flex h-[35px] shrink-0 items-center gap-[9px] rounded-control-sm border border-border bg-surface pr-[11px] pl-3 text-left text-[12.5px] leading-normal font-medium text-fg-label';

function FilterContent({ icon, text }) {
    return (
        <>
            <AssetIcon icon={typeof icon === 'string' ? ICONS[icon] : icon} />
            <span className="min-w-0 flex-1 truncate">{text}</span>
            <AssetIcon icon={ICONS.chevronDown} />
        </>
    );
}

const filterTrigger = (widthClass) =>
    `${filterBox} ${widthClass} transition hover:border-border-strong focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link`;

/**
 * Dropdown filter (TA, jenis, status) memakai ui/DropdownMenu bersama. Menu bawaan komponen bersama lebar 184 px /
 * teks 12 px (desain 106:2451: 328 px / 12,5 px), sama dengan dropdown Jenis; komponen bersama tidak diubah.
 * Diekspor untuk filter halaman SPMI & AMI. `icon` = nama di ICONS ('calendar', 'document', 'status') atau objek AssetIcon.
 */
export function FilterDropdown({ label, icon, widthClass, options, value, onChange }) {
    const text = options.find((option) => option.value === value)?.label ?? options[0]?.label ?? '';

    return (
        <DropdownMenu
            label={`${label}: ${text}`}
            options={options}
            value={value}
            onChange={onChange}
            triggerClassName={filterTrigger(widthClass)}
            renderTrigger={() => <FilterContent icon={icon} text={text} />}
        />
    );
}

/**
 * Kotak centang Figma: 19 px (prodi) atau 18 px (Pilih semua), radius 5. Tercentang = latar navy + centang putih;
 * tidak = border 1,4 px. Input asli disembunyikan (sr-only) agar tetap bisa dipakai keyboard & pembaca layar.
 */
function Checkbox({ checked, disabled = false, onChange, size, className = '', children }) {
    const offset = (size - ICONS.checkWhite.box) / 2;

    return (
        <label className={`flex min-w-0 items-center ${disabled ? 'cursor-not-allowed' : 'cursor-pointer'} ${className}`}>
            <input type="checkbox" checked={checked} disabled={disabled} onChange={onChange} className="peer sr-only" />
            <span
                aria-hidden="true"
                style={{ width: size, height: size }}
                className={`relative shrink-0 rounded-[5px] peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-link ${checked ? 'bg-primary' : 'border-[1.4px] border-border-input bg-surface'} ${disabled ? 'opacity-60' : ''}`}
            >
                {checked ? (
                    <span className="absolute" style={{ left: offset, top: offset }}>
                        <AssetIcon icon={ICONS.checkWhite} />
                    </span>
                ) : null}
            </span>
            {children}
        </label>
    );
}

/** Daftar ID prodi terpilih dengan urutan mengikuti daftar prodi (agar hasil & teks stabil). */
const orderedIds = (programs, ids) => programs.filter((program) => ids.includes(program.id)).map((program) => program.id);

const GENERATE_REASON = 'Centang minimal satu program studi.';

/**
 * UI-C01 ProdiFilterBar (US-1.1). Panel "Filter Program Studi" Figma KSDAS (106:3333): checkbox prodi 2 kolom,
 * "Pilih semua prodi", filter TA (106:1194) · jenis · status (106:2451), info Kaprodi, dan tombol Generate.
 * Pilihan di panel hanya draf; hasil baru berubah saat Generate (`onGenerate`).
 * Bisa dipasang di Analisis maupun Beranda; data masuk lewat props, filter keluar lewat `onGenerate`.
 *
 * Props:
 * - programs: { id: string, name: string }[] = []    daftar prodi sesuai otorisasi (dari BE)
 * - typeOptions: string[] = ['Semua']                  pilihan jenis (typeOptions() di lib/modul-c/analytics.js)
 * - academicYears: { id, name, startDate, endDate }[] = []   pilihan TA (dari BE); kosong = hanya "Semua periode"
 * - initialValue: { programIds, type, year, status, academicYear } = emptyFilter()   isi awal panel
 *   (Kaprodi: prodinya sendiri; desain: TA berjalan)
 * - lockedProgramIds: string[] = []                    prodi yang selalu tercentang & tidak bisa dilepas (Kaprodi)
 * - onGenerate: (filter) => void                       dipanggil saat Generate; filter = bentuk emptyFilter()
 * - loading: boolean = false                           data sedang dimuat: tombol "Memuat…" & mati
 *
 * Contoh (Analisis/Beranda):
 *   <ProdiFilterBar programs={programs} typeOptions={typeOptions(documents)} academicYears={academicYears}
 *       initialValue={emptyFilter(defaultProgramIds, currentYear)} lockedProgramIds={defaultProgramIds}
 *       onGenerate={(filter) => setApplied(filter)} />
 */
export default function ProdiFilterBar({
    programs = [],
    typeOptions = [ALL],
    academicYears = [],
    initialValue = emptyFilter(),
    lockedProgramIds = [],
    onGenerate = () => {},
    loading = false,
}) {
    const titleId = useId();
    const generateReasonId = useId();
    const [draft, setDraft] = useState(() => ({ ...initialValue, programIds: [...new Set([...lockedProgramIds, ...initialValue.programIds])] }));

    const allIds = programs.map((program) => program.id);
    const allChecked = allIds.length > 0 && allIds.every((id) => draft.programIds.includes(id));
    const lockedAll = allIds.length > 0 && allIds.every((id) => lockedProgramIds.includes(id));
    const canGenerate = orderedIds(programs, draft.programIds).length > 0;
    const typeLabel = (type) => (type === ALL ? 'Semua jenis' : type);
    // Urutan TA mengikuti BE (tahun mulai paling lama dulu), sama dengan desain 106:1194.
    const academicYearOptions = [{ value: ALL, label: academicYearLabel(null) }, ...academicYears.map((year) => ({ value: String(year.id), label: academicYearLabel(year) }))];
    const setAcademicYear = (value) => setDraft((current) => ({ ...current, academicYear: academicYears.find((year) => String(year.id) === value) ?? null }));

    const toggle = (id) => {
        if (lockedProgramIds.includes(id)) return;
        setDraft((current) => ({
            ...current,
            programIds: current.programIds.includes(id) ? current.programIds.filter((programId) => programId !== id) : [...current.programIds, id],
        }));
    };
    const toggleAll = () => setDraft((current) => ({ ...current, programIds: allChecked ? [...lockedProgramIds] : allIds }));
    const generate = () => onGenerate({ ...draft, programIds: orderedIds(programs, draft.programIds) });

    // Diisi per kolom seperti desain (kolom kiri dulu, lalu kanan).
    const rows = Math.max(1, Math.ceil(programs.length / 2));

    return (
        <section aria-labelledby={titleId} className="flex flex-col gap-3.5 rounded-item border border-border-soft bg-surface px-5 py-[18px] font-inter">
            <div className="flex items-center gap-3">
                <h2 id={titleId} className="flex items-center gap-2 text-[15px] leading-normal font-bold text-fg">
                    <AssetIcon icon={ICONS.filterChart} />
                    Filter Program Studi
                </h2>
                <Checkbox checked={allChecked} disabled={lockedAll} onChange={toggleAll} size={18} className="ml-auto gap-[7px]">
                    <span className="text-[12.5px] leading-normal font-medium whitespace-nowrap text-fg-label">Pilih semua prodi</span>
                </Checkbox>
            </div>

            <div className="flex flex-wrap items-center gap-2.5">
                <span className="text-[12.5px] leading-normal font-semibold text-fg">Filter:</span>
                <FilterDropdown
                    label="Tahun akademik"
                    icon="calendar"
                    widthClass="w-[170px]"
                    options={academicYearOptions}
                    value={draft.academicYear ? String(draft.academicYear.id) : ALL}
                    onChange={setAcademicYear}
                />
                <FilterDropdown
                    label="Jenis"
                    icon="document"
                    widthClass="w-[160px]"
                    options={typeOptions.map((type) => ({ value: type, label: typeLabel(type) }))}
                    value={draft.type}
                    onChange={(type) => setDraft((current) => ({ ...current, type }))}
                />
                <FilterDropdown
                    label="Status"
                    icon="status"
                    widthClass="w-[165px]"
                    options={STATUS_OPTIONS}
                    value={draft.status ?? ALL}
                    onChange={(status) => setDraft((current) => ({ ...current, status }))}
                />
            </div>

            <div role="group" aria-label="Program studi" className="grid grid-flow-col grid-cols-2 gap-y-3" style={{ gridTemplateRows: `repeat(${rows}, auto)` }}>
                {programs.length === 0 ? <p className="text-[12.5px] text-fg-subtle">Belum ada program studi.</p> : null}
                {programs.map((program) => {
                    const checked = draft.programIds.includes(program.id);

                    return (
                        <Checkbox key={program.id} checked={checked} disabled={lockedProgramIds.includes(program.id)} onChange={() => toggle(program.id)} size={19} className="gap-2.5">
                            <span className={`min-w-0 flex-1 text-[12.5px] leading-4 ${checked ? 'font-semibold text-fg' : 'font-normal text-fg-label'}`}>{program.name}</span>
                        </Checkbox>
                    );
                })}
            </div>

            <div className="flex flex-wrap items-center gap-3">
                <p className="flex items-center gap-1.5 text-[12px] leading-normal text-fg-subtle">
                    <AssetIcon icon={ICONS.info} />
                    Saat Kaprodi login, prodi sendiri otomatis tercentang.
                </p>
                <span title={canGenerate ? undefined : GENERATE_REASON} className="ml-auto inline-flex">
                    <Button
                        onClick={generate}
                        disabled={!canGenerate || loading}
                        aria-busy={loading || undefined}
                        aria-describedby={canGenerate ? undefined : generateReasonId}
                        className="pr-[22px] pl-5"
                    >
                        <AssetIcon icon={ICONS.sparkle} />
                        {loading ? 'Memuat…' : 'Generate'}
                    </Button>
                </span>
                {canGenerate ? null : (
                    <span id={generateReasonId} className="sr-only">
                        {GENERATE_REASON}
                    </span>
                )}
            </div>
        </section>
    );
}

/**
 * Keadaan kosong sebelum Generate pertama (Figma KSDAS 106:3416): "Belum ada data ditampilkan" + chip "Menunggu Generate".
 * Dipasang halaman di bawah ProdiFilterBar sampai hasil Generate pertama tersedia.
 * `loading` (bawaan false): hasil sedang diminta ke server → chip "Memuat data…" (ASUMSI: keadaan ini tidak ada di desain).
 */
export function WaitingForGenerate({ loading = false }) {
    return (
        <section
            aria-busy={loading || undefined}
            className="flex min-h-[443px] flex-col items-center justify-center gap-3 rounded-item border border-border-soft bg-surface px-10 pt-[60px] pb-16 text-center font-inter"
        >
            <span aria-hidden="true" className="relative size-[72px] shrink-0 rounded-full bg-surface-selected">
                <span className="absolute top-[19px] left-[19px]">
                    <AssetIcon icon={ICONS.emptyChart} />
                </span>
            </span>
            <h2 className="text-[17px] leading-normal font-bold text-fg">Belum ada data ditampilkan</h2>
            <p className="w-[420px] max-w-full text-[13px] leading-[19px] text-fg-subtle">Centang program studi di atas, lalu tekan Generate untuk melihat ringkasan dan grafik analitik.</p>
            <span className="inline-flex items-center gap-[7px] rounded-[20px] bg-surface-selected py-[7px] pr-[15px] pl-3.5 text-[12px] leading-normal font-semibold text-fg">
                <AssetIcon icon={ICONS.sparkleSmall} />
                {loading ? 'Memuat data…' : 'Menunggu Generate'}
            </span>
        </section>
    );
}
