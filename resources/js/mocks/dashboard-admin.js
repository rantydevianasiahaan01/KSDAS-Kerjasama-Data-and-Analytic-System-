import { notifications } from './notifications';
import { adminUser } from './session';

/**
 * Fallback props Beranda Admin (/admin/dashboard) saat data belum dimuat.
 * Semua angka bernilai nol agar tidak menampilkan data palsu saat database masih kosong.
 */
export default {
    layout: { user: adminUser, notifications },
    stats: {
        activeAgreements: 0,
        expiredAgreements: 0,
        activePics: 0,
        expiringAgreements: 0,
        totalDocuments: 0,
        uploadedToday: 0,
        uploadedThisMonth: 0,
        pendingValidation: 0,
        rejectedDocuments: 0,
        validDocuments: 0,
        totalFiles: 0,
        totalPartners: 0,
        totalActivities: 0,
    },
    charts: {
        dailyUploads: [],
        documentsByType: [
            { code: 'LoI', label: 'Letter of Intent', count: 0 },
            { code: 'MoU', label: 'Memorandum of Understanding', count: 0 },
            { code: 'MoA', label: 'Memorandum of Agreement', count: 0 },
            { code: 'PKS', label: 'Perjanjian Kerja Sama', count: 0 },
            { code: 'CA', label: 'Collaboration Agreement', count: 0 },
            { code: 'IA', label: 'Implementation Agreement', count: 0 },
        ],
        monthlyDocuments: [],
        validationSummary: { valid: 0, pending: 0, rejected: 0 },
    },
    reminders: [],
    remindersUpdatedAt: null,
    documentFlow: [
        { code: 'MoU', name: 'Memorandum of Understanding', count: 0 },
        { code: 'PKS', name: 'Perjanjian Kerja Sama', count: 0 },
        { code: 'IA', name: 'Implementation Agreement', count: 0 },
    ],
    partnerRegions: [],
    partnerMap: { tileUrl: '', attribution: '', markers: [] },
    spmi: {
        amiAchievement: 0,
        standardsMet: 0,
        standardsTotal: 0,
        openFindings: 0,
        findingSeverity: 'Belum ada data',
        nextEvaluationDate: null,
        detailHref: '/admin/analisis',
    },
};
