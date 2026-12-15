import { useId, useState } from 'react';
import AssetIcon from './AssetIcon';
import ColumnChart from './ColumnChart';
import cardCheckIcon from './icons/card-check.svg';
import cardClockIcon from './icons/card-clock.svg';
import cardDocumentIcon from './icons/card-document.svg';
import cardPartnerIcon from './icons/card-partner.svg';

/** Ikon kartu (Figma KSDAS 106:6702): bingkai 21 px di tengah lingkaran 40 px; posisi gambar = inset layer Figma. */
const CARD_ICONS = {
    document: { src: cardDocumentIcon, box: 21, width: 14, height: 17.5, left: 3.5, top: 1.75 },
    check: { src: cardCheckIcon, box: 21, width: 15.75, height: 11.375, left: 2.625, top: 4.375 },
    clock: { src: cardClockIcon, box: 21, width: 15.75, height: 15.75, left: 2.625, top: 2.625 },
    partner: { src: cardPartnerIcon, box: 21, width: 10.5, height: 15.75, left: 5.25, top: 2.625 },
};

/**
 * 4 kartu ringkasan (Figma 106:6702). Warna memakai token terdekat agar mode gelap ikut:
 * latar ikon #e7ecf5/#e4f4ea/#fbf1da → surface-selected/badge-active-bg/warning-soft;
 * keterangan #16a34a/#c78c29 → success-strong/warning-icon. Keterangan kartu Total diisi prop `totalCaption`.
 */
const CARDS = [
    { key: 'total', label: 'Total Naskah', icon: 'document', iconBg: 'bg-surface-selected', caption: null, captionClass: 'text-fg' },
    { key: 'active', label: 'Naskah Aktif', icon: 'check', iconBg: 'bg-badge-active-bg', caption: 'Masih berlaku', captionClass: 'text-success-strong' },
    { key: 'expiring', label: 'Akan Berakhir', icon: 'clock', iconBg: 'bg-warning-soft', caption: '≤ 30 hari', captionClass: 'text-warning-icon' },
    { key: 'partners', label: 'Mitra Kerja Sama', icon: 'partner', iconBg: 'bg-surface-selected', caption: 'Mitra terkait', captionClass: 'text-fg' },
];

/** Bagian batang "Status Naskah" (Figma 106:6767): #16a34a, #e1a83c, #e04646 → success-strong, highlight, danger-strong. */
const STATUS_ITEMS = [
    { key: 'active', label: 'Aktif', fill: 'bg-success-strong' },
    { key: 'expiring', label: 'Akan berakhir', fill: 'bg-highlight' },
    { key: 'expired', label: 'Kedaluwarsa', fill: 'bg-danger-strong' },
];

/** Status Draft ada di desain, tetapi belum ada di data BE/SA: tampil di legenda saja, tanpa angka & batang. */
const DRAFT_REASON = 'Status Draft belum tersedia di data (menunggu BE/SA).';

const EMPTY_SUMMARY = { total: 0, active: 0, expiring: 0, expired: 0, partners: 0, byType: [], byYear: [], byCategory: [], byScope: [] };

/** Urutan skala wilayah mitra di grafik Skop: luas → sempit (sama dengan urutan indikator AMI 1–3). */
const SCOPE_ORDER = ['internasional', 'nasional', 'lokal'];

/** Baris yang tampil sebelum "Tampilkan semua" di grafik Bidang Mitra (agar tingginya sebanding dengan kartu Skop). */
const CATEGORY_LIMIT = 4;

/**
 * Persen dari dasar `total`, dibulatkan ke bilangan bulat. Pembulatan per baris bisa membuat jumlahnya 99% atau 101%.
 * Hanya dipakai untuk data yang satu naskahnya masuk tepat satu kelompok (jenis, status, bidang, skop).
 */
const percentOf = (value, total) => (total > 0 ? Math.round((value / total) * 100) : 0);

