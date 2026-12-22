import MaskIcon from './MaskIcon';
import Button from '../ui/Button';
import { formatTargetShort, indicatorTraceLabel } from '../../lib/modul-c/ami';
import { GREEN_BADGE } from '../../lib/modul-c/tones';
import {
    achievedChangeLabel,
    barHeight,
    changeDetail,
    comparisonYears,
    formatTrendCell,
    hasYearData,
    indicatorDelta,
    missingYearsNote,
    suggestedRange,
    summarizeChange,
    trendValue,
    yearLabel,
    yearsInRange,
} from '../../lib/modul-c/amiTrend';
import AssetIcon from './AssetIcon';
import arrowDownSmallIcon from './icons/arrow-down-small.svg';
import arrowDownIcon from './icons/arrow-down.svg';
import arrowUpSmallIcon from './icons/arrow-up-small.svg';
import arrowUpIcon from './icons/arrow-up.svg';
import calendarIcon from './icons/calendar.svg';
import chartIcon from './icons/chart.svg';
import dotIcon from './icons/dot.svg';
import infoNoteIcon from './icons/info-note.svg';
import tableIcon from './icons/table.svg';
import trendIcon from './icons/trend.svg';

/** Ikon Figma KSDAS 106:1211. Ikon satu warna dipasang sebagai mask (MaskIcon) agar warnanya ikut token (mode gelap). */
const ICONS = {
    calendar: { src: calendarIcon, box: 15, width: 12.5, height: 13.75, left: 1.25, top: 0.625 },
    info: { src: infoNoteIcon, box: 14, width: 14, height: 14 },
};

/**
 * Warna (desain → token): hijau #e4f4ea/#16783c → badge-active-bg/badge-valid-fg; merah #fde8e8/#e04646 →
 * danger-soft/danger-text; navy #e7ecf5/#122b54 → surface-selected/fg; abu (ASUMSI, tidak ada di desain) →
 * progress-track/fg-subtle.
 */
const TONES = {
    up: { badge: GREEN_BADGE, text: 'text-badge-valid-fg', icon: arrowUpSmallIcon, deltaIcon: arrowUpIcon },
    down: { badge: 'bg-danger-soft text-danger-text', text: 'text-danger-text', icon: arrowDownSmallIcon, deltaIcon: arrowDownIcon },
    navy: { badge: 'bg-surface-selected text-fg', icon: arrowUpSmallIcon },
    muted: { badge: 'bg-progress-track text-fg-subtle', text: 'text-fg-subtle', icon: null },
};

const TREND_BADGE = { up: ['up', 'Naik'], down: ['down', 'Turun'], flat: ['muted', 'Tetap'] };

/** Kartu Figma (106:1253): putih → surface, garis #e6e5e2 → border-soft, sudut 12, padding 18/20, jarak 14. */
function Card({ icon, title, className = '', children }) {
    return (
        <section aria-label={title} className={`flex min-w-0 flex-col gap-[14px] rounded-tile border border-border-soft bg-surface px-5 py-[18px] ${className}`}>
            <h2 className="flex items-center gap-2 text-[15px] leading-[normal] font-bold text-fg">
                <MaskIcon src={icon} width={17} height={17} className="block text-fg" />
                {title}
            </h2>
            {children}
        </section>
    );
}

/** Badge 22 px (Figma 106:1290): sudut 20, padding 4/10, ikon 12 + jarak 5, Inter SemiBold 11,5. */
function ToneBadge({ tone, children }) {
    const style = TONES[tone];

    return (
        <span className={`inline-flex shrink-0 items-center gap-[5px] rounded-[20px] px-2.5 py-1 text-[11.5px] leading-[normal] font-semibold whitespace-nowrap ${style.badge}`}>
            {style.icon ? <MaskIcon src={style.icon} width={12} height={12} className="block" /> : null}
            {children}
        </span>
    );
}

/**
 * Grafik kolom "Indikator tercapai per tahun" (Figma 106:1259): batang 70 px, jarak 56, tinggi = tercapai ÷ total × 180.
 * TS navy #122b54 → bar; tahun lain #6b85b2 → map-border. Tahun tanpa data: "–" abu, kotak putus-putus 70 × 40
 * (#ccccc9 → border), "Belum ada data". ASUMSI: bila tahun banyak, grafik bisa digeser ke samping.
 */
