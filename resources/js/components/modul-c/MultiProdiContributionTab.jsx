import { GREEN_BADGE } from '../../lib/modul-c/tones';
import { useId, useState } from 'react';
import { BarList } from './AnalyticSummaryCharts';
import AssetIcon from './AssetIcon';
import infoIcon from './icons/info.svg';
import linkIcon from './icons/link.svg';

/** Ikon Figma KSDAS: tautan 18 px (106:6853) dan info 15 px (106:6863, aset sama dengan panel filter). */
const LINK_ICON = { src: linkIcon, box: 18, width: 16.5, height: 9, left: 0.75, top: 4.5 };
const INFO_ICON = { src: infoIcon, box: 15, width: 12.5, height: 12.5, left: 1.25, top: 1.25 };
/** Info 14 px di panel Kontribusi (106:6789): aset info yang sama, diperkecil 14/15. */
const INFO_ICON_SMALL = { src: infoIcon, box: 14, width: 11.6667, height: 11.6667, left: 1.1667, top: 1.1667 };

/** Baris "Kontribusi per Program Studi" yang tampil sebelum "Tampilkan semua" (sama dengan batas Naskah Lintas Prodi). */
const CONTRIBUTION_LIMIT = 5;

/**
 * "Kontribusi per Program Studi" (Figma KSDAS 106:6786, US-2.12): kartu sama dengan grafik UI-C02 (border-soft, radius 12,
 * padding 18/20, jarak 16), judul Bold 15, info 14 px + Regular 12 (#8a8f99 → fg-subtle), batang gaya "per Jenis"
 * (BarList di AnalyticSummaryCharts). Data dari lib/modul-c/analytics.js `programContribution`.
 * ASUMSI: prodi yang tampil = semua prodi yang ikut di naskah hasil filter (contoh desain), menunggu konfirmasi SA;
 * keadaan kosong tidak didesain (teks singkat).
 * ASUMSI: perapian tata letak (untuk Cahaya): hanya CONTRIBUTION_LIMIT baris teratas yang tampil, sisanya lewat
 * "Tampilkan semua (N)" (pola sama dengan Naskah Lintas Prodi), agar tinggi kartu sebanding dengan "Mitra Kerja Sama
 * Teratas". Tanpa persen: naskah lintas prodi dihitung penuh di tiap prodi, sehingga jumlahnya bisa melebihi total naskah.
 *
 * Props:
 * - items: { id, label, value }[] = []   urut terbesar
 *
 * Contoh: <ProgramContributionPanel items={programContribution(documents, filter, programs)} />
 */
export function ProgramContributionPanel({ items = [] }) {
    const titleId = useId();

    return (
        <section aria-labelledby={titleId} className="flex min-w-0 flex-col gap-4 rounded-tile border border-border-soft bg-surface px-5 py-[18px] font-inter">
            <h2 id={titleId} className="text-[15px] leading-normal font-bold text-fg">
                Kontribusi per Program Studi
            </h2>
            <p className="flex items-center gap-1.5 text-[12px] leading-normal text-fg-subtle">
                <AssetIcon icon={INFO_ICON_SMALL} />
                Naskah lintas prodi dihitung penuh di tiap prodi terkait.
            </p>
            {items.length === 0 ? (
                <p className="text-[12.5px] leading-normal text-fg-subtle">Belum ada naskah pada hasil ini.</p>
            ) : (
                <BarList label="Kontribusi naskah per program studi" items={items} limit={CONTRIBUTION_LIMIT} />
            )}
        </section>
    );
}

/**
 * Satu baris naskah (Figma 106:6869): badge jenis 44×30 navy, "judul · mitra", chip "Dihitung di: …",
 * pil "+1 / prodi" (#e4f4ea/#16783c → badge-active-bg/badge-valid-fg).
 */