const hasId = (item) => item.id !== null && item.id !== undefined;

/**
 * Urutkan baris grafik. `order`: 'data' = apa adanya; 'desc' = nilai terbesar dulu (stabil); daftar id = urutan tetap
 * (id lain di belakangnya). Baris tanpa id ("Tanpa kategori"/"Belum diisi") selalu paling bawah.
 */
function orderItems(items, order) {
    if (order === 'data') return items;
    const known = items.filter(hasId);
    const rank = (item) => {
        const index = order.indexOf(item.id);
        return index === -1 ? order.length : index;
    };
    const sorted = order === 'desc' ? [...known].sort((a, b) => b.value - a.value) : [...known].sort((a, b) => rank(a) - rank(b));

    return [...sorted, ...items.filter((item) => !hasId(item))];
}

/**
 * Kartu grafik (Figma 106:6747): border #e6e5e2, radius 12, padding 18/20, jarak 16, judul Inter Bold 15.
 * `meta` (opsional): teks kecil di kanan judul, mis. "Total 16 naskah" sebagai dasar persen.
 * ASUMSI: perapian tata letak (untuk Cahaya): teks `meta` tidak ada di desain.
 */
function ChartPanel({ id, title, meta = null, children }) {
    return (
        <section aria-labelledby={id} className="flex min-w-0 flex-1 flex-col gap-4 rounded-tile border border-border-soft bg-surface px-5 py-[18px]">
            <div className="flex items-baseline justify-between gap-3">
                <h2 id={id} className="text-[15px] leading-normal font-bold text-fg">
                    {title}
                </h2>
                {meta ? <span className="shrink-0 text-[12px] leading-normal font-medium text-fg-subtle">{meta}</span> : null}
            </div>
            {children}
        </section>
    );
}

function SummaryCard({ card, value, caption }) {
    return (
        <article className="flex min-w-0 flex-1 flex-col items-start gap-2.5 rounded-tile border border-border-soft bg-surface px-[18px] py-4">
            <span aria-hidden="true" className={`flex size-10 items-center justify-center rounded-[20px] ${card.iconBg}`}>
                <AssetIcon icon={CARD_ICONS[card.icon]} />
            </span>
            <p className="text-[26px] leading-normal font-bold text-fg">{value}</p>
            <h2 className="text-[12.5px] leading-normal font-medium text-fg-subtle">{card.label}</h2>
            <p className={`flex items-center gap-[5px] text-[11.5px] leading-normal font-medium ${card.captionClass}`}>
                <span aria-hidden="true" className="size-[7px] shrink-0 rounded-full bg-current" />
                {caption}
            </p>
        </article>
    );
}

/**
 * Kolom angka di kanan baris grafik: jumlah (tebal) + persen (kecil, opsional). Lebar tetap agar angka antarbaris
 * sejajar; baris bernilai 0 diredupkan (warna fg-subtle, kontras tetap terbaca).
 */
function ValueCell({ value, percent = null, empty = false }) {
    return (
        <span className="flex shrink-0 items-baseline justify-end gap-1.5 tabular-nums">
            <span className={`min-w-[26px] text-right text-[12.5px] leading-normal font-bold ${empty ? 'text-fg-subtle' : 'text-fg'}`}>{value}</span>
            {percent === null ? null : <span className="w-[34px] text-right text-[11.5px] leading-normal font-medium text-fg-subtle">{percent}%</span>}
        </span>
    );
}

/** Tombol "Tampilkan semua (N)" / "Tampilkan lebih sedikit", gaya sama dengan panel Naskah Lintas Prodi. */
function ExpandButton({ expanded, count, controls, onToggle }) {
    return (
        <button
            type="button"
            aria-expanded={expanded}
            aria-controls={controls}
            onClick={onToggle}
            className="self-start rounded-control-sm text-[12px] leading-normal font-semibold text-link hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link"
        >
            {expanded ? 'Tampilkan lebih sedikit' : `Tampilkan semua (${count})`}
        </button>
    );
}

