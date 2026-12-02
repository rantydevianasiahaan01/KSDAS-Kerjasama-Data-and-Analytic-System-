import { daysUntil } from '../format';

/** Batas "akan berakhir" mengikuti kartu Beranda: ≤ 30 hari. */
const EXPIRING_DAYS = 30;

/** Pilihan dropdown "tanpa filter". */
export const ALL = 'Semua';

const TYPES = ['LoI', 'MoU', 'MoA', 'PKS', 'CA', 'IA'];
/** Jenis pada desain Figma; selalu tampil walau 0. Jenis lain tampil bila ada datanya. */
const MAIN_TYPES = ['MoU', 'PKS', 'IA'];

const STATUSES = ['active', 'expiring', 'expired'];

const startYear = (document) => Number(document.startDate.slice(0, 4));

function yearRange(documents) {
    if (documents.length === 0) return [];
    const years = documents.map(startYear);
    const first = Math.min(...years);
    return Array.from({ length: Math.max(...years) - first + 1 }, (_, index) => first + index);
}

/** Filter awal/kosong: semua jenis, semua tahun. `programIds` kosong = semua prodi sesuai otorisasi. */
export function emptyFilter(programIds = []) {
    return { programIds, type: ALL, year: ALL };
}

export function typeOptions(documents) {
    return [ALL, ...TYPES.filter((type) => MAIN_TYPES.includes(type) || documents.some((document) => document.type === type))];
}

export function yearOptions(documents) {
    return [ALL, ...yearRange(documents).map(String)];
}

/** Status saling lepas. Tanpa tanggal berakhir = tanpa batas waktu (aktif). */
export function documentStatus(document, now = new Date()) {
    if (!document.endDate) return 'active';
    const days = daysUntil(document.endDate, now);
    if (days < 0) return 'expired';
    return days <= EXPIRING_DAYS ? 'expiring' : 'active';
}

/**
 * Ringkasan naskah sesuai filter (US-1.1). `programIds` kosong = semua prodi; tahun = tahun mulai berlaku.
 * `documents`: [{ id, type, startDate: 'YYYY-MM-DD', endDate: 'YYYY-MM-DD'|null, programIds: uuid[] }],
 * bentuk NaskahAnalyticsService::documents() di BE (field lain diabaikan). Aturan hitung di BE harus sama.
 * Naskah lintas prodi masuk bila salah satu prodinya terpilih, dan dihitung satu kali
 * di total gabungan. Rentang tahun memakai seluruh data agar sumbu tetap saat filter berubah.
 */
export function summarizeDocuments(documents, { programIds, type, year }, now = new Date()) {
    const selected = documents.filter(
        (document) =>
            (programIds.length === 0 || document.programIds.some((id) => programIds.includes(id))) &&
            (type === ALL || document.type === type) &&
            (year === ALL || startYear(document) === Number(year)),
    );
    const countBy = (key, id) => selected.filter((document) => key(document) === id).length;

    return {
        total: selected.length,
        ...Object.fromEntries(STATUSES.map((id) => [id, countBy((document) => documentStatus(document, now), id)])),
        byType: TYPES.map((id) => ({ id, label: id, value: countBy((document) => document.type, id) })).filter((item) => item.value > 0 || MAIN_TYPES.includes(item.id)),
        byYear: yearRange(documents).map((id) => ({ id, label: String(id), value: countBy(startYear, id) })),
    };
}