function AchievedChart({ entries, total, currentAcademicYearId }) {
    return (
        <Card icon={chartIcon} title="Indikator tercapai per tahun">
            <ol aria-label="Indikator tercapai per tahun" className="flex items-end gap-[56px] overflow-x-auto px-[30px] py-2.5">
                {entries.map((entry) => {
                    const label = yearLabel(entry.academicYear, currentAcademicYearId);
                    const current = entry.academicYear.id === currentAcademicYearId;

                    return (
                        <li key={entry.academicYear.id} className="flex shrink-0 flex-col items-center gap-2 leading-[normal]">
                            {hasYearData(entry) ? (
                                <>
                                    <span className="text-[16px] font-bold text-fg">
                                        {entry.achieved} / {total}
                                        <span className="sr-only"> indikator tercapai</span>
                                    </span>
                                    <span aria-hidden="true" className={`w-[70px] rounded-t-[6px] ${current ? 'bg-bar' : 'bg-map-border'}`} style={{ height: barHeight(entry.achieved, total) }} />
                                </>
                            ) : (
                                <>
                                    <span aria-hidden="true" className="text-[20px] font-bold text-connector">
                                        –
                                    </span>
                                    <span aria-hidden="true" className="h-10 w-[70px] rounded-[6px] border-[1.5px] border-dashed border-border" />
                                    {/* BUG-C-007: text-connector (#8e9bb4) tidak lolos kontras untuk teks 11 px; fg-subtle (#475569) lolos.
                                        Token global --ksdas-connector tidak diubah karena dipakai modul lain. */}
                                    <span className="text-[11px] font-medium text-fg-subtle">Belum ada data</span>
                                </>
                            )}
                            <span className="text-[12.5px] font-semibold whitespace-nowrap text-fg-label">{label}</span>
                        </li>
                    );
                })}
            </ol>
            <ul aria-label="Keterangan grafik" className="flex flex-wrap items-center gap-x-[18px] gap-y-1.5 text-[12px] leading-[normal] font-medium text-fg-subtle">
                <li className="flex items-center gap-1.5">
                    <MaskIcon src={dotIcon} width={9} height={9} className="block text-map-border" />
                    Tahun lalu
                </li>
                <li className="flex items-center gap-1.5">
                    <MaskIcon src={dotIcon} width={9} height={9} className="block text-bar" />
                    Tahun Sekarang (TS)
                </li>
                <li className="flex items-center gap-1.5">
                    <span aria-hidden="true" className="h-[9px] w-3 rounded-[2px] border border-dashed border-border" />
                    “–” = belum ada data (bukan 0%)
                </li>
            </ul>
        </Card>
    );
}

/** Satu kelompok di kartu Perubahan (Figma 106:1289): latar #faf9f7 → bg (tipis), sudut 10, padding 12/14, jarak 6. */
function ChangeGroup({ tone, badge, children }) {
    return (
        <div className="flex flex-col items-start gap-1.5 rounded-control bg-bg/60 px-3.5 py-3">
            <ToneBadge tone={tone}>{badge}</ToneBadge>
            <p className="text-[12.5px] leading-[normal] text-fg-label">{children}</p>
        </div>
    );
}

/**
 * Kartu "Perubahan a → b" (Figma 106:1283). Kelompok berjumlah 0 tidak ditampilkan.
 * ASUMSI (tidak ada di desain): kelompok "tetap", "belum bisa dibandingkan", dan tercapai turun/tetap.
 */
function ChangeCard({ change, total }) {
    const { before, after, up, down, flat, none, achievedDiff } = change;
    const names = (items) => items.map((item) => item.indicator.name).join(', ');
    const achievedTone = achievedDiff > 0 ? 'navy' : achievedDiff < 0 ? 'down' : 'muted';

    return (
        <Card icon={trendIcon} title={`Perubahan ${before.academicYear.name} → ${after.academicYear.name}`}>
            {up.length > 0 ? (
                <ChangeGroup tone="up" badge={`${up.length} indikator naik`}>
                    {names(up)}
                </ChangeGroup>
            ) : null}
            {down.length > 0 ? (
                <ChangeGroup tone="down" badge={`${down.length} indikator turun`}>
                    {down.map((item) => changeDetail(item.indicator, item.before, item.after)).join(', ')}
                </ChangeGroup>
            ) : null}
            {flat.length > 0 ? (
                <ChangeGroup tone="muted" badge={`${flat.length} indikator tetap`}>
                    {names(flat)}
                </ChangeGroup>
            ) : null}
            {none.length > 0 ? (
                <ChangeGroup tone="muted" badge={`${none.length} indikator belum bisa dibandingkan`}>
                    {names(none)} (belum ada data di salah satu tahun)
                </ChangeGroup>
            ) : null}
            <ChangeGroup tone={achievedTone} badge={achievedChangeLabel(achievedDiff)}>
                {before.achieved} dari {total} ({before.academicYear.name}) → {after.achieved} dari {total} ({after.academicYear.name})
            </ChangeGroup>
        </Card>
    );
}