/**
 * Daftar batang mendatar, gaya "Jumlah Naskah per Jenis" (Figma 106:6749): latar batang progress-track, isi navy (bar),
 * label Medium 12,5, angka Bold 12,5. Lebar isi = nilai ÷ nilai terbesar. Dipakai juga untuk Bidang & Skop mitra dan
 * "Kontribusi per Program Studi" (MultiProdiContributionTab). Label terpotong tetap terbaca lewat tooltip baris.
 * ASUMSI: perapian tata letak (untuk Cahaya): desain memakai label 180 px + batang 240×10 px berlebar tetap; di sini label
 * 38% (maks. 180 px) dan batang mengisi sisa kartu (tinggi 12 px, ujung bulat), ditambah persen, urutan, baris 0
 * diredupkan/diringkas, dan batas baris. Semua parameter baru opsional: pemanggilan lama tampil tanpa persen & tanpa batas.
 *
 * Parameter:
 * - label: string                      nama daftar untuk pembaca layar
 * - items: { id, label, value }[]      `id` boleh null (baris "Tanpa kategori"/"Belum diisi", selalu paling bawah)
 * - total: number|null = null          dasar persen; null = tanpa persen (mis. kontribusi prodi yang dihitung berulang)
 * - order: 'data'|'desc'|string[] = 'data'   lihat orderItems()
 * - collapseZero: boolean = false      baris bernilai 0 diringkas menjadi satu baris "Belum ada naskah: …"
 * - limit: number|null = null          baris yang tampil sebelum "Tampilkan semua (N)"
 */
export function BarList({ label, items, total = null, order = 'data', collapseZero = false, limit = null }) {
    const listId = useId();
    const [expanded, setExpanded] = useState(false);
    const ordered = orderItems(items, order);
    const rows = collapseZero ? ordered.filter((item) => item.value > 0) : ordered;
    const zeros = collapseZero ? ordered.filter((item) => item.value === 0) : [];
    const visible = limit !== null && !expanded ? rows.slice(0, limit) : rows;
    // Skala memakai semua baris (termasuk yang tersembunyi) agar panjang batang tidak berubah saat dibuka.
    const max = Math.max(...rows.map((item) => item.value), 1);

    return (
        <div className="flex flex-col gap-3">
            {rows.length > 0 ? (
                <ul id={listId} aria-label={label} className="flex flex-col gap-3.5">
                    {visible.map((item) => {
                        const empty = item.value === 0;
                        const percent = total === null ? null : percentOf(item.value, total);
                        const valueText = percent === null ? `${item.value} naskah` : `${item.value} naskah, ${percent}%`;

                        return (
                            <li key={item.id ?? `kosong-${item.label}`} title={`${item.label}: ${valueText}`} className="flex items-center gap-3">
                                <span
                                    className={`w-[38%] max-w-[180px] shrink-0 truncate text-[12.5px] leading-normal font-medium ${empty ? 'text-fg-subtle' : 'text-fg-label'}`}
                                >
                                    {item.label}
                                </span>
                                <div
                                    role="progressbar"
                                    aria-label={item.label}
                                    aria-valuemin={0}
                                    aria-valuemax={max}
                                    aria-valuenow={item.value}
                                    aria-valuetext={valueText}
                                    className="h-3 min-w-0 flex-1 overflow-hidden rounded-full bg-progress-track"
                                >
                                    {empty ? null : <div className="h-full min-w-1.5 rounded-full bg-bar" style={{ width: `${(item.value / max) * 100}%` }} />}
                                </div>
                                <ValueCell value={item.value} percent={percent} empty={empty} />
                            </li>
                        );
                    })}
                </ul>
            ) : null}
            {limit !== null && rows.length > limit ? (
                <ExpandButton expanded={expanded} count={rows.length} controls={listId} onToggle={() => setExpanded((value) => !value)} />
            ) : null}
            {zeros.length > 0 ? (
                <p className="text-[12px] leading-normal text-fg-subtle">
                    <span className="font-semibold">Belum ada naskah:</span> {zeros.map((item) => item.label).join(' · ')}
                </p>
            ) : null}
        </div>
    );
}

