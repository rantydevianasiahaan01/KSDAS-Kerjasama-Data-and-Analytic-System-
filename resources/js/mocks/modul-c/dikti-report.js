import { layoutByRole } from '../layout';

/**
 * Data contoh (fiktif) halaman Laporan Dikti, cadangan bila tabel `accreditation_reports` belum ada di database.
 * Bentuk sama dengan props DiktiReportLivewire::reactProps() dan hasil `pratinjau()` (DiktiReportGenerator::build).
 * Tanpa `downloadUrl`, halaman berjalan sebagai data contoh: laporan memakai `sampleReport` dan Unduh .xlsx dimatikan.
 * Isi baris mengikuti contoh desain Figma KSDAS 145:2217 (nama mitra & angka fiktif).
 */

const MISSING = 'Data belum lengkap';

const programs = [
    { id: '00000000-0000-4000-8000-000000000001', kode: 'IF', name: 'S1 Informatika' },
    { id: '00000000-0000-4000-8000-000000000002', kode: 'SI', name: 'S1 Sistem Informasi' },
];

const academicYears = [
    { id: 3, name: '2025/2026' },
    { id: 2, name: '2024/2025' },
    { id: 1, name: '2023/2024' },
];

/** Satu baris laporan; `missing` = nama isian yang kosong (nilainya diganti "Data belum lengkap" seperti BE). */
function row(no, naskahId, values, missing = []) {
    const filled = Object.fromEntries(Object.entries(values).map(([key, value]) => [key, missing.includes(key) ? MISSING : value]));

    return { naskahId, jenis: values.bukti?.split(' ')[0] ?? 'PKS', judulAsli: values.judul, ...filled, missing, no };
}

const pendidikan = [
    row(1, 9101, { mitra: 'Envolution B.V.', tingkat: 'Internasional', judul: 'Independent Internship Program', manfaat: '12 mahasiswa magang bersertifikat', waktu: '01/02/2026 s.d. 31/01/2027 (11 bulan)', bukti: 'PKS No. 016/PKS/2026; Laporan_Magang.pdf', tahunBerakhir: '2027' }),
    row(2, 9102, { mitra: 'PT Contoh Terminal', tingkat: 'Nasional', judul: 'Program Magang MBKM', manfaat: '8 mahasiswa magang MBKM', waktu: '01/01/2025 s.d. 01/01/2027 (2 tahun)', bukti: 'PKS No. 081/PKS/2025; Laporan_MBKM.pdf', tahunBerakhir: '2027' }),
    row(3, 9103, { mitra: 'PT Contoh Kemaritiman', tingkat: 'Nasional', judul: 'Pusat Kemaritiman & Kebumian', manfaat: null, waktu: '01/09/2024 s.d. 01/09/2034 (10 tahun)', bukti: 'MoU No. 076/MoU/2024', tahunBerakhir: '2034' }, ['manfaat']),
    row(4, 9104, { mitra: 'Pemerintah Kab. Contoh', tingkat: 'Wilayah/Lokal', judul: 'PKS Riset Kolaboratif', manfaat: 'Riset bersama 2 dosen & 4 mahasiswa', waktu: null, bukti: 'PKS No. 058/PKS/2024', tahunBerakhir: '2027' }, ['waktu']),
    row(5, 9105, { mitra: 'PT Contoh Siber', tingkat: 'Nasional', judul: 'Akses laboratorium virtual', manfaat: '40 akun lab keamanan siber', waktu: '01/03/2024 s.d. 01/03/2028 (4 tahun)', bukti: null, tahunBerakhir: '2028' }, ['bukti']),
];

const penelitian = [
    row(1, 9104, { mitra: 'Pemerintah Kab. Contoh', tingkat: 'Wilayah/Lokal', judul: 'PKS Riset Kolaboratif', manfaat: 'Riset bersama 2 dosen & 4 mahasiswa', waktu: null, bukti: 'PKS No. 058/PKS/2024', tahunBerakhir: '2027' }, ['waktu']),
];

const sections = [
    { key: 'pendidikan', title: 'Tabel 1-1 Kerja Sama Bidang Pendidikan', rows: pendidikan },
    { key: 'penelitian', title: 'Tabel 1-2 Kerja Sama Bidang Penelitian', rows: penelitian },
    { key: 'pengabdian', title: 'Tabel 1-3 Kerja Sama Bidang Pengabdian kepada Masyarakat', rows: [] },
];

/** Hasil contoh `pratinjau()`; `missingFields` diturunkan dari `rows[].missing` seperti BE. */
export const sampleReport = {
    prodi: { id: programs[0].id, kode: 'IF', name: 'S1 Informatika', jenjang: 'S1' },
    academicYear: { id: 3, name: '2025/2026' },
    period: { start: '2023-08-01', end: '2026-07-31', label: 'TS-2 s.d. TS (2023/2024 s.d. 2025/2026)' },
    sections,
    documentCount: 5,
    missingFields: sections.flatMap((section) => section.rows.flatMap((item) => item.missing.map((field) => ({ section: section.title, no: item.no, naskah: item.judulAsli, field })))),
    isComplete: false,
    generatedAt: '2026-12-07T10:00:00+07:00',
};

export default {
    layoutByRole,
    title: 'Laporan Dikti',
    programs,
    academicYears,
    defaultAcademicYearId: 3,
    downloadUrl: null,
    history: [],
    message: null,
    sampleReport,
};
