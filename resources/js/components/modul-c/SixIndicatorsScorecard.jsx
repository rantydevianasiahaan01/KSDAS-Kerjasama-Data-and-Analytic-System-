import { describeSource, formatCalculatedAt, formatIndicatorValue, formatTarget, indicatorNote, progressPercent, summarizeDetail } from '../../lib/modul-c/ami';
import { GREEN_BADGE } from '../../lib/modul-c/tones';
import AssetIcon from './AssetIcon';
import badgeCheckIcon from './icons/badge-check.svg';
import badgeXIcon from './icons/badge-x.svg';
import chevronRightLinkIcon from './icons/chevron-right-link.svg';
import refreshIcon from './icons/refresh.svg';

/** Ikon Figma KSDAS apa adanya (ukuran root SVG = bingkai). */
const ICONS = {
    check: { src: badgeCheckIcon, box: 12, width: 12, height: 12 },
    x: { src: badgeXIcon, box: 12, width: 12, height: 12 },
    chevronRight: { src: chevronRightLinkIcon, box: 14, width: 14, height: 14 },
    refresh: { src: refreshIcon, box: 12, width: 12, height: 12 },
};

/**
 * Badge status (Figma 106:7232 / 106:7262): tinggi 22, sudut 20, ikon 12 + jarak 5, Inter SemiBold 11,5.
 * Tercapai #e4f4ea/#16783c → badge-active-bg/badge-valid-fg; Belum tercapai #fde8e8/#e04646 → danger-soft/danger-text.
 * ASUMSI: "Belum ada data" (tidak ada di desain) memakai pil abu-abu tanpa ikon.
 * Diekspor untuk kepala drawer dokumen bukti (AmiEvidenceDrawer). Props: indicator { value, tercapai }.
 */
export function StatusBadge({ indicator }) {
    if (indicator.value === null || indicator.value === undefined) {
        return <span className="flex h-[22px] shrink-0 items-center rounded-[20px] bg-progress-track px-2.5 text-[11.5px] leading-[normal] font-semibold text-fg-subtle">Belum ada data</span>;
    }
    const achieved = indicator.tercapai;

    return (
        <span
            className={`flex h-[22px] shrink-0 items-center gap-[5px] rounded-[20px] px-2.5 text-[11.5px] leading-[normal] font-semibold ${achieved ? GREEN_BADGE : 'bg-danger-soft text-danger-text'}`}
        >
            <AssetIcon icon={achieved ? ICONS.check : ICONS.x} />
            {achieved ? 'Tercapai' : 'Belum tercapai'}
        </span>
    );
}

/** Nomor urut dari kode BE ("IND-6" → 6); kode lain ditampilkan apa adanya. */
const indicatorNumber = (code, index) => /^IND-(\d+)$/.exec(code)?.[1] ?? String(index + 1);

/**
 * Satu kartu indikator (Figma 106:7227): kartu 349 × 197, border #e6e5e2 → border-soft, sudut 12, padding 20,
 * jarak antar baris 8. Nilai Bold 26 + target Medium 12,5; batang 8 px (#ecebe8 → progress-track), isi hijau
 * #16a34a → success-strong bila tercapai, kuning #e1a83c → highlight bila belum; keterangan Regular 12;
 * tautan "Lihat dokumen bukti" SemiBold 12,5 (#0074c6 → link) + chevron 14.
 */
function IndicatorCard({ indicator, index, perProdi, noteContext, onShowEvidence }) {
    const percent = progressPercent(indicator);
    const note = indicatorNote(indicator, noteContext);
    const number = indicatorNumber(indicator.code, index);

    return (
        <li className="flex flex-col gap-2 rounded-tile border border-border-soft bg-surface px-5 pt-[17px] pb-[30px]">
            <div className="flex h-[22px] items-center justify-between gap-3">
                <p className="text-[11px] leading-[normal] font-semibold text-fg-subtle uppercase">Indikator {number}</p>
                <StatusBadge indicator={indicator} />
            </div>
            <h2 className="text-[15px] leading-[normal] font-bold text-fg">{indicator.name}</h2>
            <p className="flex flex-wrap items-end gap-x-2.5 leading-[normal]">
                <span className="text-[26px] font-bold text-fg">{formatIndicatorValue(indicator)}</span>
                <span className="text-[12.5px] font-medium text-fg-subtle">{formatTarget(indicator, { perProdi })}</span>
            </p>
            <div
                role="progressbar"
                aria-label={`Capaian ${indicator.name} terhadap target`}
                aria-valuemin={0}
                aria-valuemax={100}
                aria-valuenow={Math.round(percent)}
                className="h-2 overflow-hidden rounded-[4px] bg-progress-track"
            >
                <div className={`h-full rounded-[4px] ${indicator.tercapai ? 'bg-success-strong' : 'bg-highlight'}`} style={{ width: `${percent}%` }} />
            </div>
            {note ? <p className="text-[12px] leading-[normal] text-fg-subtle">{note}</p> : null}
            {onShowEvidence ? (
                <button
                    type="button"
                    onClick={() => onShowEvidence(indicator.code)}
                    className="flex items-center gap-1 self-start rounded-control-sm text-[12.5px] leading-[normal] font-semibold text-link hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link"
                >
                    Lihat dokumen bukti
                    <AssetIcon icon={ICONS.chevronRight} />
                    <span className="sr-only">indikator {number}</span>
                </button>
            ) : null}
        </li>
    );
}