/**
 * "Status Naskah" (Figma 106:6767 & 106:6772): batang bertumpuk 100% (lebar bagian = jumlah ÷ total) + legenda.
 * ASUMSI: perapian tata letak (untuk Cahaya): desain memakai legenda satu baris "Aktif (n)"; di sini legenda berupa daftar
 * (titik, label, jumlah, persen) agar tinggi kartu sebanding dengan "Jumlah Naskah per Jenis", batang berujung bulat dengan
 * celah tipis antarbagian, dan status bernilai 0 diredupkan. Draft tetap tanpa angka (menunggu BE/SA).
 */
function StatusBar({ summary }) {
    const total = STATUS_ITEMS.reduce((sum, item) => sum + summary[item.key], 0);
    const description = STATUS_ITEMS.map((item) => `${item.label} ${summary[item.key]}`).join(', ');

    return (
        <>
            <div role="img" aria-label={`Status naskah: ${description}`} className="flex h-4 w-full gap-0.5 overflow-hidden rounded-full bg-progress-track">
                {total > 0
                    ? STATUS_ITEMS.filter((item) => summary[item.key] > 0).map((item) => (
                          <div key={item.key} className={`h-full ${item.fill}`} style={{ flex: `${summary[item.key]} 1 0%` }} />
                      ))
                    : null}
            </div>
            <ul aria-label="Keterangan status naskah" className="flex flex-col gap-3 text-[12.5px] leading-normal">
                {STATUS_ITEMS.map((item) => {
                    const value = summary[item.key];
                    const empty = value === 0;

                    return (
                        <li key={item.key} className="flex items-center gap-2">
                            <span aria-hidden="true" className={`size-[9px] shrink-0 rounded-full ${item.fill} ${empty ? 'opacity-40' : ''}`} />
                            <span className={`min-w-0 flex-1 truncate font-medium ${empty ? 'text-fg-subtle' : 'text-fg-label'}`}>{item.label}</span>
                            <ValueCell value={value} percent={percentOf(value, total)} empty={empty} />
                        </li>
                    );
                })}
                <li title={DRAFT_REASON} className="flex items-center gap-2">
                    <span aria-hidden="true" className="size-[9px] shrink-0 rounded-full bg-connector" />
                    <span className="min-w-0 flex-1 truncate font-medium text-fg-subtle">Draft (menunggu BE)</span>
                    <span aria-hidden="true" className="min-w-[26px] pr-10 text-right font-bold text-fg-subtle">
                        —
                    </span>
                    <span className="sr-only">{DRAFT_REASON}</span>
                </li>
            </ul>
        </>
    );
}

/**
 * UI-C02 AnalyticSummaryCharts (US-1.1): 4 kartu ringkasan, "Jumlah Naskah per Jenis", dan "Status Naskah"
 * (Figma KSDAS 106:6702 & 106:6746, frame hasil Generate 121:1456). Bisa dipasang di Analisis maupun Beranda.
 *
 * Props:
 * - summary: { total, active, expiring, expired, partners, byType: {id,label,value}[], byYear: {id,label,value}[] }
 *   hasil summarizeDocuments() di lib/modul-c/analytics.js atau ringkasan jadi dari backend.
 * - totalCaption: string = 'Semua jenis'   keterangan di kartu Total (mis. 'Jenis PKS' saat difilter)
 * - showYearChart: boolean = false        grafik "Naskah per tahun" (desain lama 785:2032). Tidak ada di desain
 *   KSDAS, jadi disembunyikan; kodenya dibiarkan sampai UI/UX memutuskan.
 * - showPartnerCharts: boolean = false    grafik "Naskah per Bidang Mitra" & "Naskah per Skop Mitra" (revisi klien S3,
 *   US-1.1) dari `summary.byCategory` / `summary.byScope`. Tidak ada di desain KSDAS (ASUMSI, gaya Modul C), jadi
 *   bawaannya mati agar pemakai lain tetap mendapat tampilan sesuai desain; halaman Analisis menyalakannya.
 *
 * Contoh: <AnalyticSummaryCharts summary={summarizeDocuments(documents, filter)} totalCaption="Semua jenis" showPartnerCharts />
 */
