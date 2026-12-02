import { notifications } from './notifications';
import { partnerRegions } from './partner-distribution';
import { regularUser } from './session';

/** Props halaman Beranda User (/dashboard). */
export default {
    layout: { user: regularUser, notifications },
    stats: {
        activeAgreements: 128,
        expiringAgreements: 9,
        expiredAgreements: 1,
        amiAchievement: 90,
    },
    reminders: [
        { id: 1, title: 'MoU dengan PT Umalo', endDate: '2026-12-11' },
        { id: 2, title: 'PKS dengan Pemda Toba', endDate: '2026-12-20' },
        { id: 3, title: 'MoA dengan Univ. Mitra', endDate: '2026-11-01' },
    ],
    remindersUpdatedAt: '2026-11-11T04:21:00Z',
    partnerRegions,
};
