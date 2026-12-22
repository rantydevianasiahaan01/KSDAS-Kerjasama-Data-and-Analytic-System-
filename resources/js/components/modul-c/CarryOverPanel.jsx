import { useState } from 'react';
import MaskIcon from './MaskIcon';
import { documentCode } from '../../lib/modul-c/benefits';
import { GREEN_BADGE } from '../../lib/modul-c/tones';
import {
    ALL_STATUS,
    amiYearLabel,
    CARRYOVER_STATUS,
    carryoverBanner,
    carryoverNote,
    countByStatus,
    formatValidity,
    statusOptions,
    summaryCards,
    visibleRows,
} from '../../lib/modul-c/carryover';
import badgeCheckIcon from './icons/badge-check.svg';
import badgeXIcon from './icons/badge-x.svg';
import repeatSmallIcon from './icons/repeat-small.svg';
import repeatIcon from './icons/repeat.svg';
import { FilterDropdown } from './ProdiFilterBar';

/**
 * Warna status (desain → token): Terbawa #e7ecf5/#122b54 → surface-selected/fg; Baru #e4f4ea/#16783c →
 * badge-active-bg/badge-valid-fg; Kedaluwarsa #fde8e8/#e04646 → danger-soft/danger-text.
 * Ikon 12 dari Figma (106:2875 repeat, 106:2941 centang, 106:2960 silang) dipasang sebagai mask agar ikut token.
 */
const TONES = {
    navy: { badge: 'bg-surface-selected text-fg', icon: repeatSmallIcon },
    green: { badge: GREEN_BADGE, icon: badgeCheckIcon },
    red: { badge: 'bg-danger-soft text-danger-text', icon: badgeXIcon },
    muted: { badge: 'bg-progress-track text-fg-subtle', icon: null },
};

const toneOf = (status) => TONES[CARRYOVER_STATUS[status]?.tone] ?? TONES.muted;

/** Badge 22 px (Figma 106:2874): sudut 20, padding 4/10, ikon 12 + jarak 5, Inter SemiBold 11,5. */
function StatusBadge({ status, label, withIcon = true }) {
    const tone = toneOf(status);

    return (
        <span className={`inline-flex shrink-0 items-center gap-[5px] rounded-[20px] px-2.5 py-1 text-[11.5px] leading-[normal] font-semibold whitespace-nowrap ${tone.badge}`}>
            {withIcon && tone.icon ? <MaskIcon src={tone.icon} width={12} height={12} className="block" /> : null}
            {label ?? CARRYOVER_STATUS[status]?.label ?? status}
        </span>
    );
}

/**
 * ASUMSI: penanda data contoh (tidak ada di desain), gaya catatan kuning Modul C.
 * Tampil hanya di mode data contoh (tabel AMI belum ada di database, BE tidak mengirim `carryover`). Mock Modul C
 * hanya dimuat saat `npm run dev` (bridge/mount.jsx, audit M3), jadi penanda ini tidak pernah tampil di build produksi.
 */
function SampleNotice() {
    return (
        <p role="note" className="flex flex-wrap items-center gap-2 text-[12px] leading-[normal] text-fg-subtle">
            <span className="inline-flex items-center rounded-[20px] bg-warning-soft px-2.5 py-1 text-[11.5px] font-semibold text-warning-icon">Data contoh</span>{' '}
            Tabel AMI belum tersedia di database; naskah di tab ini fiktif.
        </p>
    );
}

/** Banner (Figma 106:2793): latar #e7ecf5 → surface-selected, sudut 10, padding 12/16, ikon repeat 17, Medium 12,5 navy. */
function Banner({ children }) {
    return (
        <p className="flex items-start gap-2.5 rounded-control bg-surface-selected px-4 py-3 text-[12.5px] leading-[normal] font-medium text-fg">
            <MaskIcon src={repeatIcon} width={17} height={17} className="block text-fg" />
            <span className="min-w-0 flex-1">{children}</span>
        </p>
    );
}

