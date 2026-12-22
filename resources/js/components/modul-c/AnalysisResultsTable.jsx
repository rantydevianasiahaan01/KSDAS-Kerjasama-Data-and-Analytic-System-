import { useId } from 'react';
import { documentCode } from '../../lib/modul-c/benefits';
import { formatValidity } from '../../lib/modul-c/carryover';
import { STATUS_OPTIONS } from '../../lib/modul-c/analytics';
import { GREEN_BADGE } from '../../lib/modul-c/tones';
import Pagination from '../ui/Pagination';
import AssetIcon from './AssetIcon';
import infoIcon from './icons/info.svg';

/** Info 14 px, sama dengan panel "Kontribusi per Program Studi" (Figma KSDAS 106:6789). */
const INFO_ICON_SMALL = { src: infoIcon, box: 14, width: 11.6667, height: 11.6667, left: 1.1667, top: 1.1667 };

/**
 * Warna pil status (ASUMSI: tabel ini tidak ada di desain). Aktif & Kedaluwarsa = warna badge tabel carry-over
 * (Figma 106:2874: #e4f4ea/#16783c, #fde8e8/#e04646); Akan berakhir = kuning "Menunggu" Modul C (warning-soft/warning-icon).
 */
const STATUS_TONES = {
    active: GREEN_BADGE,
    expiring: 'bg-warning-soft text-warning-icon',
    expired: 'bg-danger-soft text-danger-text',
};
const STATUS_LABELS = Object.fromEntries(STATUS_OPTIONS.map((option) => [option.value, option.label]));

/** Kolom & lebar (px; null = sisa lebar). Kepala & sel sama dengan tabel carry-over (CarryOverPanel). */
const COLUMNS = [
    ['Nomor', 100],
    ['Judul & mitra', null],
    ['Program studi', 180],
    ['Berlaku', 150],
    ['Status', 124],
    ['Aksi', 116],
];
const head = 'px-[7px] py-[11px] text-left align-middle text-[11.5px] leading-[normal] font-semibold text-fg-subtle uppercase first:pl-4 last:pr-4';
const cell = 'px-[7px] py-[13px] align-middle text-[12.5px] leading-[normal] text-fg-label first:pl-4 last:pr-4';

function TwoLine({ main, sub }) {
    return (
        <span className="flex flex-col gap-[3px] leading-[normal] break-words">
            <span className="text-[13px] font-semibold text-fg">{main}</span>
            {sub ? <span className="text-[11.5px] text-fg-subtle">{sub}</span> : null}
        </span>
    );
}

function StatusPill({ status }) {
    return (
        <span
            className={`inline-flex items-center rounded-[20px] px-2.5 py-1 text-[11.5px] leading-[normal] font-semibold whitespace-nowrap ${STATUS_TONES[status] ?? 'bg-progress-track text-fg-subtle'}`}
        >
            {STATUS_LABELS[status] ?? status}
        </span>
    );
}

/**
 * Tautan per baris. Admin: "Lihat detail" ke halaman detail Modul B. Peran lain: "Lihat di daftar" ke daftar naskah,
 * karena Modul B belum punya halaman detail untuk user (ASUMSI, label & tujuan menunggu keputusan PM).
 */
function DetailLink({ href, admin }) {
    if (!href) return <span className="text-fg-subtle">–</span>;

    return (
        <a
            href={href}
            className="inline-flex h-8 items-center rounded-control-sm px-2.5 text-[12px] font-bold whitespace-nowrap text-link hover:bg-surface-muted hover:underline focus-visible:outline-2 focus-visible:outline-link"
        >
            {admin ? 'Lihat detail' : 'Lihat di daftar'}
        </a>
    );
}

