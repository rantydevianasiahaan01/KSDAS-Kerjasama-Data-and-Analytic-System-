import { daysUntil } from '../format';

/** Batas "akan berakhir" mengikuti kartu Beranda: ≤ 30 hari. */
const EXPIRING_DAYS = 30;

const TYPES = ['LoI', 'MoU', 'MoA', 'PKS', 'CA', 'IA'];
/** Jenis pada desain Figma; selalu tampil walau 0. Jenis lain tampil bila ada datanya. */
const MAIN_TYPES = ['MoU', 'PKS', 'IA'];

const STATUSES = [
    { id: 'active', label: 'Aktif' },
    { id: 'expiring', label: 'Akan berakhir' },
    { id: 'expired', label: 'Kedaluwarsa' },
];

const SCOPES = [
    { id: 'nasional', label: 'Nasional' },
    { id: 'lokal', label: 'Lokal' },
    { id: 'internasional', label: 'Internasional' },
];

/** Status saling lepas. Tanpa tanggal berakhir = tanpa batas waktu (aktif). */
export function documentStatus(document, now = new Date()) {
    if (!document.endDate) return 'active';
    const days = daysUntil(document.endDate, now);
    if (days < 0) return 'expired';
    return days <= EXPIRING_DAYS ? 'expiring' : 'active';
}

/**
 * Ringkasan naskah untuk prodi terpilih (US-1.1).
 * Naskah lintas prodi masuk bila salah satu prodinya terpilih, dan dihitung satu kali
 * di total gabungan. Rentang tahun memakai seluruh data agar sumbu tetap saat filter berubah.
 */
export function summarizeDocuments(documents, programIds, now = new Date()) {
    const selected = documents.filter((document) => document.programIds.some((id) => programIds.includes(id)));
    const countBy = (key, id) => selected.filter((document) => key(document) === id).length;

    const status = Object.fromEntries(STATUSES.map(({ id }) => [id, countBy((document) => documentStatus(document, now), id)]));
    const scopeByPartner = new Map(selected.map((document) => [document.partnerId, document.partnerScope]));
    const partnerScopes = [...scopeByPartner.values()];

    const startYear = (document) => Number(document.startDate.slice(0, 4));
    const allYears = documents.map(startYear);
    const firstYear = Math.min(...allYears);
    const years = documents.length ? Array.from({ length: Math.max(...allYears) - firstYear + 1 }, (_, index) => firstYear + index) : [];

    return {
        total: selected.length,
        ...status,
        byType: TYPES.map((type) => ({ id: type, label: type, value: countBy((document) => document.type, type) })).filter((item) => item.value > 0 || MAIN_TYPES.includes(item.id)),
        byStatus: STATUSES.map(({ id, label }) => ({ id, label, value: status[id] })),
        partnersByScope: SCOPES.map(({ id, label }) => ({ id, label, value: partnerScopes.filter((scope) => scope === id).length })),
        byYear: years.map((year) => ({ id: year, label: String(year), value: countBy(startYear, year) })),
    };
}
