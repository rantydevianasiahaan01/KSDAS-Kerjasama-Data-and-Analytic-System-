import { layoutByRole } from '../layout';
import { asalMitra, bidangMitra, fakultas } from './fakultas-prodi';
import mou from './mou';
import pks from './pks';

/**
 * Mock Daftar IA Admin (Figma 2001:8797 dan state-nya).
 * ⚠️ USULAN, belum sesuai PDM (TASK-MODUL-B_KSDAS.md § 6.2, K-8, K-12).
 *
 * Induk IA bisa PKS atau MoU langsung (`parentType`), atau belum ditautkan (Figma: "PKS Doc-6", "MoU Doc-47",
 * "Belum ditautkan"). Berlaku s.d. bisa berupa teks asli Excel (`endDateText`: "selesai penelitian").
 * Cakupan/nomor dari Detail (2001:9647), drawer User (2001:18777, 2001:19030), dan preview impor (2001:11847).
 * ASUMSI: hasil filter Figma 2001:10102 "Aktif + Akan berakhir + FITE = 3 dari 5" → Doc-136/109/135 dalam FITE/institusi.
 */
const ia = (row) => ({ type: 'ia', derivatives: { pks: 0, ia: 0 }, isDraft: false, validationStatus: null, endDateText: null, parentId: null, parentType: null, ...row });

const items = [
    ia({
        id: 'Doc-136',
        documentNumber: null,
        title: 'Joint Laboratory on Medical Plants',
        partner: { name: 'Zhejiang University', origin: 'internasional', field: 'pendidikan' },
        startDate: '2025-10-20',
        endDate: '2029-10-20',
        scope: { institutionLevel: false, fakultasIds: ['fite', 'fb'], prodiIds: ['s1-tb'] },
        parentId: 'Doc-47',
        parentType: 'mou',
    }),
    ia({
        id: 'Doc-109',
        documentNumber: '058/ITDel/IA/VIII/2025',
        title: 'Research Sponsorship Untuk Program Penelitian dan Pengabd…',
        partner: { name: 'PT Privy Identitas Digital', origin: null, field: null },
        startDate: '2025-08-21',
        endDate: null,
        endDateText: 'selesai penelitian',
        scope: { institutionLevel: false, fakultasIds: ['fite'], prodiIds: ['s1-si'] },
        parentId: 'Doc-6',
        parentType: 'pks',
    }),
    ia({
        id: 'Doc-135',
        documentNumber: null,
        title: 'Declaration of Commitment Indonesia AI Center of Excellen…',
        partner: { name: 'PT Telekomunikasi Indonesia', origin: null, field: null },
        startDate: '2025-08-28',
        endDate: null,
        endDateText: 'tidak dicantumkan',
        scope: { institutionLevel: true, fakultasIds: [], prodiIds: [] },
        parentId: 'Doc-96',
        parentType: 'mou',
    }),
    ia({
        id: 'Doc-58',
        documentNumber: '069/ITDel/IA/V/2026',
        title: 'Pelaksanaan Telematika/Seleksi untuk Perekrutan Tenaga Ahli Dinas Komunikasi Dan Informatika Kabupaten Toba Tahun Anggaran 2026',
        partner: { name: 'Dinas Komunikasi dan Informatika Kabupaten Toba', origin: 'lokal', field: 'pemerintah' },
        startDate: '2026-05-06',
        endDate: '2026-05-29',
        scope: { institutionLevel: false, fakultasIds: ['fv', 'fti'], prodiIds: ['d3-tk', 's1-mr'] },
    }),
    ia({
        id: 'Doc-132',
        documentNumber: '_092',
        title: 'Program Social Innovation Project OSIP',
        partner: { name: 'Singapore Institute of Technology', origin: 'internasional', field: 'pendidikan' },
        startDate: null,
        endDate: null,
        scope: { institutionLevel: false, fakultasIds: ['fti'], prodiIds: ['s1-mr'] },
        isDraft: true,
    }),
];

export default {
    type: 'ia',
    layout: layoutByRole.admin,
    asOf: mou.asOf,
    items,
    options: { fakultas, bidangMitra, asalMitra },
    /** Induk yang dikenal: MoU dan PKS. */
    parents: [...mou.items, ...pks.items],
};
