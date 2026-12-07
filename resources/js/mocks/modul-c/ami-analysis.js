import { layoutByRole } from '../layout';

/**
 * Data contoh (fiktif) halaman SPMI & AMI, cadangan bila tabel AMI belum ada di database.
 * Bentuk sama dengan props AmiAnalysisLivewire::reactProps(). Tanpa `exportUrl`, halaman berjalan sebagai
 * data contoh: pilihan filter & ekspor dimatikan. Angka mengikuti contoh desain Figma KSDAS 106:7142.
 */

const formulas = [
    { code: 'IND-1', name: 'Kerja sama internasional', description: 'Jumlah kerja sama dengan mitra berskala internasional pada TS.', formula: null, unit: 'jumlah', targetOperator: '>=', targetValue: 2 },
    { code: 'IND-2', name: 'Kerja sama nasional', description: 'Jumlah kerja sama dengan mitra berskala nasional pada TS.', formula: null, unit: 'jumlah', targetOperator: '>=', targetValue: 6 },
    { code: 'IND-3', name: 'Kerja sama wilayah/lokal', description: 'Jumlah kerja sama dengan mitra berskala lokal pada TS.', formula: null, unit: 'jumlah', targetOperator: '>=', targetValue: 2 },
    { code: 'IND-4', name: 'Persentase mitra MBKM', description: 'Persentase mitra yang terlibat pembelajaran di luar kampus.', formula: null, unit: 'persen', targetOperator: '>=', targetValue: 17 },
    { code: 'IND-5', name: 'Tren kerja sama aktif', description: 'Pertumbuhan jumlah kerja sama aktif dibanding TS sebelumnya.', formula: null, unit: 'persen', targetOperator: '>', targetValue: 0 },
    { code: 'IND-6', name: 'Persentase MoU ditindaklanjuti', description: 'Persentase MoU yang memiliki turunan PKS/IA.', formula: null, unit: 'persen', targetOperator: '>=', targetValue: 45 },
];

/** Nilai contoh per kode: [value, numerator, denominator, tercapai]. */
const SAMPLE = {
    'IND-1': [3, null, null, true],
    'IND-2': [5, null, null, false],
    'IND-3': [2, null, null, true],
    'IND-4': [21.4, 6, 28, true],
    'IND-5': [12.5, 18, 16, true],
    'IND-6': [40, 4, 10, false],
};

const indicators = formulas.map(({ code, name, unit, targetOperator, targetValue }) => {
    const [value, numerator, denominator, tercapai] = SAMPLE[code];

    return { code, name, unit, targetOperator, targetValue, value, numerator, denominator, tercapai };
});

const academicYears = [
    { id: 1, name: '2023/2024' },
    { id: 2, name: '2024/2025' },
    { id: 3, name: '2025/2026' },
];

export default {
    layoutByRole,
    formulas,
    entities: [
        { id: 'INSTITUSI', label: 'Institusi' },
        { id: '00000000-0000-4000-8000-000000000001', label: 'S1 Informatika' },
        { id: '00000000-0000-4000-8000-000000000002', label: 'S1 Sistem Informasi' },
    ],
    academicYears,
    selected: { entity: 'INSTITUSI', academicYearId: 3 },
    detail: {
        hasData: true,
        source: 'KALKULASI',
        calculatedAt: '2026-12-03 06:00:00',
        achieved: 4,
        total: 6,
        status: 'BELUM_TERCAPAI',
        indicators,
        mou: { followed: 4, total: 10, notFollowed: 6, percent: 40 },
    },
    trend: academicYears.map((academicYear) => ({
        academicYear,
        values: Object.fromEntries(formulas.map(({ code }) => [code, academicYear.id === 3 ? SAMPLE[code][0] : null])),
        achieved: academicYear.id === 3 ? 4 : null,
    })),
    message: null,
};
