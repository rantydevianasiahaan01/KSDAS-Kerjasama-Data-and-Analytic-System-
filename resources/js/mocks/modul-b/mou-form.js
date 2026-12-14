import mouDetail from './mou-detail';

/**
 * Mock form Catat MoU / Lanjutkan Draf MoU (Figma 2001:1829, 2001:2002, 2001:2229, 2001:2419).
 * ⚠️ USULAN, belum sesuai PDM (TASK-MODUL-B_KSDAS.md § 6.2, K-8).
 *
 * `relationCandidates`: naskah turunan yang bisa ditautkan, dikelompokkan per nama mitra
 * (Figma: "PKS DENGAN MITRA PT OSPX INOVASI TEKNOLOGI (EQUNIX)"). Naskah Draft tidak bisa dipilih.
 * @typedef {{ id: string, type: 'pks'|'ia', title: string, partnerName: string, period: string, isDraft: boolean }} RelationCandidate
 */

/** @type {RelationCandidate[]} */
const relationCandidates = [{ id: 'Doc-18', type: 'pks', title: 'Program magang mandiri', partnerName: 'PT OSPX Inovasi Teknologi (Equnix)', period: '2026–2027', isDraft: false }];

export default {
    ...mouDetail,
    relationCandidates,
    /** Info draf terakhir (Figma 2001:2229: "Terakhir disimpan sebagai draf oleh Admin 28 Nov 2026, 15.40"). */
    draftInfo: { 'Doc-17': { by: 'Admin', at: '2026-11-28T15:40:00+07:00' } },
    /** null = Catat MoU baru; diisi ID oleh Livewire untuk Lanjutkan Draf. */
    id: null,
};
