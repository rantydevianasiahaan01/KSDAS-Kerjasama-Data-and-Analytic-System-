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

/** Kartu grafik (Figma 106:6747): border #e6e5e2, radius 12, padding 18/20, jarak 16, judul Inter Bold 15. */
function ChartPanel({ id, title, children }) {
    return (
        <section aria-labelledby={id} className="flex min-w-0 flex-1 flex-col gap-4 rounded-tile border border-border-soft bg-surface px-5 py-[18px]">
            <h2 id={id} className="text-[15px] leading-normal font-bold text-fg">
                {title}
            </h2>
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
 * Daftar batang mendatar, gaya "Jumlah Naskah per Jenis" (Figma 106:6749): label 180 px, batang 240×10 radius 5
 * (latar #ecebe8, isi navy), angka 26 px. Lebar isi = nilai ÷ nilai terbesar. Dipakai juga untuk Bidang & Skop mitra
 * dan "Kontribusi per Program Studi" (MultiProdiContributionTab). Label terpotong tetap terbaca lewat tooltip.
 * `items`: { id, label, value }[]; `id` boleh null (baris "Tanpa kategori"/"Belum diisi").
 */
export function BarList({ label, items }) {
    const max = Math.max(...items.map((item) => item.value), 1);

    return (
        <ul aria-label={label} className="flex flex-col gap-3.5">
            {items.map((item) => (
                <li key={item.id ?? `kosong-${item.label}`} className="flex items-center gap-3">
                    <span title={item.label} className="w-[180px] min-w-0 shrink truncate text-[12.5px] leading-normal font-medium text-fg-label">
                        {item.label}
                    </span>
                    <div
                        role="progressbar"
                        aria-label={item.label}
                        aria-valuemin={0}
                        aria-valuemax={max}
                        aria-valuenow={item.value}
                        className="h-2.5 w-[240px] min-w-0 shrink overflow-hidden rounded-[5px] bg-progress-track"
                    >
                        <div className="h-full rounded-[5px] bg-bar" style={{ width: `${(item.value / max) * 100}%` }} />
                    </div>
                    <span className="w-[26px] shrink-0 text-[12.5px] leading-normal font-bold text-fg">{item.value}</span>
                </li>
            ))}
        </ul>
    );
}

/**
 * "Status Naskah" (Figma 106:6767 & 106:6772): batang bertumpuk 16 px radius 8 (lebar bagian = jumlah ÷ total)
 * + legenda titik 9 px, Inter Medium 12.
 */
function StatusBar({ summary }) {
    const total = STATUS_ITEMS.reduce((sum, item) => sum + summary[item.key], 0);
    const description = STATUS_ITEMS.map((item) => `${item.label} ${summary[item.key]}`).join(', ');

    return (
        <>
            <div role="img" aria-label={`Status naskah: ${description}`} className="flex h-4 w-full overflow-hidden rounded-control-sm bg-progress-track">
                {total > 0
                    ? STATUS_ITEMS.filter((item) => summary[item.key] > 0).map((item) => (
                          <div key={item.key} className={`h-full shrink-0 ${item.fill}`} style={{ width: `${(summary[item.key] / total) * 100}%` }} />
                      ))
                    : null}
            </div>
            <ul aria-label="Keterangan status naskah" className="flex flex-wrap items-center gap-x-[18px] gap-y-2 text-[12px] leading-normal font-medium text-fg-label">
                {STATUS_ITEMS.map((item) => (
                    <li key={item.key} className="flex items-center gap-1.5">
                        <span aria-hidden="true" className={`size-[9px] shrink-0 rounded-full ${item.fill}`} />
                        {item.label} ({summary[item.key]})
                    </li>
                ))}
                <li title={DRAFT_REASON} className="flex items-center gap-1.5">
                    <span aria-hidden="true" className="size-[9px] shrink-0 rounded-full bg-connector" />
                    Draft (menunggu BE)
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
    return (
        <div className="flex flex-col gap-5 font-inter">
            <section aria-label="Ringkasan naskah" className="flex gap-4 max-sm:grid max-sm:grid-cols-2">
                {CARDS.map((card) => (
                    <SummaryCard key={card.key} card={card} value={summary[card.key] ?? 0} caption={card.caption ?? totalCaption} />
                ))}
            </section>

            <div className="flex items-start gap-4 max-md:flex-col max-md:items-stretch">
                <ChartPanel id="grafik-jenis" title="Jumlah Naskah per Jenis">
                    <BarList label="Naskah per jenis" items={summary.byType} />
                </ChartPanel>
                <ChartPanel id="grafik-status" title="Status Naskah">
                    <StatusBar summary={summary} />
                </ChartPanel>
            </div>

            {/* ASUMSI: kedua grafik ini TIDAK ADA di desain Figma KSDAS (revisi klien S3: bar chart bidang/skop).
                Gaya mengikuti "Jumlah Naskah per Jenis"; hitungan per naskah sama dengan BE (byCategory/byScope).
                Judul "Skop" = istilah revisi klien untuk skala wilayah mitra; perlu dicek UI/UX & SA. */}
            {showPartnerCharts ? (
                <div className="flex items-start gap-4 max-md:flex-col max-md:items-stretch">
                    <ChartPanel id="grafik-bidang" title="Naskah per Bidang Mitra">
                        <BarList label="Naskah per bidang mitra" items={summary.byCategory ?? []} />
                    </ChartPanel>
                    <ChartPanel id="grafik-skop" title="Naskah per Skop Mitra">
                        <BarList label="Naskah per skop mitra" items={summary.byScope ?? []} />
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
