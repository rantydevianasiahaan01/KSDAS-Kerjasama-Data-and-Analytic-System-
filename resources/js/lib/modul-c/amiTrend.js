import { formatIndicatorValue } from './ami';

/**
 * Logika tampilan tab "Tren Antar Tahun" (S5-03 sesi 3, US-3.3, UI-C09).
 * Angka tiap tahun SELALU dari BE (AmiAnalysisLivewire `trend`, urut tahun lama → baru):
 *   [{ academicYear: { id, name }, values: { 'IND-1': angka | null, … }, achieved: int | null }]
 * File ini hanya memilih tahun (rentang), membandingkan dua tahun (selisih & naik/turun), dan menyusun teks.
 * Nilai null = belum ada data → tampil "–", bukan 0 (AC US-3.3).
 */

/** Tinggi batang penuh (6 dari 6 indikator tercapai). Desain 106:1259: 3/6 → 90 px, 4/6 → 120 px. */
export const BAR_MAX_HEIGHT = 180;

const MINUS = '−';
const oneDecimal = new Intl.NumberFormat('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
const integer = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });

/** "+50,0" / "−16,7" / "0,0" (tanda minus tipografi seperti desain). */
const signed = (value, format = oneDecimal) => `${value > 0 ? '+' : value < 0 ? MINUS : ''}${format.format(Math.abs(value))}`;

/** Selisih dibulatkan agar sisa pecahan komputer (12,5 − 6,7 = 5,8000001) tidak dianggap naik/turun. */
const roundDiff = (value) => Math.round(value * 1e6) / 1e6;

const hasValue = (value) => value !== null && value !== undefined;

/** Tahun punya data rekapitulasi AMI bila BE mengirim jumlah indikator tercapai (bukan null). */
export const hasYearData = (entry) => hasValue(entry?.achieved);

/** Label tahun di grafik & kepala tabel: "2025/2026 (TS)" untuk tahun sekarang. */
export const yearLabel = (year, currentAcademicYearId) => `${year?.name ?? ''}${year?.id === currentAcademicYearId ? ' (TS)' : ''}`;

/**
 * Rentang awal: TS-2 s.d. TS (TS = tahun dari BE). Bila TS tidak ditemukan → tahun terakhir.
 * Bila TS adalah tahun pertama, rentang diperluas ke tahun sesudahnya agar tetap ≥ 2 tahun (bila ada).
 * ASUMSI: desain menampilkan "AMI 2024 – AMI 2026 (TS)" (tiga tahun sampai TS).
 */
export function defaultRange(academicYears = [], currentAcademicYearId = null) {
    if (academicYears.length === 0) return { startId: null, endId: null };
    let end = academicYears.findIndex((year) => year.id === currentAcademicYearId);
    if (end < 0) end = academicYears.length - 1;
    let start = Math.max(0, end - 2);
    if (start === end) end = Math.min(academicYears.length - 1, start + 2);

    return { startId: academicYears[start].id, endId: academicYears[end].id };
}

/**
 * Pilihan dropdown rentang (desain 106:1464 & 106:1735): tahun awal hanya tahun sebelum tahun akhir, dan tahun akhir
 * hanya tahun sesudah tahun awal, sehingga rentang selalu ≥ 2 tahun. Bila tidak ada pilihan lain, tahun itu sendiri.
 */
export function rangeOptions(academicYears = [], { startId = null, endId = null } = {}) {
    const startIndex = academicYears.findIndex((year) => year.id === startId);
    const endIndex = academicYears.findIndex((year) => year.id === endId);
    const starts = academicYears.filter((_, index) => index < endIndex);
    const ends = academicYears.filter((_, index) => index > startIndex);

    return {
        starts: starts.length > 0 ? starts : academicYears.filter((year) => year.id === startId),
        ends: ends.length > 0 ? ends : academicYears.filter((year) => year.id === endId),
    };
}

/** Baris tren BE di dalam rentang (urutan BE). Tahun yang tidak dikirim BE tidak ditambahkan. */
export function yearsInRange(trend = [], academicYears = [], { startId = null, endId = null } = {}) {
    const order = (id) => academicYears.findIndex((year) => year.id === id);
    const from = order(startId);
    const to = order(endId);
    if (from < 0 || to < 0) return [];

    return trend.filter((entry) => {
        const index = order(entry.academicYear?.id);

        return index >= Math.min(from, to) && index <= Math.max(from, to);
    });
}

/**
 * Dua tahun yang dibandingkan: dua tahun TERAKHIR di rentang yang punya data (desain "SELISIH 2025 → 2026").
 * null bila kurang dari dua tahun berdata → keadaan kosong "Pilih minimal dua tahun" (desain 106:2293).
 */
export function comparisonYears(entries = []) {
    const withData = entries.filter(hasYearData);
    if (withData.length < 2) return null;

    return { before: withData[withData.length - 2], after: withData[withData.length - 1] };
}