export default function AnalyticSummaryCharts({ summary = EMPTY_SUMMARY, totalCaption = 'Semua jenis', showYearChart = false, showPartnerCharts = false }) {
    // Dasar persen = jumlah naskah hasil filter (satu naskah hanya masuk satu jenis/status/bidang/skop).
    const total = summary.total ?? 0;
    const totalMeta = `Total ${total} naskah`;

    return (
        <div className="flex flex-col gap-5 font-inter">
            <section aria-label="Ringkasan naskah" className="flex gap-4 max-sm:grid max-sm:grid-cols-2">
                {CARDS.map((card) => (
                    <SummaryCard key={card.key} card={card} value={summary[card.key] ?? 0} caption={card.caption ?? totalCaption} />
                ))}
            </section>

            {/* ASUMSI: perapian tata letak (untuk Cahaya): kedua kartu sebaris dibuat sama tinggi (desain: rata atas, tinggi
                mengikuti isi). Urutan jenis tetap seperti desain (MoU → PKS → IA), tidak diurut nilai. */}
            <div className="flex gap-4 max-md:flex-col">
                <ChartPanel id="grafik-jenis" title="Jumlah Naskah per Jenis" meta={totalMeta}>
                    <BarList label="Naskah per jenis" items={summary.byType} total={total} />
                </ChartPanel>
                <ChartPanel id="grafik-status" title="Status Naskah" meta={totalMeta}>
                    <StatusBar summary={summary} />
                </ChartPanel>
            </div>

            {/* ASUMSI: kedua grafik ini TIDAK ADA di desain Figma KSDAS (revisi klien S3: bar chart bidang/skop).
                Gaya mengikuti "Jumlah Naskah per Jenis"; hitungan per naskah sama dengan BE (byCategory/byScope).
                Judul "Skop" = istilah revisi klien untuk skala wilayah mitra; perlu dicek UI/UX & SA.
                ASUMSI: perapian tata letak (untuk Cahaya): kartu sebaris sama tinggi; Bidang diurut dari terbesar, bidang
                tanpa naskah diringkas menjadi satu baris, dan hanya CATEGORY_LIMIT baris teratas tampil sebelum "Tampilkan
                semua"; Skop diurut menurut skala wilayah (Internasional → Nasional → Lokal). */}
            {showPartnerCharts ? (
                <div className="flex gap-4 max-md:flex-col">
                    <ChartPanel id="grafik-bidang" title="Naskah per Bidang Mitra" meta={totalMeta}>
                        <BarList label="Naskah per bidang mitra" items={summary.byCategory ?? []} total={total} order="desc" collapseZero limit={CATEGORY_LIMIT} />
                    </ChartPanel>
                    <ChartPanel id="grafik-skop" title="Naskah per Skop Mitra" meta={totalMeta}>
                        <BarList label="Naskah per skop mitra" items={summary.byScope ?? []} total={total} order={SCOPE_ORDER} />
                    </ChartPanel>
                </div>
            ) : null}

            {showYearChart ? (
                <ChartPanel id="grafik-tahun" title="Naskah per tahun">
                    <ColumnChart label="Naskah per tahun" items={summary.byYear} />
                </ChartPanel>
            ) : null}
        </div>
    );
}
