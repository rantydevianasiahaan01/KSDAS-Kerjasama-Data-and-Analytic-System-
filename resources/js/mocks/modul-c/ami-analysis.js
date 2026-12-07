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

/**
 * Isi drawer "Lihat dokumen bukti" saat data contoh (bentuk = AmiAnalysisLivewire::bukti tanpa `ok`/`indicator`).
 * Fiktif: IA dengan PDF laporan + tautan, MoU dengan bukti dari IA turunan, PKS tanpa bukti, dan satu entri lama di
 * naskah non-IA (`editable: false`) yang disembunyikan drawer (bukti kegiatan hanya dari naskah IA).
 */
const iaDocument = {
    id: 901,
    type: 'IA',
    number: 'IA/001/CONTOH/2025',
    title: 'Pertukaran dosen tamu dan magang riset',
    partner: 'Universitas Contoh Mancanegara',
    partnerScope: 'INTERNASIONAL',
    startDate: '2025-02-10',
    endDate: '2027-02-09',
    unlimited: false,
    validation: 'valid',
    mbkm: true,
    programNames: ['S1 Informatika', 'S1 Sistem Informasi'],
    activities: [
        {
            id: 'contoh-1',
            documentId: 901,
            date: '2025-09-15',
            type: 'KULIAH_TAMU',
            description: 'Kuliah tamu dosen mitra untuk mata kuliah Kecerdasan Buatan',
            link: 'https://example.org/bukti/kuliah-tamu',
            editable: true,
            report: { id: 'laporan-contoh-1', name: 'Laporan_Kuliah_Tamu.pdf', size: 734003, url: 'https://example.org/bukti/Laporan_Kuliah_Tamu.pdf' },
            naskahTitle: 'Pertukaran dosen tamu dan magang riset',
        },
        {
            id: 'contoh-2',
            documentId: 901,
            date: '2025-07-01',
            type: 'MAGANG',
            description: 'Dua mahasiswa magang riset di laboratorium mitra',
            link: null,
            editable: true,
            report: null,
            naskahTitle: 'Pertukaran dosen tamu dan magang riset',
        },
    ],
};

const mouDocument = {
    id: 902,
    type: 'MoU',
    number: 'MOU/014/CONTOH/2024',
    title: 'Kerja sama pendidikan, penelitian, dan pengabdian',
    partner: 'PT Contoh Teknologi Nusantara',
    partnerScope: 'NASIONAL',
    startDate: '2024-03-01',
    endDate: null,
    unlimited: true,
    validation: 'menunggu',
    mbkm: false,
    programNames: ['S1 Informatika'],
    activities: [
        {
            id: 'contoh-3',
            documentId: 905,
            date: '2025-11-20',
            type: 'FASILITAS',
            description: 'Pemakaian server uji mitra untuk tugas akhir',
            link: 'https://example.org/bukti/server-uji',
            editable: true,
            report: null,
            naskahTitle: 'IA pemakaian fasilitas komputasi',
        },
        {
            id: 'contoh-lama',
            documentId: 902,
            date: '2024-10-02',
            type: 'KUNJUNGAN',
            description: 'Entri lama di naskah MoU (disembunyikan, bukan naskah IA)',
            link: 'https://example.org/bukti/kunjungan-lama',
            editable: false,
            report: null,
            naskahTitle: 'Kerja sama pendidikan, penelitian, dan pengabdian',
        },
    ],
};

const pksDocument = {
    id: 903,
    type: 'PKS',
    number: null,
    title: 'Perjanjian kerja sama penyelenggaraan sertifikasi',
    partner: 'Lembaga Contoh Sertifikasi',
    partnerScope: 'LOKAL',
    startDate: '2025-01-05',
    endDate: '2026-01-04',
    unlimited: false,
    validation: 'valid',
    mbkm: false,
    programNames: ['S1 Sistem Informasi'],
    activities: [],
};

const sampleEvidence = {
    'IND-1': { source: 'KALKULASI', documents: [iaDocument, mouDocument, pksDocument] },
    'IND-2': { source: 'KALKULASI', documents: [mouDocument, pksDocument] },
    'IND-3': { source: 'KALKULASI', documents: [pksDocument] },
    'IND-4': { source: 'KALKULASI', documents: [iaDocument] },
    'IND-5': { source: 'KALKULASI', documents: [] },
    'IND-6': { source: 'IMPOR', documents: [] },
};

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
    sampleEvidence,
};