/** Kolom SELISIH (Figma 106:1341): panah 13 + SemiBold 12,5 hijau/merah; sama → abu tanpa panah; tanpa data → "–". */
function DeltaCell({ delta }) {
    if (delta.direction === 'none') return <span className="text-[13px] font-semibold text-connector">–</span>;
    const tone = TONES[delta.direction] ?? TONES.muted;

    return (
        <span className={`flex items-center gap-[5px] text-[12.5px] font-semibold whitespace-nowrap ${tone.text}`}>
            {tone.deltaIcon ? <MaskIcon src={tone.deltaIcon} width={13} height={13} className="block" /> : null}
            {delta.text}
        </span>
    );
}

/** Kolom TREN: badge Naik / Turun (Figma 106:1346, 106:1367); Tetap (ASUMSI) abu; tanpa data "–". */
function TrendBadge({ direction }) {
    const badge = TREND_BADGE[direction];
    if (!badge) return <span className="text-[13px] font-semibold text-connector">–</span>;

    return <ToneBadge tone={badge[0]}>{badge[1]}</ToneBadge>;
}

/**
 * Tabel komparasi (Figma 106:1313): kepala #f7f6f2 → bg, SemiBold 11,5 (#5f6672 → fg-subtle); isi Regular 12,5
 * (#222c42 → fg-label); jarak antarkolom 14, padding baris 11/13 & 16. "–" SemiBold 13 abu (#9ea3ad → connector).
 * Lebar kolom tahun 110 px (desain 70/80 untuk "2025"/"2026 (TS)"; nama TA di database "2025/2026 (TS)" lebih panjang).
 * Kolom INDIKATOR mengambil sisa lebar; di layar sempit tabel bisa digeser.
 */
function ComparisonTable({ formulas, entries, pair, currentAcademicYearId, perProdi }) {
    const head = 'px-[7px] py-[11px] text-left align-middle text-[11.5px] leading-[normal] font-semibold text-fg-subtle uppercase first:pl-4 last:pr-4';
    const cell = 'px-[7px] py-[13px] align-middle text-[12.5px] leading-[normal] text-fg-label first:pl-4 last:pr-4';
    const deltaTitle = `Selisih ${pair.before.academicYear.name} → ${pair.after.academicYear.name}`;

    return (
        <Card icon={tableIcon} title="Tabel komparasi capaian">
            <div className="overflow-x-auto rounded-control border border-border-soft">
                <table className="w-full table-fixed border-collapse" style={{ minWidth: 560 + entries.length * 110 }}>
                    <caption className="sr-only">Tabel komparasi capaian indikator AMI per tahun</caption>
                    <colgroup>
                        <col />
                        <col style={{ width: 124 }} />
                        {entries.map((entry) => (
                            <col key={entry.academicYear.id} style={{ width: 110 }} />
                        ))}
                        <col style={{ width: 174 }} />
                        <col style={{ width: 124 }} />
                    </colgroup>
                    <thead>
                        <tr className="border-b border-border-soft bg-bg">
                            <th scope="col" className={head}>
                                Indikator
                            </th>
                            <th scope="col" className={head}>
                                Target
                            </th>
                            {entries.map((entry) => (
                                <th key={entry.academicYear.id} scope="col" className={`${head} whitespace-nowrap`}>
                                    {yearLabel(entry.academicYear, currentAcademicYearId)}
                                </th>
                            ))}
                            <th scope="col" className={head}>
                                {deltaTitle}
                            </th>
                            <th scope="col" className={head}>
                                Tren
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {formulas.map((indicator) => {
                            const delta = indicatorDelta(indicator, trendValue(pair.before, indicator.code), trendValue(pair.after, indicator.code));

                            return (
                                <tr key={indicator.code} className="border-b border-border-soft bg-surface last:border-b-0">
                                    <th scope="row" className={`${cell} text-left font-normal`}>
                                        {indicatorTraceLabel(indicator)}
                                    </th>
                                    <td className={cell}>{formatTargetShort(indicator, { perProdi })}</td>
                                    {entries.map((entry) => {
                                        const value = trendValue(entry, indicator.code);

                                        return (
                                            <td key={entry.academicYear.id} className={cell}>
                                                {value === null ? <span className="text-[13px] font-semibold text-connector">–</span> : formatTrendCell(indicator, value)}
                                            </td>
                                        );
                                    })}
                                    <td className={cell}>
                                        <DeltaCell delta={delta} />
                                    </td>
                                    <td className={cell}>
                                        <TrendBadge direction={delta.direction} />
                                    </td>
                                </tr>
                            );
                        })}
                    </tbody>
                </table>
            </div>
            <p className="flex items-start gap-1.5 text-[12px] leading-[normal] text-fg-subtle">
                <AssetIcon icon={ICONS.info} />
                <span>{missingYearsNote(entries)}</span>
            </p>
        </Card>
    );
}

