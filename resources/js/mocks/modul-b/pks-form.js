import pksDetail from './pks-detail';

/**
 * Mock form Catat PKS / Lanjutkan Draf PKS (Figma 2001:6336, 2001:6520, 2001:6753, 2001:6948).
 * ⚠️ USULAN, belum sesuai PDM.
 * Kandidat MoU induk = MoU yang dikenal (Draft tetap tampil tetapi tidak bisa dipilih); kandidat IA belum ada.
 */
const year = (value) => (value ? new Date(value).getFullYear() : '');
const relationCandidates = pksDetail.parents.map((item) => ({
    id: item.id,
    type: 'mou',
    title: item.title,
    partnerName: item.partner.name,
    period: `${year(item.startDate)}–${year(item.endDate)}`,
    isDraft: item.isDraft,
}));

export default {
    ...pksDetail,
    relationCandidates,
    /** Figma 2001:6753: "Terakhir disimpan sebagai draf oleh Admin 28 Nov 2026, 15.40". */
    draftInfo: { 'Doc-73': { by: 'Admin', at: '2026-11-28T15:40:00+07:00' } },
    id: null,
};
