/** Tinggi batang tertinggi (Figma "Naskah per tahun": batang 44×150, radius 6). */
const PLOT_HEIGHT = 150;

/**
 * BarChart Modul C: grafik kolom vertikal satu seri, nilai di atas batang, label di bawah.
 * Props: `items`: { id, label, value }[], `label`: nama grafik untuk pembaca layar.
 * Contoh: <ColumnChart label="Naskah per tahun" items={summary.byYear} />
 */
export default function ColumnChart({ items = [], label }) {
    const max = Math.max(...items.map((item) => item.value), 1);

    return (
        <ol aria-label={label} className="flex items-end justify-between gap-2">
            {items.map((item) => (
                // DOM: label dulu agar pembaca layar membaca "2024, 3"; tampilan dibalik (nilai di atas).
                <li key={item.id} title={`${item.label}: ${item.value}`} className="flex min-w-0 flex-col-reverse items-center gap-1.5">
                    <span className="text-[14px] leading-normal font-medium text-fg-body">{item.label}</span>
                    <span aria-hidden="true" className="w-11 rounded-map bg-bar" style={{ height: `${(item.value / max) * PLOT_HEIGHT}px` }} />
                    <span className="text-[14px] leading-normal font-bold text-fg">{item.value}</span>
                </li>
            ))}
        </ol>
    );
}