/**
 * Keadaan kosong (Figma 106:2342, gaya dari metadata): lingkaran 56 + ikon chart 26, judul SemiBold 16, keterangan
 * Regular 13, tombol "Pakai rentang …" 36 px berikon kalender. Tanpa usulan (data < 2 tahun): tombol tidak tampil (ASUMSI).
 */
function TrendEmptyState({ suggestion, onUseRange }) {
    return (
        <section aria-label="Tren antar tahun" className="flex flex-col items-center gap-3 rounded-tile border border-border-soft bg-surface px-6 py-12 text-center leading-[normal]">
            <span aria-hidden="true" className="flex size-14 items-center justify-center rounded-full bg-surface-selected">
                <MaskIcon src={chartIcon} width={26} height={26} className="block text-fg" />
            </span>
            <h2 className="text-[16px] font-semibold text-fg">Pilih minimal dua tahun untuk melihat perbandingan</h2>
            <p className="text-[13px] text-fg-subtle">
                {suggestion ? 'Grafik dan tabel komparasi baru muncul jika rentang mencakup ≥ 2 tahun rekapitulasi AMI.' : 'Belum ada minimal dua tahun rekapitulasi AMI untuk pilihan ini.'}
            </p>
            {suggestion ? (
                <Button variant="ghost" className="h-9 px-[18px] font-inter text-[13px]" onClick={() => onUseRange({ startId: suggestion.startId, endId: suggestion.endId })}>
                    <AssetIcon icon={ICONS.calendar} />
                    Pakai rentang {suggestion.label}
                </Button>
            ) : null}
        </section>
    );
}

/**
 * UI-C09 MultiYearTrendComparison (US-3.3, S5-03 sesi 3): tab "Tren Antar Tahun" halaman SPMI & AMI (Figma KSDAS
 * 106:1211, keadaan kosong 106:2293). Murni tampilan: angka dari BE (AmiAnalysisLivewire `trend`); rentang dipilih
 * halaman. Tahun tanpa data tampil "–", bukan 0% (AC US-3.3). Selisih & naik/turun membandingkan dua tahun terakhir
 * yang berdata di rentang (lib/modul-c/amiTrend.js).
 *
 * Props:
 * - formulas: [{ code, name, unit, targetOperator, targetValue }] = []   indikator dari BE
 * - trend: [{ academicYear: { id, name }, values: { [code]: number|null }, achieved: number|null }] = []
 * - academicYears: [{ id, name }] = []       urut lama → baru (BE)
 * - currentAcademicYearId: number|null = null   TS (diberi "(TS)" & batang navy)
 * - range: { startId, endId }                rentang terpilih
 * - perProdi: boolean = true                 target "/ prodi" (entitas prodi)
 * - onUseRange: ({ startId, endId }) => void tombol "Pakai rentang …" di keadaan kosong
 *
 * Contoh: <MultiYearTrendComparison formulas={formulas} trend={trend} academicYears={academicYears}
 *           currentAcademicYearId={3} range={range} onUseRange={setRange} />
 */
export default function MultiYearTrendComparison({ formulas = [], trend = [], academicYears = [], currentAcademicYearId = null, range = { startId: null, endId: null }, perProdi = true, onUseRange = () => {} }) {
    const entries = yearsInRange(trend, academicYears, range);
    const pair = comparisonYears(entries);
    if (!pair) return <TrendEmptyState suggestion={suggestedRange(trend)} onUseRange={onUseRange} />;

    return (
        <div className="flex flex-col gap-5">
            <div className="grid gap-4 lg:grid-cols-2">
                <AchievedChart entries={entries} total={formulas.length} currentAcademicYearId={currentAcademicYearId} />
                <ChangeCard change={summarizeChange(formulas, pair)} total={formulas.length} />
            </div>
            <ComparisonTable formulas={formulas} entries={entries} pair={pair} currentAcademicYearId={currentAcademicYearId} perProdi={perProdi} />
        </div>
    );
}
