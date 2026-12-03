import ia from './ia';

/**
 * Mock Impor Excel IA (Figma 2001:11593, 2001:11721, 2001:11847, 2001:12104).
 * ⚠️ USULAN, belum sesuai PDM (K-10, K-12). SIMULASI: baris preview selalu `sampleRows` (isi tabel Figma).
 * `level: 'warning'` = peringatan yang tidak membuat baris jadi Anomali (Figma: baris 135 tetap Valid).
 * `parentType`: Figma memakai Doc-47/Doc-96 (MoU) dan Doc-6 (PKS) sebagai induk.
 */
const row = (data) => ({ endDateText: null, triDharma: [], internship: null, issues: [], parentId: null, parentType: null, ...data });
const osip = { name: 'Singapore Institute of Technology', origin: 'internasional', field: 'pendidikan' };

const sampleRows = [
    row({
        row: 136,
        title: 'Joint Laboratory on Medical Plants',
        partner: { name: 'Zhejiang University', origin: 'internasional', field: 'pendidikan' },
        documentNumber: null,
        startDate: '2025-10-20',
        endDate: '2029-10-20',
        scope: { institutionLevel: false, fakultasIds: ['fite', 'fb'], prodiIds: ['s1-tb'] },
        triDharma: ['penelitian'],
        internship: false,
        parentId: 'Doc-47',
        parentType: 'mou',
    }),
    row({
        row: 135,
        title: 'Declaration of Commitment Indonesia AI Center of…',
        partner: { name: 'PT Telekomunikasi Indonesia', origin: null, field: null },
        documentNumber: '_',
        startDate: '2025-08-28',
        endDate: null,
        scope: { institutionLevel: true, fakultasIds: [], prodiIds: [] },
        parentId: 'Doc-96',
        parentType: 'mou',
        issues: [{ field: 'documentNumber', level: 'warning', message: 'Nomor dokumen hanya "_" (opsional, boleh kosong)' }],
    }),
    row({
        row: 58,
        title: 'Pelaksanaan Telematika/Seleksi untuk Perekrutan T…',
        partner: { name: 'Dinas Komunikasi dan Informatika Kabupaten Toba', origin: 'lokal', field: 'pemerintah' },
        documentNumber: '069/ITDel/IA/V/2026',
        startDate: '2026-05-06',
        endDate: '2026-05-29',
        scope: { institutionLevel: false, fakultasIds: ['fv', 'fti'], prodiIds: ['d3-tk', 's1-mr'] },
        triDharma: ['pengabdian'],
        internship: false,
        issues: [{ field: 'parent', message: 'ID naskah induk kosong (wajib untuk IA)' }],
    }),
    row({
        row: 109,
        title: 'Research Sponsorship Untuk Program Penelitian dan…',
        partner: { name: 'PT Privy Identitas Digital', origin: null, field: null },
        documentNumber: '058/ITDel/IA/VIII/2025',
        startDate: '2025-08-21',
        endDate: null,
        endDateText: '1 bulan setelah penelitian',
        scope: { institutionLevel: false, fakultasIds: ['fite'], prodiIds: ['s1-si'] },
        parentId: 'Doc-6',
        parentType: 'pks',
        issues: [
            { field: 'validity', message: 'Berlaku s.d. berupa teks "1 bulan setelah penelitian"' },
            { field: 'parent', message: 'Induk DOC-6 (PKS Privy) masih Draft' },
        ],
    }),
    row({
        row: 132,
        title: 'Program Social Innovation Project OSIP',
        partner: osip,
        documentNumber: '_092',
        startDate: null,
        endDate: null,
        scope: { institutionLevel: false, fakultasIds: ['fti'], prodiIds: ['s1-mr'] },
        issues: [
            { field: 'validity', message: 'Tanggal mulai kosong (kolom wajib)' },
            { field: 'parent', message: 'ID naskah induk kosong' },
        ],
    }),
    row({
        row: 133,
        title: 'Program Social Innovation Project OSIP',
        partner: osip,
        documentNumber: '_093',
        startDate: null,
        endDate: null,
        scope: { institutionLevel: false, fakultasIds: ['fv'], prodiIds: ['d4-trpl'] },
        issues: [
            { field: 'validity', message: 'Tanggal mulai kosong (kolom wajib)' },
            { field: 'parent', message: 'ID naskah induk kosong' },
        ],
    }),
];

/** Kolom template IA (Figma 2001:11593: "Template IA · 13 kolom"). */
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
    ...ia,
    template: {
        fileName: 'template_ia.xlsx',
        note: 'Sheet Data + sheet Petunjuk',
        columns: templateColumns,
        notes: [
            'Dropdown tersedia untuk Asal mitra, Bidang mitra, dan Kerjasama magang. Kode fakultas/prodi (FV, FITE, FTI, FB; D3-TK … S1-TM) ada di sheet Petunjuk. Nilai lebih dari satu dipisah koma. Format tanggal: 25/11/2026.',
            'ID naskah induk: ID sistem PKS, misalnya DOC-47. Perlu keputusan: di Excel AMI ada IA yang langsung di bawah MoU.',
        ],
    },
    sampleRows,
};
