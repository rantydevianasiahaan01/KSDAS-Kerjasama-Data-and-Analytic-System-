import { daysUntil } from '../../../lib/format';

/** Batas "Akan berakhir" (Figma: "Akan berakhir ≤ 30 hari"). */
export const EXPIRING_DAYS = 30;

/** Label jenis naskah. */
export const TYPE_META = {
    mou: { code: 'MoU', title: 'Memorandum of Understanding (MoU)' },
    pks: { code: 'PKS', title: 'Perjanjian Kerja Sama (PKS)' },
    ia: { code: 'IA', title: 'Implementation Arrangement (IA)' },
};

/**
 * Status tampilan dan kelas badge/chip-nya. Warna dipetakan ke token bersama (K-7 opsi b);
 * yang tidak punya padanan memakai variabel --modul-b-* (resources/css/modul-b.css).
 */
export const STATUS_META = {
    aktif: { label: 'Aktif', filterLabel: 'Aktif', tone: 'bg-badge-active-bg text-badge-active-fg' },
    'akan-berakhir': { label: 'Akan berakhir', filterLabel: `Akan berakhir ≤ ${EXPIRING_DAYS} hari`, tone: 'bg-warning-soft text-(--modul-b-warning-fg)' },
    nonaktif: { label: 'Nonaktif', filterLabel: 'Nonaktif', tone: 'bg-(--modul-b-nonaktif-bg) text-(--modul-b-nonaktif-fg)' },
    draft: { label: 'Draft', filterLabel: 'Draft', tone: 'bg-(--modul-b-draft-bg) text-(--modul-b-draft-fg)' },
};

export const STATUS_ORDER = ['aktif', 'akan-berakhir', 'nonaktif', 'draft'];

/** True bila `value` bisa dibaca sebagai tanggal (mis. bukan 'TA 2526-1' atau '15/02/2026' dari Excel). */
export function isValidDate(value) {
    if (!value) return false;
    const date = value instanceof Date ? value : new Date(value);
    return !Number.isNaN(date.getTime());
}

/**
 * Nama mitra kandidat relasi cocok dengan `partnerName`. Kandidat dari API (FrontendDataService::loadRelationCandidates)
 * belum membawa `partnerName`; yang tidak diketahui mitranya tetap ditampilkan agar daftar tidak kosong.
 */
export function matchesPartner(candidate, partnerName) {
    const wanted = (partnerName ?? '').trim().toLowerCase();
    if (!wanted) return false;
    if (candidate.partnerName == null) return true;
    return candidate.partnerName.trim().toLowerCase() === wanted;
}

/** Status turunan dari data (bukan disimpan): Draft → Nonaktif (lewat endDate) → Akan berakhir (≤ 30 hari) → Aktif. */
export function statusOf(item, asOf) {
    if (item.isDraft) return 'draft';
    if (!isValidDate(item.endDate)) return 'aktif'; // "Berlaku s.d." boleh kosong (tidak wajib di Figma)
    const left = daysUntil(item.endDate, asOf ? new Date(asOf) : new Date());
    if (left < 0) return 'nonaktif';
    if (left <= EXPIRING_DAYS) return 'akan-berakhir';
    return 'aktif';
}

/** Sisa hari sampai `date` dihitung dari `asOf` (mis. masa akses Akreditator: "tersisa 51 hari"). */
export function daysUntilDate(date, asOf) {
    if (!isValidDate(date)) return null;
    return daysUntil(date, isValidDate(asOf) ? new Date(asOf) : new Date());
}

export function daysLeft(item, asOf) {
    if (!isValidDate(item.endDate)) return null;
    return daysUntil(item.endDate, isValidDate(asOf) ? new Date(asOf) : new Date());
}

const shortDate = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'Asia/Jakarta' });

/** "8 Des 2026". Nilai yang bukan tanggal valid dikembalikan apa adanya (tidak melempar RangeError). */
export function formatShortDate(value) {
    if (!value) return '—';
    if (!isValidDate(value)) return String(value);
    return shortDate.format(new Date(value)).replace('.', '');
}

export function yearOf(value) {
    if (!value) return null;
    return new Date(value).getFullYear(); // tanggal tidak valid → NaN (tidak melempar; perbandingan filter bernilai false)
}

/** Filter kosong. */
export const EMPTY_FILTERS = { statuses: [], startYear: '', endYear: '', derivatives: [], fakultasIds: [], prodiId: '', fields: [], origins: [] };

/** Jumlah pilihan aktif (Figma: "Terapkan (3)" = 2 status + 1 fakultas). */
export function countFilters(filters) {
    return (
        filters.statuses.length +
        (filters.startYear ? 1 : 0) +
        (filters.endYear ? 1 : 0) +
        filters.derivatives.length +
        filters.fakultasIds.length +
        (filters.prodiId ? 1 : 0) +
        filters.fields.length +
        filters.origins.length
    );
}

