import pks from './pks';

/**
 * Mock Impor Excel PKS (Figma 2001:7941, 2001:8105, 2001:8267, 2001:8508).
 * ⚠️ USULAN, belum sesuai PDM (K-10). SIMULASI: baris preview selalu `sampleRows` (isi tabel Figma);
 * judul terpotong di Figma ditulis apa adanya (berakhiran "…"). Bentuk baris = ImportRow (mou-import.js) + `parentId`.
 * Bidang/asal mitra hanya terlihat untuk baris 1 (BGI); lainnya null.
 */
const institusi = { institutionLevel: true, fakultasIds: [], prodiIds: [] };
const row = (data) => ({ endDateText: null, triDharma: [], internship: null, issues: [], partner: { origin: null, field: null }, ...data });

const sampleRows = [
    row({ row: 71, title: 'Program Magang', partner: { name: 'PT Spentera', origin: 'nasional', field: 'industri' }, documentNumber: '085/ITDel/PKS/IX/2026', startDate: '2026-09-25', endDate: '2027-09-25', scope: institusi, parentId: 'Doc-40' }),
    row({ row: 74, title: 'Pelatihan, workshop dan seminar', partner: { name: 'PT Spentera', origin: 'nasional', field: 'industri' }, documentNumber: '088/ITDel/PKS/IX/2026', startDate: '2026-09-25', endDate: '2027-09-25', scope: institusi, parentId: 'Doc-40' }),
    row({ row: 60, title: 'Penyelenggaraan program magang mahasiswa', partner: { name: 'PT Maribelajar Indonesia Cerdas', origin: null, field: null }, documentNumber: '071/ITDel/PKS/VII/2026', startDate: '2026-07-20', endDate: '2029-07-20', scope: institusi, parentId: 'Doc-59' }),
    row({ row: 63, title: 'Penyelenggaraan program pendidikan, penelitian da…', partner: { name: 'Universitas Negeri Medan (UNIMED)', origin: null, field: null }, documentNumber: '075/ITDel/PKS/VIII/2026', startDate: '2026-08-10', endDate: '2031-08-10', scope: institusi, parentId: null }),
    row({
        row: 1,
        title: 'Pelaksanaan magang berbasis riset',
        partner: { name: 'BGI', origin: 'internasional', field: 'pendidikan' },
        documentNumber: null,
        startDate: null,
        endDate: null,
        endDateText: 'TA 2526-1 & 2',
        scope: { institutionLevel: false, fakultasIds: ['fv', 'fite', 'fb'], prodiIds: ['d4-trpl', 's1-si', 's1-te', 's1-tb'] },
        triDharma: ['pendidikan'],
        internship: true,
        parentId: null,
        issues: [
            { field: 'validity', message: 'Tanggal mulai berupa teks "TA 2526-1 & 2"' },
            { field: 'documentNumber', message: 'Nomor dokumen kosong' },
        ],
    }),
    row({
        row: 49,
        title: 'Pengembangan aplikasi Toba Bersih sebagai sistem…',
        partner: { name: 'Dinas Lingkungan Hidup Kabupaten Toba', origin: null, field: null },
        documentNumber: '052/ITDel/PKS/VI/2026',
        startDate: '2026-06-05',
        endDate: null,
        endDateText: 'Produk dan kewajiban terpenuhi',
        scope: { institutionLevel: false, fakultasIds: ['fv'], prodiIds: ['d4-trpl'] },
        parentId: null,
        issues: [{ field: 'validity', message: 'Berlaku s.d. berupa teks "Produk dan kewajiban terpenuhi"' }],
    }),
    row({
        row: 13,
        title: 'Pelaksanaan kerja sama Tridharma PT di Fakultas S…',
        partner: { name: 'IAKN Tarutung', origin: null, field: null },
        documentNumber: '004/ITDel/PKS/II/2026',
        startDate: '2026-02-05',
        endDate: null,
        endDateText: 'TA Genap 25/26',
        scope: { institutionLevel: false, fakultasIds: ['fite'], prodiIds: ['s1-si', 's1-te'] },
        parentId: 'Doc-191',
        issues: [
            { field: 'validity', message: 'Berlaku s.d. berupa teks "TA Genap 25/26"' },
            { field: 'partner', message: 'Mitra IAKN Tarutung punya 2 baris dengan judul sama (baris 13 & 14)' },
        ],
    }),
];

/** Kolom template PKS (Figma 2001:7941: "Template PKS · 13 kolom"). */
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
    { label: 'ID naskah induk', kind: 'ID sistem', required: false },
];

export default {
    ...pks,
    template: {
        fileName: 'template_pks.xlsx',
        note: 'Sheet Data + sheet Petunjuk',
        columns: templateColumns,
        notes: [
            'Dropdown tersedia untuk Asal mitra, Bidang mitra, dan Kerjasama magang. Kode fakultas/prodi (FV, FITE, FTI, FB; D3-TK … S1-TM) ada di sheet Petunjuk. Nilai lebih dari satu dipisah koma. Format tanggal: 25/11/2026.',
            'ID naskah induk: ID sistem MoU, misalnya DOC-40. Kosongkan untuk PKS tanpa MoU.',
        ],
    },
    sampleRows,
};
