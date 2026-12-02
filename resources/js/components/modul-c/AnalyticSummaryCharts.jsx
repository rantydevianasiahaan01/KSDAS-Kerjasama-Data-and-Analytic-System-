import ColumnChart from './ColumnChart';

/** Kartu ringkasan Figma Analisis: warna angka per status (Kedaluwarsa memang abu-abu di desain). */
const CARDS = [
    { key: 'total', label: 'Total naskah', valueClass: 'text-fg' },
    { key: 'active', label: 'Aktif', valueClass: 'text-success' },
    { key: 'expiring', label: 'Akan berakhir', valueClass: 'text-attention' },
    { key: 'expired', label: 'Kedaluwarsa', valueClass: 'text-fg-body' },
];

/** Warna batang per jenis (Figma: MoU navy, PKS biru, IA biru keabuan). Jenis lain memakai warna batang utama. */
const TYPE_FILL = { MoU: 'bg-bar', PKS: 'bg-info', IA: 'bg-connector' };

const EMPTY_SUMMARY = { total: 0, active: 0, expiring: 0, expired: 0, byType: [], byYear: [] };

const cardClass = 'flex min-w-0 flex-1 flex-col rounded-tile border border-border bg-surface px-6 py-5';

function ChartPanel({ id, title, children }) {
    return (
        <section aria-labelledby={id} className={`${cardClass} gap-5`}>
            <h2 id={id} className="text-[20px] leading-normal font-bold text-fg">
                {title}
            </h2>
            {children}
        </section>
    );
}

/**
 * Bar horizontal per jenis (Figma: track 330×16 radius 8, isi tanpa radius sehingga ujung kanan persegi).
 * Tidak memakai ui/ProgressBar karena isinya selalu membulat di kedua ujung.
 */
function TypeBars({ items }) {
    const max = Math.max(...items.map((item) => item.value), 1);

    return (
        <ul aria-label="Naskah per jenis" className="flex flex-col gap-[22px]">
            {items.map((item) => (
                <li key={item.id} className="flex items-center gap-3">
                    <span className="w-11 shrink-0 text-[16px] leading-normal font-medium text-fg-body">{item.label}</span>
                    <div
                        role="progressbar"
                        aria-label={item.label}
                        aria-valuemin={0}
                        aria-valuemax={max}
                        aria-valuenow={item.value}
                        className="h-4 min-w-0 shrink basis-[330px] overflow-hidden rounded-lg bg-progress-track"
                    >
                        <div className={`h-full ${TYPE_FILL[item.id] ?? 'bg-bar'}`} style={{ width: `${(item.value / max) * 100}%` }} />
                    </div>
                    <span className="shrink-0 text-[16px] leading-normal font-bold text-fg">{item.value}</span>
                </li>
            ))}
        </ul>
    );
}

/**
 * UI-C02 AnalyticSummaryCharts (US-1.1): 4 kartu ringkasan + grafik "Naskah per jenis" dan "Naskah per tahun"
 * (Figma Analisis 785:2032). Bisa dipasang di Analisis maupun Beranda.
 *
 * Props:
 * - summary: { total, active, expiring, expired, byType: {id,label,value}[], byYear: {id,label,value}[] }
 *   hasil summarizeDocuments() di lib/modul-c/analytics.js atau ringkasan jadi dari backend.
 *
 * Contoh: <AnalyticSummaryCharts summary={summarizeDocuments(documents, filter)} />
 */
export default function AnalyticSummaryCharts({ summary = EMPTY_SUMMARY }) {
    return (
        <div className="flex flex-col gap-6">
            <section aria-label="Ringkasan naskah" className="flex gap-5">
                {CARDS.map((card) => (
                    <article key={card.key} className={`${cardClass} gap-1.5`}>
                        <h2 className="text-[16px] leading-normal font-medium text-fg-body">{card.label}</h2>
                        <p className={`text-[36px] leading-normal font-bold ${card.valueClass}`}>{summary[card.key]}</p>
                    </article>
                ))}
            </section>

            <div className="flex gap-5">
                <ChartPanel id="grafik-jenis" title="Naskah per jenis">
                    <TypeBars items={summary.byType} />
                </ChartPanel>
                <ChartPanel id="grafik-tahun" title="Naskah per tahun">
                    <ColumnChart label="Naskah per tahun" items={summary.byYear} />
                </ChartPanel>
            </div>
        </div>
    );
}