/** Pilihan "Turunan dokumen" (MoU, Figma 2001:1573). */
export const DERIVATIVE_OPTIONS = [
    { id: 'pks', label: 'Sudah diteruskan ke PKS', test: (item) => item.derivatives.pks > 0 },
    { id: 'ia', label: 'Sudah diteruskan ke IA', test: (item) => item.derivatives.ia > 0 },
    { id: 'none', label: 'Belum punya turunan', test: (item) => item.derivatives.pks === 0 && item.derivatives.ia === 0 },
];

/** Pilihan "Relasi dokumen" (PKS, Figma 2001:5820). */
export const PKS_RELATION_OPTIONS = [
    { id: 'has-mou', label: 'Memiliki MoU', test: (item) => Boolean(item.parentId) },
    { id: 'no-mou', label: 'Tanpa MoU', test: (item) => !item.parentId },
    { id: 'ia', label: 'Sudah diteruskan ke IA', test: (item) => item.derivatives.ia > 0 },
    { id: 'no-ia', label: 'Belum punya IA', test: (item) => item.derivatives.ia === 0 },
];

/** Pilihan "Induk dokumen" (IA, Figma 2001:9827). */
export const IA_PARENT_OPTIONS = [
    { id: 'parent-pks', label: 'Induk PKS', test: (item) => Boolean(item.parentId) && item.parentType === 'pks' },
    { id: 'parent-mou', label: 'Induk MoU langsung', test: (item) => Boolean(item.parentId) && item.parentType === 'mou' },
    { id: 'no-parent', label: 'Belum ditautkan', test: (item) => !item.parentId },
];

/** Judul dan pilihan seksi relasi di panel filter per jenis naskah. */
export function relationFilterFor(type) {
    if (type === 'pks') return { title: 'Relasi dokumen', label: 'Relasi', options: PKS_RELATION_OPTIONS };
    if (type === 'ia') return { title: 'Induk dokumen', label: 'Induk', options: IA_PARENT_OPTIONS };
    return { title: 'Turunan dokumen', label: 'Turunan', options: DERIVATIVE_OPTIONS };
}

/** Teks kolom Induk: "MoU Doc-15", "PKS Doc-6", atau "Tanpa MoU" (PKS) / "Belum ditautkan" (IA). */
export function parentText(item) {
    if (item.parentId) return `${TYPE_META[item.parentType ?? 'mou'].code} ${item.parentId}`;
    return item.type === 'ia' ? 'Belum ditautkan' : 'Tanpa MoU';
}

/** Keterangan menu "Lihat pohon relasi" (Figma: MoU "MoU → PKS → IA", PKS "MoU induk → PKS → IA", IA "MoU → PKS induk → IA"). */
export const RELATION_TREE_HINT = { mou: 'MoU → PKS → IA', pks: 'MoU → PKS → IA', ia: 'MoU → PKS induk → IA' };

/** "s.d. 20 Okt 2029", "s.d. selesai penelitian" (teks asli Excel, IA 2001:8797), atau "s.d. —". */
export function endLabel(item) {
    if (item.endDate) return `s.d. ${formatShortDate(item.endDate)}`;
    return `s.d. ${item.endDateText ?? '—'}`;
}

/** ID semu untuk chip "Institusi" di filter User (Figma 2001:14484). */
export const INSTITUTION_ID = 'institusi';

/**
 * Cocokkan satu naskah dengan filter panel.
 * Admin: naskah tingkat institusi selalu ikut tampil di filter fakultas/prodi ("MoU tingkat institusi ikut tampil").
 * User (`institutionChip`): naskah institusi hanya tampil bila chip "Institusi" dipilih.
 */
export function matchesFilters(item, filters, asOf, { institutionChip = false } = {}) {
    if (filters.statuses.length && !filters.statuses.includes(statusOf(item, asOf))) return false;
    if (filters.startYear && item.endDate && yearOf(item.endDate) < Number(filters.startYear)) return false;
    if (filters.endYear && item.startDate && yearOf(item.startDate) > Number(filters.endYear)) return false;
    if (filters.derivatives.length && !relationFilterFor(item.type).options.filter((option) => filters.derivatives.includes(option.id)).some((option) => option.test(item))) return false;
    if (filters.fakultasIds.length) {
        const institutionOk = item.scope.institutionLevel && (!institutionChip || filters.fakultasIds.includes(INSTITUTION_ID));
        if (!institutionOk && !item.scope.fakultasIds.some((id) => filters.fakultasIds.includes(id))) return false;
    }
    if (filters.prodiId && !item.scope.institutionLevel && !item.scope.prodiIds.includes(filters.prodiId)) return false;
    if (filters.fields.length && !filters.fields.includes(item.partner.field)) return false;
    if (filters.origins.length && !filters.origins.includes(item.partner.origin)) return false;
    return true;
}

/** Cari di ID, nomor dokumen, judul, dan nama mitra (placeholder Figma: "Cari nomor, judul, atau mitra MoU"). */
export function matchesQuery(item, query) {
    const q = query.trim().toLowerCase();
    if (!q) return true;
    return [item.id, item.documentNumber ?? '', item.title ?? '', item.partner.name ?? ''].some((value) => value.toLowerCase().includes(q));
}
