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
 * naskah non-IA (MoU #902 sendiri) yang disembunyikan drawer (bukti kegiatan hanya dari naskah IA).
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

/**
 * Tren contoh (bentuk = AmiAnalysisLivewire `trend`): TA pertama belum ada data (tampil "–"), TA kedua & ketiga
 * mengikuti contoh desain 106:1211 (3 dari 6 → 4 dari 6 tercapai). Hanya untuk mode tanpa database.
 */
const SAMPLE_PREVIOUS = { 'IND-1': 2, 'IND-2': 6, 'IND-3': 1, 'IND-4': 15, 'IND-5': 6.7, 'IND-6': 38 };
const trendValues = { 1: null, 2: SAMPLE_PREVIOUS, 3: Object.fromEntries(formulas.map(({ code }) => [code, SAMPLE[code][0]])) };
const trendAchieved = { 1: null, 2: 3, 3: 4 };

/**
 * Hanya dimuat saat `npm run dev` (mock Modul C tidak ikut build produksi, bridge/mount.jsx, audit M3).
 * Data carry-over CONTOH (fiktif) untuk mode tanpa database (tabel AMI belum ada,
 * AmiAnalysisLivewire tidak mengirim `carryover`), dengan badge "Data contoh". Saat terhubung database, BE (862d6de)
 * selalu mengirim kunci `carryover`, jadi data ini tidak dipakai. Nama naskah & mitra fiktif; tanggal mengikuti aturan
 * kalkulasi BE (naskah dihitung bila masa berlakunya beririsan dengan TA 2025/2026 = Agu 2025 – Jul 2026).
 */
const sampleCarryover = {
    academicYear: { id: 3, name: '2025/2026' },
    previousAcademicYear: { id: 2, name: '2024/2025' },
    documents: [
        { id: 9201, type: 'MoU', title: 'Riset bersama keamanan data', partner: 'PT Contoh Siber Nusantara', startDate: '2024-03-15', endDate: '2028-03-15', unlimited: false, sourceAcademicYear: { id: 1, name: '2023/2024' }, status: 'TERBAWA' },
        { id: 9202, type: 'MoU', title: 'Pusat studi kemaritiman', partner: 'PT Contoh Samudra Raya', startDate: '2024-09-24', endDate: '2034-09-24', unlimited: false, sourceAcademicYear: { id: 2, name: '2024/2025' }, status: 'TERBAWA' },
        { id: 9203, type: 'PKS', title: 'Program magang MBKM', partner: 'PT Contoh Logistik Terpadu', startDate: '2025-01-23', endDate: '2027-01-23', unlimited: false, sourceAcademicYear: { id: 2, name: '2024/2025' }, status: 'TERBAWA' },
        { id: 9204, type: 'PKS', title: 'Program magang internasional', partner: 'Contoh Global B.V.', startDate: '2026-02-11', endDate: '2027-02-11', unlimited: false, sourceAcademicYear: { id: 3, name: '2025/2026' }, status: 'BARU' },
        { id: 9205, type: 'PKS', title: 'Program magang mandiri', partner: 'PT Contoh Digital Solusi', startDate: '2024-08-25', endDate: '2025-06-30', unlimited: false, sourceAcademicYear: { id: 2, name: '2024/2025' }, status: 'KEDALUWARSA' },
        { id: 9206, type: 'PKS', title: 'Pelatihan sertifikasi analis data', partner: 'PT Contoh Finansial', startDate: '2024-11-12', endDate: '2025-07-15', unlimited: false, sourceAcademicYear: { id: 2, name: '2024/2025' }, status: 'KEDALUWARSA' },
    ],
};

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
        values: Object.fromEntries(formulas.map(({ code }) => [code, trendValues[academicYear.id]?.[code] ?? null])),
        achieved: trendAchieved[academicYear.id],
    })),
    message: null,
    sampleEvidence,
    // Cadangan data contoh carry-over, hanya saat `npm run dev` (lihat komentar sampleCarryover di atas).
    sampleCarryover,
};