function CrossProgramRow({ item }) {
    return (
        <li className="flex items-center gap-3.5 border-t border-border-soft py-[13px] first:border-t-0">
            <span className="flex h-[30px] w-11 shrink-0 items-center justify-center rounded-[7px] bg-primary text-[11px] leading-normal font-bold text-on-primary">
                {item.type}
            </span>
            <div className="flex min-w-0 flex-1 flex-col gap-1.5">
                <p className="flex min-w-0 items-baseline gap-2 leading-normal">
                    <span className="min-w-0 truncate text-[13px] font-semibold text-fg">{item.title}</span>
                    {item.partner ? <span className="max-w-[45%] shrink-0 truncate text-[12px] text-fg-subtle">· {item.partner}</span> : null}
                </p>
                <div className="flex flex-wrap items-center gap-1.5">
                    <span className="text-[11.5px] leading-normal font-medium text-fg-subtle">Dihitung di:</span>
                    <ul aria-label="Dihitung di prodi" className="flex flex-wrap gap-1.5">
                        {item.programNames.map((name, index) => (
                            <li key={`${index}:${name}`} className="rounded-[6px] bg-surface-selected px-[9px] py-[3px] text-[11px] leading-normal font-semibold text-fg">
                                {name}
                            </li>
                        ))}
                    </ul>
                </div>
            </div>
            <span
                title="Naskah dihitung +1 di setiap prodi terkait"
                className={`shrink-0 rounded-control-sm py-[5px] pr-[11px] pl-2.5 text-[11.5px] leading-normal font-semibold ${GREEN_BADGE}`}
            >
                +1 / prodi
            </span>
        </li>
    );
}

/**
 * UI-C03 MultiProdiContributionTab (US-2.12). Nama file mengikuti dokumen pemetaan komponen Modul C.
 * Default export: panel "Naskah Lintas Prodi" (Figma KSDAS 106:6850): naskah hasil filter yang terhubung ke ≥ 2 prodi,
 * masing-masing dihitung ×1 di setiap prodi terkait. Named export `ProgramContributionPanel`: "Kontribusi per Program
 * Studi" (106:6786). Murni tampilan; data dari lib/modul-c/analytics.js `crossProgramDocuments` / `programContribution`.
 * Batas baris tidak didesain: tampil `limit` baris + tombol "Tampilkan semua (N)" (keputusan FE, perlu dicek UI/UX).
 *
 * Props:
 * - items: { id, type, title, partner: string|null, programNames: string[] }[] = []
 * - total: number = 0     jumlah naskah hasil filter (teks "x dari total naskah lintas prodi")
 * - limit: number = 5     baris yang tampil sebelum "Tampilkan semua"
 *
 * Contoh: const { items, total } = crossProgramDocuments(documents, filter, programs);
 *         <MultiProdiContributionTab items={items} total={total} />
 */
export default function MultiProdiContributionTab({ items = [], total = 0, limit = 5 }) {
    const titleId = useId();
    const listId = useId();
    const [expanded, setExpanded] = useState(false);
    const visible = expanded ? items : items.slice(0, limit);

    return (
        <section aria-labelledby={titleId} className="flex flex-col gap-3.5 rounded-tile border border-border-soft bg-surface px-5 pt-[18px] pb-2.5 font-inter">
            <div className="flex items-center gap-3">
                <h2 id={titleId} className="flex items-center gap-[9px] text-[15px] leading-normal font-bold text-fg">
                    <AssetIcon icon={LINK_ICON} />
                    Naskah Lintas Prodi
                </h2>
                <span className="ml-auto shrink-0 rounded-[20px] bg-surface-selected px-3 py-[5px] text-[12px] leading-normal font-semibold text-fg">
                    {items.length} dari {total} naskah lintas prodi
                </span>
            </div>
            <p className="flex items-center gap-[7px] text-[12px] leading-normal text-fg-subtle">
                <AssetIcon icon={INFO_ICON} />
                Satu naskah lintas prodi dihitung penuh (×1) di setiap prodi terkait — bukan dibagi.
            </p>
            {items.length === 0 ? (
                <p className="pb-2 text-[12.5px] leading-normal text-fg-subtle">Tidak ada naskah lintas prodi pada hasil ini.</p>
            ) : (
                <ul id={listId} aria-labelledby={titleId} className="flex flex-col">
                    {visible.map((item) => (
                        <CrossProgramRow key={item.id} item={item} />
                    ))}
                </ul>
            )}
            {items.length > limit ? (
                <button
                    type="button"
                    aria-expanded={expanded}
                    aria-controls={listId}
                    onClick={() => setExpanded((value) => !value)}
                    className="mb-2 self-start rounded-control-sm text-[12px] leading-normal font-semibold text-link hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link"
                >
                    {expanded ? 'Tampilkan lebih sedikit' : `Tampilkan semua (${items.length})`}
                </button>
            ) : null}
        </section>
    );
}