/**
 * Usulan tombol "Pakai rentang AMI x – AMI y": dua tahun terbaru yang berdata di seluruh tren.
 * null bila seluruh data < 2 tahun (ASUMSI: tombol tidak ditampilkan).
 */
export function suggestedRange(trend = []) {
    const pair = comparisonYears(trend);

    return pair ? { startId: pair.before.academicYear.id, endId: pair.after.academicYear.id, label: `AMI ${pair.before.academicYear.name} – AMI ${pair.after.academicYear.name}` } : null;
}

/**
 * Selisih satu indikator antara dua tahun (kolom "SELISIH" + badge TREN):
 * - persen (IND-4..6): selisih dalam poin → "+6,0 poin" (catatan desain: "Selisih untuk persentase ditulis dalam poin");
 * - jumlah (IND-1..3): perubahan relatif → "+50,0%" (desain 2 → 3);
 * - jumlah dengan tahun pembanding 0: persen tidak bisa dihitung → selisih mutlak "+3 naskah" (ASUMSI, tidak ada di desain);
 * - salah satu tahun tanpa data → "–" (arah 'none').
 * Arah: 'up' | 'down' | 'flat' (sama, ASUMSI "Tetap") | 'none'.
 */
export function indicatorDelta(indicator, before, after) {
    if (!hasValue(before) || !hasValue(after)) return { direction: 'none', text: '–' };
    const diff = roundDiff(after - before);
    const direction = diff > 0 ? 'up' : diff < 0 ? 'down' : 'flat';

    if (indicator.unit === 'persen') return { direction, text: `${signed(diff)} poin` };
    if (before === 0) return { direction, text: `${signed(diff, integer)} naskah` };

    return { direction, text: `${signed(roundDiff((diff / before) * 100))}%` };
}

/** Nilai satu indikator pada satu baris tren BE (null bila belum ada data). */
export const trendValue = (entry, code) => (entry?.values && hasValue(entry.values[code]) ? entry.values[code] : null);

/** Nilai sel tabel: format kartu Capaian ("3", "21%", "+12,5%"); tanpa data → "–". */
export const formatTrendCell = (indicator, value) => (hasValue(value) ? formatIndicatorValue({ ...indicator, value }) : '–');

/** "Kerja sama nasional (6 → 5 naskah)" / "Persentase mitra MBKM (15% → 21%)" (desain 106:1300). */
export function changeDetail(indicator, before, after) {
    const unit = indicator.unit === 'persen' ? '' : ' naskah';

    return `${indicator.name} (${formatTrendCell(indicator, before)} → ${formatTrendCell(indicator, after)}${unit})`;
}

/**
 * Ringkasan kartu "Perubahan a → b" (desain 106:1283), dari dua baris tren BE:
 * up/down/flat/none = daftar indikator per arah; achieved = jumlah indikator tercapai kedua tahun (dari BE).
 */
export function summarizeChange(formulas = [], pair = null) {
    if (!pair) return null;
    const groups = { up: [], down: [], flat: [], none: [] };
    formulas.forEach((indicator) => {
        const before = trendValue(pair.before, indicator.code);
        const after = trendValue(pair.after, indicator.code);
        groups[indicatorDelta(indicator, before, after).direction].push({ indicator, before, after });
    });

    return { ...groups, before: pair.before, after: pair.after, achievedDiff: pair.after.achieved - pair.before.achieved };
}

/** "Indikator tercapai +1" / "−1" / "tetap" (−n & tetap: ASUMSI, tidak ada di desain). */
export function achievedChangeLabel(diff) {
    if (diff === 0) return 'Indikator tercapai tetap';

    return `Indikator tercapai ${signed(diff, integer)}`;
}

/**
 * Catatan kaki tabel (desain 106:1459). Nama tahun tanpa data di rentang disebut; bila tidak ada, kalimat umum (ASUMSI).
 */
export function missingYearsNote(entries = []) {
    const missing = entries.filter((entry) => !hasYearData(entry)).map((entry) => entry.academicYear.name);
    const tail = 'Selisih untuk persentase ditulis dalam poin.';
    if (missing.length === 0) return `“–” berarti belum ada data rekapitulasi pada tahun tersebut (bukan 0%). ${tail}`;
    const names = missing.length === 1 ? missing[0] : `${missing.slice(0, -1).join(', ')} dan ${missing[missing.length - 1]}`;

    return `Kolom ${names} menampilkan “–” karena belum ada data rekapitulasi pada tahun tersebut — bukan 0%. ${tail}`;
}

/** Tinggi batang (px) = tercapai ÷ total × 180; tanpa data → 0 (diganti kotak putus-putus). */
export function barHeight(achieved, total) {
    if (!hasValue(achieved) || !total) return 0;

    return Math.max(0, Math.min(BAR_MAX_HEIGHT, (achieved / total) * BAR_MAX_HEIGHT));
}
