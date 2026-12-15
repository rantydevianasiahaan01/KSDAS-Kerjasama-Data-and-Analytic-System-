import { layoutByRole } from '../layout';
import { asalMitra, bidangMitra, fakultas } from './fakultas-prodi';
import mou from './mou';

/**
 * Mock Daftar PKS Admin (Figma 2001:4576 dan state-nya).
 * ⚠️ USULAN, belum sesuai PDM (TASK-MODUL-B_KSDAS.md § 6.2, K-8).
 *
 * Baris mengikuti tabel Figma. Nomor dokumen dari daftar User (2001:15058) dan form draf (Doc-73).
 * ASUMSI (tidak terlihat di Figma), diturunkan dari hasil filter Figma:
 * - Admin 2001:6164 "Aktif + Akan berakhir + FITE = 4 dari 8" → Doc-16/54/81/176 dalam FITE, Doc-72 tidak.
 * - User 2001:17947 "Dekan terkunci: 5 PKS · FITE" → Doc-114 dalam FITE, Doc-119 (FV) tidak.
 * Bidang/asal mitra selain Doc-16 (Figma: Internasional · Industri) tidak terlihat; diisi null.
 * Status Aktif/Akan berakhir/Nonaktif dihitung dari endDate (K-4); `parentId` = MoU induk.
 */
const fite = (prodiIds = ['s1-if']) => ({ institutionLevel: false, fakultasIds: ['fite'], prodiIds });
const pks = (row) => ({ type: 'pks', derivatives: { pks: 0, ia: 0 }, isDraft: false, validationStatus: null, ...row });

const items = [
    pks({
        id: 'Doc-16',
        documentNumber: '011/ITDel/PKS/II/2026',
        title: 'Independent Internship Program',
        partner: { name: 'Envolution B.V.', origin: 'internasional', field: 'industri' },
        startDate: '2026-02-11',
        endDate: '2027-02-11',
        scope: { institutionLevel: false, fakultasIds: ['fv', 'fite'], prodiIds: ['d4-trpl', 's1-if'] },
        parentId: 'Doc-15',
    }),
    pks({
        id: 'Doc-54',
        documentNumber: '059/ITDel/PKS/VI/2026',
        title: 'Program magang mahasiswa',
        partner: { name: 'PT Dan Liris', origin: null, field: null },
        startDate: '2026-06-22',
        endDate: '2027-06-22',
        scope: fite(),
        parentId: 'Doc-53',
    }),
    pks({
        id: 'Doc-81',
        documentNumber: '003/ITDel/PKS/I/2025',
        title: 'Program Magang Merdeka Belajar Kampus Merdeka (MBKM)',
        partner: { name: 'PT Pelindo Multi Terminal', origin: null, field: null },
        startDate: '2025-01-23',
        endDate: '2027-01-23',
        scope: fite(),
        parentId: 'Doc-80',
    }),
    pks({
        id: 'Doc-176',
        documentNumber: '095/ITDel/PKS/IX/2024',
        title: 'Pengembangan IT Del menjadi Pusat Kemaritiman, Kebumian d…',
        partner: { name: 'PT Hidrokinetik Indo Pasific', origin: null, field: null },
        startDate: '2024-09-24',
        endDate: '2034-09-24',
        scope: fite(['s1-te']),
        parentId: 'Doc-143',
    }),
    pks({
        id: 'Doc-72',
        documentNumber: null,
        title: 'Penelitian dan Pengembangan Riset',
        partner: { name: 'PT Spentera', origin: 'nasional', field: 'industri' },
        startDate: '2026-09-25',
        endDate: '2027-09-25',
        scope: { institutionLevel: false, fakultasIds: ['fti'], prodiIds: ['s1-mr'] },
        parentId: 'Doc-40',
    }),
    pks({
        id: 'Doc-73',
        documentNumber: '087/ITDel/PKS/IX/2026',
        title: 'Penggunaan fasilitas laboratorium virtual hactrace range',
        partner: { name: 'PT Spentera', origin: 'nasional', field: 'industri' },
        startDate: '2026-09-25',
        endDate: '2027-09-25',
        scope: { institutionLevel: true, fakultasIds: [], prodiIds: [] },
        parentId: 'Doc-40',
        isDraft: true,
    }),
    pks({
        id: 'Doc-119',
        documentNumber: '070/ITDel/PKS/XI/2025',
        title: 'Program Magang Mandiri',
        partner: { name: 'PT Home Credit Indonesia', origin: 'nasional', field: null },
        startDate: '2025-11-12',
        endDate: '2026-11-12',
        scope: { institutionLevel: false, fakultasIds: ['fv'], prodiIds: ['d4-trpl'] },
        parentId: 'Doc-118',
    }),
    pks({
        id: 'Doc-114',
        documentNumber: '064/ITDel/PKS/VIII/2025',
        title: 'Program Magang Mandiri',
        partner: { name: 'PT Iweka Digital Solusi', origin: null, field: null },
        startDate: '2025-08-25',
        endDate: '2026-02-25',
        scope: fite(),
        parentId: 'Doc-113',
    }),
];

export default {
    type: 'pks',
    layout: layoutByRole.admin,
    asOf: mou.asOf,
    items,
    options: { fakultas, bidangMitra, asalMitra },
    /** MoU yang dikenal, untuk kolom/baris Induk dan pilihan "Memiliki MoU". */
    parents: mou.items,
};
