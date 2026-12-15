/**
 * Kegiatan / kunjungan satu naskah IA (US-2.15, tab "Kegiatan & Kunjungan"). BE belum punya tabelnya, jadi bentuk data
 * ini usulan FE menurut desain Figma KSDAS 747:2754 & 747:2755.
 * @typedef {{ id: string, code: string, date: string, endDate: string|null, type: string, title: string, mode: string,
 *   location: string, ownParties: string[], partnerParties: string[], files: number, verified: boolean }} Activity
 */

/** ASUMSI: jenis kegiatan diambil dari isi tabel desain; daftar resminya menunggu SA. */
export const ACTIVITY_TYPES = [
    { id: 'KUNJUNGAN_MITRA', label: 'Kunjungan mitra' },
    { id: 'KUNJUNGAN_KAMPUS', label: 'Kunjungan ke kampus' },
    { id: 'PELAKSANAAN_PROGRAM', label: 'Pelaksanaan program' },
    { id: 'RAPAT_KOORDINASI', label: 'Rapat koordinasi' },
    { id: 'MONITORING_EVALUASI', label: 'Monitoring & evaluasi' },
];

/** ASUMSI: mode pelaksanaan diambil dari isi tabel desain. */
export const ACTIVITY_MODES = [
    { id: 'LURING', label: 'Luring' },
    { id: 'DARING', label: 'Daring' },
    { id: 'HYBRID', label: 'Hybrid' },
];

export const ACTIVITY_STATUSES = [
    { id: 'TERVERIFIKASI', label: 'Terverifikasi' },
    { id: 'MENUNGGU', label: 'Menunggu' },
    { id: 'PERLU_BUKTI', label: 'Perlu bukti' },
];

const labelOf = (items, id) => items.find((item) => item.id === id)?.label ?? id;
export const activityTypeLabel = (id) => labelOf(ACTIVITY_TYPES, id);
export const activityStatusLabel = (id) => labelOf(ACTIVITY_STATUSES, id);

/** Kegiatan tanpa berkas selalu "Perlu bukti" dan belum dapat diverifikasi (teks desain 747:2755). */
export const activityStatus = (activity) => (activity.files === 0 ? 'PERLU_BUKTI' : activity.verified ? 'TERVERIFIKASI' : 'MENUNGGU');

/** Baris kedua kolom "Kegiatan & lokasi": "Kampus IT Del · Luring", "Daring · Zoom", "Hybrid · Zoom & IT Del". */
export function activityPlace({ mode, location }) {
    const label = labelOf(ACTIVITY_MODES, mode);
    return (mode === 'LURING' ? [location, label] : [label, location]).join(' · ');
}

export const activityParties = ({ ownParties, partnerParties }) => [...ownParties, ...partnerParties].join(' · ');

/** Saring daftar: `search` dicocokkan ke judul, lokasi, dan pihak terlibat; `type`/`status` = ALL atau id. */
export function filterActivities(activities, { search = '', type = 'ALL', status = 'ALL' }) {
    const words = search.trim().toLowerCase();

    return activities.filter(
        (activity) =>
            (type === 'ALL' || activity.type === type) &&
            (status === 'ALL' || activityStatus(activity) === status) &&
            (!words || `${activity.title} ${activity.location} ${activityParties(activity)}`.toLowerCase().includes(words)),
    );
}
