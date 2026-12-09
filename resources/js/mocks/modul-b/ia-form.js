import iaDetail from './ia-detail';

/**
 * Mock form Catat IA / Lanjutkan Draf IA (Figma 2001:10264, 2001:10441, 2001:10639, 2001:10798).
 * ⚠️ USULAN, belum sesuai PDM (K-12: boleh IA tanpa PKS?).
 * Kandidat PKS induk = PKS yang dikenal; `parentId` dipakai untuk "MoU (otomatis dari PKS)".
 */
const year = (value) => (value ? new Date(value).getFullYear() : '');
const relationCandidates = iaDetail.parents
    .filter((item) => item.type === 'pks')
    .map((item) => ({
        id: item.id,
        type: 'pks',
        title: item.title,
        partnerName: item.partner.name,
        period: `${year(item.startDate)}–${year(item.endDate)}`,
        isDraft: item.isDraft,
        parentId: item.parentId ?? null,
    }));

export default {
    ...iaDetail,
    relationCandidates,
    /** Figma 2001:10639: "Terakhir disimpan sebagai draf oleh Admin 28 Nov 2026, 15.40". */
    draftInfo: { 'Doc-132': { by: 'Admin', at: '2026-11-28T15:40:00+07:00' } },
    id: null,
};
