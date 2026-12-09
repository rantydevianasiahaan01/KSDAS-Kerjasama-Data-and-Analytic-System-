import mou from './mou';

/**
 * Mock Impor Excel MoU (Figma 2001:3438 unggah, 2001:3593 file terpilih, 2001:3709 preview,
 * 2001:3950 konfirmasi, 2001:4244 berhasil).
 *
 * ⚠️ USULAN, belum sesuai PDM (TASK-MODUL-B_KSDAS.md § 6.2, K-8, K-10).
 * SIMULASI Fase 1: proyek belum punya pembaca Excel, jadi file yang dipilih hanya dicek jenis
 * dan ukurannya; baris preview selalu `sampleRows` di bawah (isi tabel Figma).
 * Judul yang terpotong di Figma ditulis apa adanya (berakhiran "…"); typo data mengikuti Figma (I-12).
 *
 * @typedef {{
 *   row: number,                      // kolom "No." di Excel AMI
 *   title: string|null,
 *   partner: { name: string, origin: string|null, field: string|null },
 *   documentNumber: string|null,      // nilai mentah Excel
 *   startDate: string|null, endDate: string|null,
 *   endDateText: string|null,         // teks asli bila Berlaku s.d. bukan tanggal
 *   scope: { institutionLevel: boolean, fakultasIds: string[], prodiIds: string[] },
 *   triDharma: string[], internship: boolean|null,
 *   issues: Array<{ field: string, message: string }>,   // kosong = Valid
 * }} ImportRow
 */

const institusi = { institutionLevel: true, fakultasIds: [], prodiIds: [] };
const triAll = ['pendidikan', 'penelitian', 'pengabdian'];

/** @type {ImportRow[]} */
const sampleRows = [
    {
        row: 67,
        title: 'Pengembangan sistem teknologi informasi berbasis kecerdas…',
        partner: { name: 'Kementerian Pertanian Republik Indonesia (KEMENTAN)', origin: 'nasional', field: 'pemerintah' },
        documentNumber: '080/ITDel/MoU/VIII/2026',
        startDate: '2026-08-20',
        endDate: '2029-08-20',
        endDateText: null,
        scope: institusi,
        triDharma: triAll,
        internship: false,
        issues: [],
    },
    {
        row: 64,
        title: 'Tridharma PT, pengembangan teknologi informasi dan trasnf…',
        partner: { name: 'Huria Kristen Batas Protestan (HKBP)', origin: 'nasional', field: 'organisasi' },
        documentNumber: '077/ITDel/MoU/VIII/2026',
        startDate: '2026-08-10',
        endDate: '2031-08-10',
        endDateText: null,
        scope: institusi,
        triDharma: triAll,
        internship: false,
        issues: [],
    },
    {
        row: 70,
        title: 'Tridharma PT',
        partner: { name: 'Omron Electronics', origin: 'nasional', field: 'industri' },
        documentNumber: '083/ITDel/MoU/VIII/2026',
        startDate: '2026-08-24',
        endDate: '2029-08-24',
        endDateText: null,
        scope: institusi,
        triDharma: triAll,
        internship: false,
        issues: [],
    },
    {
        row: 76,
        title: 'Tridharma PT',
        partner: { name: 'PT PERTAMINA EP ZONA 7', origin: 'nasional', field: 'industri' },
        documentNumber: '094/ITDel/MoU/IX/2026',
        startDate: '2026-09-25',
        endDate: '2031-09-25',
        endDateText: null,
        scope: institusi,
        triDharma: triAll,
        internship: false,
        issues: [],
    },
    {
        row: 78,
        title: 'Tridharma PT',
        partner: { name: 'PT Aimtopindo Nuansa Kimia', origin: 'nasional', field: 'industri' },
        documentNumber: '094/ITDel/MoU/IX/2026',
        startDate: '2026-09-25',
        endDate: '2031-09-25',
        endDateText: null,
        scope: institusi,
        triDharma: triAll,
        internship: false,
        issues: [{ field: 'documentNumber', message: 'Nomor "_094" sama dengan baris 76 dan Doc-77 (calon duplikat nomor)' }],
    },
    {
        row: 213,
        title: null,
        partner: { name: 'PY EYL Pro Consulting', origin: 'nasional', field: 'lembaga' },
        documentNumber: '_033',
        startDate: null,
        endDate: null,
        endDateText: 'Masih Berlaku',
        scope: { institutionLevel: false, fakultasIds: ['fti', 'fb'], prodiIds: ['s1-tb', 's1-mr'] },
        triDharma: [],
        internship: null,
        issues: [
            { field: 'title', message: 'Judul dokumen kosong (kolom wajib)' },
            { field: 'validity', message: 'Tanggal mulai kosong; Berlaku s.d. berupa teks "Masih Berlaku"' },
        ],
    },
    {
        row: 134,
        title: 'Bio Sand Filter (Filter Air Minum)',
        partner: { name: 'Community H2O', origin: 'internasional', field: 'organisasi' },
        documentNumber: null,
        startDate: '2025-03-26',
        endDate: null,
        endDateText: 'Masa Jabatan Pak Arnaldo',
        scope: institusi,
        triDharma: [],
        internship: null,
        issues: [
            { field: 'validity', message: 'Berlaku s.d. berupa teks "Masa Jabatan Pak Arnaldo", bukan tanggal' },
            { field: 'documentNumber', message: 'Nomor dokumen hanya "_"' },
        ],
    },
];

/** Kolom template MoU (Figma 2001:3438: "Template MoU · 12 kolom"). */
const templateColumns = [
    { label: 'Nama mitra', required: true },
    { label: 'Nomor dokumen', required: false },
    { label: 'Judul dokumen', required: true },
    { label: 'Tanggal mulai', kind: 'tanggal', required: true },
    { label: 'Berlaku s.d.', kind: 'tanggal', required: false },
    { label: 'Tri Dharma', kind: 'pilihan', required: false },
    { label: 'Fakultas / Prodi', kind: 'kode', required: false },
    { label: 'Asal mitra', kind: 'dropdown', required: false },
    { label: 'Bidang mitra', kind: 'dropdown', required: false },
    { label: 'Kerjasama magang', kind: 'dropdown', required: false },
    { label: 'Penandatangan IT Del', required: false },
    { label: 'Penandatangan mitra', required: false },
];

export default {
    ...mou,
    template: { fileName: 'template_mou.xlsx', note: 'Sheet Data + sheet Petunjuk', columns: templateColumns },
    sampleRows,
};