/**
 * Tabel rincian naskah hasil Generate di halaman Analisis (temuan audit H10). Baris per halaman dikirim server
 * (`results` dari AnalysisLivewire::muat(), halaman lain lewat muatRincian()); komponen ini murni tampilan.
 * ASUMSI: tabel ini tidak ada di desain Figma KSDAS (Analisis 363:7643). Judul, teks, kolom, warna status, dan letaknya
 * (paling bawah hasil) dibuat dengan gaya tabel carry-over Modul C; menunggu pemeriksaan UI/UX.
 *
 * Props:
 * - results: { items: { id, type, number, title, partner, status: 'active'|'expiring'|'expired', startDate, endDate,
 *     programNames: string[] }[], total, page, perPage, lastPage }   (bentuk AnalysisReportService::results)
 * - loading: boolean = false       true = halaman lain sedang dimuat (baris lama diredupkan, pindah halaman diabaikan)
 * - detailHref(item) → string|null = () => null   alamat "Lihat detail" (null = tanpa tautan)
 * - adminLinks: boolean = false    true = label "Lihat detail" (halaman detail admin), false = "Lihat di daftar"
 * - onPageChange(page)             dipanggil saat halaman lain dipilih
 *
 * Contoh: <AnalysisResultsTable results={result.results} loading={pageLoading} onPageChange={changeResultsPage}
 *   detailHref={(item) => documentDetailHref(item, role)} adminLinks={role === 'admin'} />
 */
export default function AnalysisResultsTable({ results, loading = false, detailHref = () => null, adminLinks = false, onPageChange = () => {} }) {
    const titleId = useId();
    const items = results?.items ?? [];
    const total = results?.total ?? 0;

    const goTo = (page) => {
        if (!loading && page !== results?.page) onPageChange(page);
    };

    return (
        <section
            aria-labelledby={titleId}
            aria-busy={loading || undefined}
            className={`flex min-w-0 flex-col gap-4 rounded-tile border border-border-soft bg-surface px-5 pt-[18px] font-inter ${total > 0 ? '' : 'pb-[18px]'}`}
        >
            <div className="flex flex-col gap-1.5">
                <h2 id={titleId} className="text-[15px] leading-normal font-bold text-fg">
                    Rincian Naskah
                </h2>
                <p className="flex items-center gap-1.5 text-[12px] leading-normal text-fg-subtle">
                    <AssetIcon icon={INFO_ICON_SMALL} />
                    Naskah sesuai filter, tanggal mulai terbaru di atas.
                </p>
            </div>

            <div className="overflow-x-auto rounded-control border border-border-soft">
                <table className="w-full min-w-[880px] table-fixed border-collapse">
                    <caption className="sr-only">Rincian naskah hasil Generate</caption>
                    <colgroup>
                        {COLUMNS.map(([label, width]) => (
                            <col key={label} style={width ? { width } : undefined} />
                        ))}
                    </colgroup>
                    <thead>
                        <tr className="border-b border-border-soft bg-bg">
                            {COLUMNS.map(([label]) => (
                                <th key={label} scope="col" className={head}>
                                    {label}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody className={loading ? 'opacity-60' : undefined}>
                        {items.length === 0 ? (
                            <tr>
                                <td colSpan={COLUMNS.length} className={`${cell} text-center text-fg-subtle`}>
                                    Tidak ada naskah sesuai filter.
                                </td>
                            </tr>
                        ) : (
                            items.map((item) => {
                                const validity = formatValidity(item);

                                return (
                                    <tr key={item.id} className="border-b border-border-soft bg-surface last:border-b-0">
                                        <td className={cell}>
                                            <TwoLine main={documentCode(item)} sub={item.type} />
                                        </td>
                                        <td className={cell}>
                                            <TwoLine main={item.title || '–'} sub={[item.partner, item.number].filter(Boolean).join(' · ')} />
                                        </td>
                                        <td className={`${cell} break-words`}>{item.programNames?.length ? item.programNames.join(', ') : '–'}</td>
                                        <td className={cell}>
                                            <TwoLine main={validity.start} sub={validity.end} />
                                        </td>
                                        <td className={cell}>
                                            <StatusPill status={item.status} />
                                        </td>
                                        <td className={cell}>
                                            <DetailLink href={detailHref(item)} admin={adminLinks} />
                                        </td>
                                    </tr>
                                );
                            })
                        )}
                    </tbody>
                </table>
            </div>

            {/* Kaki tabel: ui/Pagination bersama ("Menampilkan 1–10 dari N naskah" + nomor halaman), selebar kartu. */}
            {total > 0 ? (
                <div className="-mx-5 border-t border-border-soft">
                    <Pagination page={results.page} pageSize={results.perPage} total={total} onPageChange={goTo} noun="naskah" />
                </div>
            ) : null}
        </section>
    );
}
