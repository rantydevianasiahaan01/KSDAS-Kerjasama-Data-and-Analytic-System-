import { layoutByRole } from '../layout';
import { asalMitra, bidangMitra, fakultas } from './fakultas-prodi';

/**
 * Mock Daftar MoU Admin (Figma 2001:6 + 2001:44 dan state-nya).
 *
 * ⚠️ USULAN, belum sesuai PDM (TASK-MODUL-B_KSDAS.md § 6.2, K-8). Saat PDM final,
 * sesuaikan file di resources/js/mocks/modul-b/ saja tanpa merombak komponen.
 *
 * Isi baris mengikuti tabel Figma. Nomor dokumen diambil dari daftar User (2001:12615)
 * dan pesan anomali impor (Doc-77). Cakupan fakultas Doc-15/40/96/324/77 adalah ASUMSI,
 * diturunkan dari hasil filter Figma (2001:1653: Aktif+Akan berakhir+FITE = Doc-324/15/53/40).
 *
 * Status (Aktif / Akan berakhir / Nonaktif) TIDAK disimpan: dihitung dari endDate
 * terhadap `asOf` (K-4). Hanya `isDraft` yang disimpan.
 *
 * @typedef {{
 *   id: string,                      // ID sistem, mis. "Doc-53"
 *   type: 'mou'|'pks'|'ia',
 *   documentNumber: string|null,     // nomor asli di naskah
 *   title: string,
 *   partner: { name: string, origin: 'internasional'|'nasional'|'lokal', field: 'pendidikan'|'industri'|'pemerintah'|'lembaga'|'organisasi' },
 *   startDate: string,               // ISO 8601
 *   endDate: string,                 // ISO 8601
 *   scope: { institutionLevel: boolean, fakultasIds: string[], prodiIds: string[] },
 *   derivatives: { pks: number, ia: number },
 *   isDraft: boolean,
 *   validationStatus: null,          // PB-001; bentuk belum diketahui (K-4)
 * }} Naskah
 */

/** @type {Naskah[]} */
const items = [
    {
        id: 'Doc-324',
        type: 'mou',
        documentNumber: '105/ITDel/MoU/XII/2021',
        title: 'Pengembangan Kelembagaan dan Tridharma Perguruan Tinggi',
        partner: { name: 'Politeknik Negeri Media Kreatif (Polimedia)', origin: 'nasional', field: 'pendidikan' },
        startDate: '2021-12-08',
        endDate: '2026-12-08',
        scope: { institutionLevel: true, fakultasIds: [], prodiIds: [] },
        derivatives: { pks: 0, ia: 0 },
        isDraft: false,
        validationStatus: null,
    },
    {
        id: 'Doc-15',
        type: 'mou',
        documentNumber: '010/ITDel/MoU/II/2026',
        title: 'Tri Dharma PT',
        partner: { name: 'Envolution B.V.', origin: 'internasional', field: 'industri' },
        startDate: '2026-02-11',
        endDate: '2031-02-11',
        scope: { institutionLevel: false, fakultasIds: ['fv', 'fite'], prodiIds: ['d4-trpl', 's1-if'] },
        derivatives: { pks: 1, ia: 0 },
        isDraft: false,
        validationStatus: null,
    },
    {
        id: 'Doc-53',
        type: 'mou',
        documentNumber: '058/ITDel/MoU/VI/2026',
        title: 'Tridharma PT',
        partner: { name: 'PT Dan Liris', origin: 'nasional', field: 'industri' },
        startDate: '2026-06-22',
        endDate: '2031-06-22',
        scope: { institutionLevel: false, fakultasIds: ['fv', 'fite', 'fti', 'fb'], prodiIds: ['d3-tk', 'd3-ti', 's1-if', 's1-si', 's1-te', 's1-mr', 's1-tb'] },
        derivatives: { pks: 2, ia: 0 },
        isDraft: false,
        validationStatus: null,
    },
    {
        id: 'Doc-40',
        type: 'mou',
        documentNumber: '036/ITDel/MoU/IV/2026',
        title: 'Tri Dharma PT',
        partner: { name: 'PT Spentera', origin: 'nasional', field: 'industri' },
        startDate: '2026-04-30',
        endDate: '2029-04-30',
        scope: { institutionLevel: false, fakultasIds: ['fite'], prodiIds: ['s1-if'] },
        derivatives: { pks: 4, ia: 0 },
        isDraft: false,
        validationStatus: null,
    },
    {
        id: 'Doc-47',
        type: 'mou',
        documentNumber: '049/ITDel/MoU/IX/2026',
        title: 'Science and Technology Partnership for Sustainable Innovation',
        partner: { name: 'Zhejiang University - School of Pharmacy', origin: 'internasional', field: 'pendidikan' },
        startDate: '2026-09-15',
        endDate: '2030-09-15',
        scope: { institutionLevel: false, fakultasIds: ['fb'], prodiIds: ['s1-tb'] },
        derivatives: { pks: 0, ia: 1 },
        isDraft: false,
        validationStatus: null,
    },
    {
        id: 'Doc-96',
        type: 'mou',
        documentNumber: '043/ITDel/MoU/VI/2025',
        title: 'Rencana Kerja Sama Pengembangan Model Dasar LLM Indonesia',
        partner: { name: 'PT Telekomunikasi Indonesia', origin: 'nasional', field: 'industri' },
        startDate: '2025-06-30',
        endDate: '2026-06-30',
        scope: { institutionLevel: false, fakultasIds: ['fite'], prodiIds: ['s1-if'] },
        derivatives: { pks: 0, ia: 1 },
        isDraft: false,
        validationStatus: null,
    },
    {
        id: 'Doc-77',
        type: 'mou',
        documentNumber: '094/ITDel/MoU/IX/2026',
        title: 'Tridharma PT',
        partner: { name: 'PT Tekno Buana Globalindo', origin: 'nasional', field: 'industri' },
        startDate: '2026-09-25',
        endDate: '2031-09-25',
        scope: { institutionLevel: false, fakultasIds: ['fti'], prodiIds: ['s1-mr'] },
        derivatives: { pks: 0, ia: 0 },
        isDraft: false,
        validationStatus: null,
    },
    {
        id: 'Doc-17',
        type: 'mou',
        documentNumber: '012/ITDel/MoU/III/2026',
        title: 'Tridharma PT',
        partner: { name: 'PT OSPX Inovasi Teknologi (Equnix)', origin: 'nasional', field: 'industri' },
        startDate: '2026-03-17',
        endDate: '2031-03-07',
        scope: { institutionLevel: false, fakultasIds: ['fv', 'fite'], prodiIds: ['d4-trpl', 's1-if'] },
        derivatives: { pks: 1, ia: 0 },
        isDraft: true,
        validationStatus: null,
    },
];

export default {
    type: 'mou',
    layout: layoutByRole.admin,
    /** Tanggal acuan perhitungan status ("sisa 8 hari" di Figma = 30 Nov 2026). Fase 2: hapus agar memakai hari ini. */
    asOf: '2026-11-30',
    items,
    options: { fakultas, bidangMitra, asalMitra },
};