/**
 * Kartu "Ringkasan AMI" (Figma 106:7178): jumlah indikator tercapai, batang kelengkapan (#122b54 → bar),
 * kalimat indikator yang belum memenuhi (#e04646 → danger-text), badge sumber + waktu perhitungan.
 * ASUMSI (tidak ada di desain): semua tercapai = kalimat hijau; hasil impor Excel = badge "Hasil impor Excel" tanpa ikon.
 *
 * Props:
 * - detail: `detail` dari AmiAnalysisLivewire { hasData, source, calculatedAt, achieved, total, indicators[] } | null
 * - academicYearName: string   nama TS yang dipilih (mis. "2025/2026")
 */
export function AmiSummaryCard({ detail = null, academicYearName = '' }) {
    const summary = summarizeDetail(detail);
    const source = describeSource(detail?.source);
    const calculatedAt = formatCalculatedAt(detail?.calculatedAt);
    const toneClass = { danger: 'text-danger-text', success: 'text-success', muted: 'text-fg-subtle' }[summary.tone];

    return (
        <section aria-label="Ringkasan capaian AMI" className="flex flex-wrap items-start gap-x-7 gap-y-4 rounded-tile border border-border-soft bg-surface px-5 py-[19px] leading-[normal]">
            <div className="flex w-[123px] shrink-0 flex-col gap-1">
                <p className="text-[12.5px] font-medium text-fg-subtle">Indikator tercapai</p>
                <p className="flex items-end gap-[9px]">
                    <span className="text-[30px] font-bold text-fg">{summary.achieved}</span>
                    <span className="text-[13px] font-medium text-fg-subtle">dari {summary.total} indikator</span>
                </p>
            </div>
            <div className="flex w-[377px] max-w-full min-w-0 flex-col gap-2">
                <p className="text-[12.5px] font-medium text-fg-subtle">Kelengkapan capaian TS {academicYearName}</p>
                <div
                    role="progressbar"
                    aria-label="Kelengkapan capaian"
                    aria-valuemin={0}
                    aria-valuemax={summary.total}
                    aria-valuenow={summary.achieved}
                    className="h-2 w-full max-w-[360px] overflow-hidden rounded-[4px] bg-progress-track"
                >
                    <div className="h-full rounded-[4px] bg-bar" style={{ width: `${summary.percent}%` }} />
                </div>
                <p className={`text-[12px] ${toneClass}`}>{summary.note}</p>
            </div>
            {detail?.hasData ? (
                <div className="flex min-w-0 flex-col items-start gap-1.5">
                    <span className="flex h-[22px] items-center gap-[5px] rounded-[20px] bg-surface-selected px-2.5 text-[11.5px] font-semibold text-fg">
                        {source.automatic ? <AssetIcon icon={ICONS.refresh} /> : null}
                        {source.badge}
                    </span>
                    <p className="text-[12px] text-fg-subtle">
                        {source.line}
                        {calculatedAt ? (
                            <>
                                <br />
                                Diperbarui {calculatedAt}
                            </>
                        ) : null}
                    </p>
                </div>
            ) : null}
        </section>
    );
}

/**
 * UI-C08 SixIndicatorsScorecard (US-3.2, US-3.1): 6 kartu indikator AMI (Figma KSDAS 106:7225), 3 kolom, jarak 16.
 * Murni tampilan: angka, target, dan status tercapai dari BE (`detail.indicators`); tidak menghitung ulang.
 * Badge carry-over (US-3.1) menyusul di tab "Naskah Carry-over" (S5-03 sesi 3).
 *
 * Props:
 * - indicators: { code, name, unit: 'jumlah'|'persen', targetOperator, targetValue, value: number|null,
 *     numerator: number|null, denominator: number|null, tercapai: boolean }[] = []
 * - perProdi: boolean = true          entitas prodi → target jumlah ditulis "/ prodi"
 * - academicYears: { id, name }[] = []   untuk keterangan tren (TS-1 → TS)
 * - academicYearId: number|null = null   TS yang dipilih
 * - onShowEvidence: (code) => void   bila diisi, tiap kartu punya tautan "Lihat dokumen bukti" (drawer, S5-03 sesi 2)
 *
 * Contoh: <SixIndicatorsScorecard indicators={detail.indicators} perProdi={entity !== INSTITUSI} academicYears={academicYears}
 *             academicYearId={selected.academicYearId} onShowEvidence={(code) => openDrawer(code)} />
 */
export default function SixIndicatorsScorecard({ indicators = [], perProdi = true, academicYears = [], academicYearId = null, onShowEvidence }) {
    const noteContext = { academicYears, academicYearId };

    return (
        <ul aria-label="Capaian 6 indikator AMI" className="grid grid-cols-[repeat(auto-fill,minmax(300px,1fr))] gap-4 font-inter">
            {indicators.map((indicator, index) => (
                <IndicatorCard key={indicator.code} indicator={indicator} index={index} perProdi={perProdi} noteContext={noteContext} onShowEvidence={onShowEvidence} />
            ))}
        </ul>
    );
}
