/**
 * Ikon SVG dari Figma KSDAS, dipakai apa adanya (mis. ProdiFilterBar, AnalyticSummaryCharts). Warnanya tetap seperti
 * di file SVG; untuk ikon satu warna yang harus ikut mode gelap, pakai MaskIcon (components/modul-c/MaskIcon.jsx).
 *
 * Props:
 * - icon: { src, box, width, height, left, top }
 *   `box` = ukuran bingkai ikon di Figma; `width`/`height` = ukuran root SVG; `left`/`top` = posisi gambar
 *   di dalam bingkai (hasil inset layer Figma), sehingga letaknya sama persis dengan desain.
 *
 * Bingkai memakai `display: block` (bukan inline-block) agar tidak ikut garis dasar teks: di dalam pembungkus
 * yang bukan flex (mis. centang checkbox), inline-block terdorong turun oleh tinggi baris induknya.
 *
 * Contoh: <AssetIcon icon={{ src: infoIcon, box: 15, width: 12.5, height: 12.5, left: 1.25, top: 1.25 }} />
 */
export default function AssetIcon({ icon }) {
    const { src, box, width, height, left = 0, top = 0 } = icon;

    return (
        <span aria-hidden="true" className="relative block shrink-0" style={{ width: box, height: box }}>
            <img src={src} alt="" width={width} height={height} className="absolute max-w-none" style={{ left, top }} />
        </span>
    );
}
