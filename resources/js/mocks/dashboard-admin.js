import { notifications } from './notifications';
import { partnerRegions } from './partner-distribution';
import { adminUser } from './session';

/**
 * Props halaman Beranda Admin (/admin/dashboard).
 * Fase 2: dikirim dari Ksdas\Admin\DashboardLivewire::reactProps() dengan bentuk yang sama.
 */
export default {
    layout: { user: adminUser, notifications },
    stats: {
        activeAgreements: 128,
        expiredAgreements: 9,
        activePics: 42,
        expiringAgreements: 9,
    },
    // I-7: Figma menampilkan "PKS dengan Pemda Toba" dua kali; mock memakai item unik.
    reminders: [
        { id: 1, title: 'MoU dengan PT Umalo', endDate: '2026-12-11', picName: 'Budi S.' },
        { id: 2, title: 'PKS dengan Pemda Toba', endDate: '2026-12-20', picName: 'Rina A.' },
        { id: 3, title: 'IA dengan Pemda Toba', endDate: '2026-12-20', picName: 'Rina A.' },
    ],
    remindersUpdatedAt: '2026-11-11T04:21:00Z',
    documentFlow: [
        { code: 'MoU', name: 'Memorandum of Understanding' },
        { code: 'PKS', name: 'Perjanjian Kerja Sama' },
        { code: 'IA', name: 'Implementation Agreement' },
    ],
    partnerRegions,
    spmi: {
        amiAchievement: 64.3,
        standardsMet: 14,
        standardsTotal: 16,
        openFindings: 2,
        findingSeverity: 'Minor',
        nextEvaluationDate: '2026-12-15',
        detailHref: '/admin/analisis',
    },
};