/** Kartu ringkasan (Figma 106:2801): putih, garis border-soft, sudut 12, padding 18/20, jarak 6; angka Bold 26, keterangan 12. */
function SummaryCard({ card }) {
    return (
        <div className="flex flex-col items-start gap-1.5 rounded-tile border border-border-soft bg-surface px-5 py-[18px] leading-[normal]">
            <StatusBadge status={card.status} label={card.badge} withIcon={false} />
            <span className="text-[26px] font-bold text-fg">{card.value}</span>
            <span className="text-[12px] text-fg-subtle">{card.caption}</span>
        </div>
    );
}

/** Sel dua baris (Figma 106:2862): baris utama SemiBold 13 navy, baris kedua Regular 11,5 abu (#8a8f99 → fg-subtle). */
function TwoLine({ main, sub }) {
    return (
        <span className="flex flex-col gap-[3px] leading-[normal] break-words">
            <span className="text-[13px] font-semibold text-fg">{main}</span>
            {sub ? <span className="text-[11.5px] text-fg-subtle">{sub}</span> : null}
        </span>
    );
}

/**
 * Tabel naskah (Figma 106:2847 admin, 106:8441 Kaprodi): kepala #f7f6f2 → bg, SemiBold 11,5 abu; jarak kolom 14,
 * padding baris 13 / 16. Lebar kolom desain admin 90/256/170/110/150/170, Kaprodi 100/380/200/200 (+ jarak 14);
 * kolom Judul & Mitra mengambil sisa lebar.
 */
function CarryOverTable({ rows, compact, academicYearName }) {
    const head = 'px-[7px] py-[11px] text-left align-middle text-[11.5px] leading-[normal] font-semibold text-fg-subtle uppercase first:pl-4 last:pr-4';
    const cell = 'px-[7px] py-[13px] align-middle text-[12.5px] leading-[normal] text-fg-label first:pl-4 last:pr-4';
    const statusTitle = `Status ${academicYearName}`;
    const columns = compact
        ? [['Nomor', 114], ['Judul & mitra', null], ['Berlaku', 214], [statusTitle, 214]]
        : [['Nomor', 104], ['Judul & mitra', null], ['Berlaku', 184], ['Tercatat sejak', 124], [statusTitle, 164], ['Keterangan', 184]];

    return (
        <div className="overflow-x-auto rounded-control border border-border-soft">
            <table className={`w-full table-fixed border-collapse ${compact ? 'min-w-[760px]' : 'min-w-[960px]'}`}>
                <caption className="sr-only">Naskah dihitung di {academicYearName}</caption>
                <colgroup>
                    {columns.map(([label, width]) => (
                        <col key={label} style={width ? { width } : undefined} />
                    ))}
                </colgroup>
                <thead>
                    <tr className="border-b border-border-soft bg-bg">
                        {columns.map(([label]) => (
                            <th key={label} scope="col" className={head}>
                                {label}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {rows.length === 0 ? (
                        <tr>
                            {/* ASUMSI: keadaan kosong tidak ada di desain. */}
                            <td colSpan={columns.length} className={`${cell} text-center text-fg-subtle`}>
                                Belum ada naskah pada pilihan ini.
                            </td>
                        </tr>
                    ) : (
                        rows.map((document) => {
                            const validity = formatValidity(document);
                            const note = carryoverNote(document);

                            return (
                                <tr key={document.id} className="border-b border-border-soft bg-surface last:border-b-0">
                                    <td className={cell}>
                                        <TwoLine main={documentCode(document)} sub={document.type} />
                                    </td>
                                    <td className={cell}>
                                        <TwoLine main={document.title} sub={document.partner} />
                                    </td>
                                    <td className={cell}>
                                        <TwoLine main={validity.start} sub={validity.end} />
                                    </td>
                                    {compact ? null : <td className={cell}>{amiYearLabel(document.sourceAcademicYear)}</td>}
                                    <td className={cell}>
                                        <StatusBadge status={document.status} />
                                    </td>
                                    {compact ? null : <td className={cell}>{note.danger ? <span className="text-[12px] font-medium text-danger-text">{note.text}</span> : note.text}</td>}
                                </tr>
                            );
                        })
                    )}
                </tbody>
            </table>
        </div>
    );
}

/**
 * Daftar naskah carry-over (US-3.1, S5-03 sesi 3), termasuk badge carry-over (bagian UI-C08). Figma KSDAS 106:2745
 * (admin) & 125:1485 (Kaprodi). Murni tampilan: status tiap naskah dari BE (kontrak `carryover` di
 * lib/modul-c/carryover.js); FE hanya menghitung jumlah per status, menyaring, dan menyusun keterangan.
 * - Lengkap (Admin Penuh): banner, 3 kartu ringkasan, filter (TA & prodi dari halaman + status), tabel 6 kolom.
 * - `compact` (peran lain): tabel 4 kolom tanpa banner/kartu/filter status; baris Kedaluwarsa disembunyikan (keputusan
 *   Panji 07/12). ASUMSI (keputusan Panji 08/12, tidak ada di desain 125:1485): bila halaman memberi `filters` (pengguna
 *   dengan lebih dari satu prodi, mis. Dekan), baris "Filter:" berisi `filters` saja ditampilkan di atas tabel.
 * - `sample`: data contoh (mode tanpa database, hanya saat `npm run dev`) → badge "Data contoh".
 *
 * Props:
 * - data: { academicYear, previousAcademicYear, documents[] } | null = null   (null = belum ada data)
 * - sample: boolean = false
 * - compact: boolean = false
 * - filters: ReactNode = null      dropdown milik halaman: TA & prodi (lengkap, desain 106:2818 & 106:2825);
 *                                  prodi saja (compact, hanya bila pengguna punya lebih dari satu prodi)
 * - loading: boolean = false       data sedang dimuat ulang (tampilan meredup)
 *
 * Contoh: <CarryOverPanel data={carryover} sample={isSample} filters={<FilterDropdown … />} />
 */
export default function CarryOverPanel({ data = null, sample = false, compact = false, filters = null, loading = false }) {
    const [status, setStatus] = useState(ALL_STATUS);
    const documents = data?.documents ?? [];
    const counts = countByStatus(documents);
    const rows = visibleRows(documents, { compact, status: compact ? ALL_STATUS : status });
    const yearName = data?.academicYear ? amiYearLabel(data.academicYear) : 'AMI';
    const showFilters = !compact || filters !== null;

    return (
        <div aria-busy={loading || undefined} className={`flex flex-col gap-4 transition-opacity ${loading ? 'opacity-60' : ''}`}>
            {sample ? <SampleNotice /> : null}
            {!compact && data ? (
                <>
                    <Banner>{carryoverBanner(data)}</Banner>
                    <div className="grid gap-4 md:grid-cols-3">
                        {summaryCards(data, counts).map((card) => (
                            <SummaryCard key={card.status} card={card} />
                        ))}
                    </div>
                </>
            ) : null}
            {showFilters ? (
                <div className="flex flex-wrap items-center gap-2.5">
                    <span className="text-[12.5px] leading-[normal] font-semibold text-fg-label">Filter:</span>
                    {filters}
                    {compact ? null : (
                        <FilterDropdown label="Status carry-over" icon="status" widthClass="w-[190px]" options={statusOptions(counts)} value={status} onChange={setStatus} />
                    )}
                </div>
            ) : null}
            <section aria-label={`Naskah dihitung di ${yearName}`} className="flex flex-col gap-[14px] rounded-tile border border-border-soft bg-surface px-5 py-[18px]">
                <h2 className="flex items-center gap-2 text-[15px] leading-[normal] font-bold text-fg">
                    <MaskIcon src={repeatIcon} width={17} height={17} className="block text-fg" />
                    Naskah dihitung di {yearName}
                </h2>
                <CarryOverTable rows={rows} compact={compact} academicYearName={yearName} />
            </section>
        </div>
    );
}
