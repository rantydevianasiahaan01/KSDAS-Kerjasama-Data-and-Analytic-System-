/** Batas panjang komentar bawaan; nilai asli dikirim BE (`maxLength`, NaskahCommentService::MAX_LENGTH). */
export const DEFAULT_MAX_COMMENT_LENGTH = 2000;

/**
 * Status di BE (tabel comments, arahan PM 08/12) → label & warna pil. Label resmi dikirim BE (`statusLabel` per komentar /
 * prop `statusLabels`); label di sini hanya cadangan. MENUNGGU = Badge/Menunggu (Figma KSDAS 1:4988: #fff1d6/#9a6200 →
 * warning-soft/warning-icon). ASUMSI: warna DIBACA (biru) & DITINDAKLANJUTI (hijau) belum ada di desain.
 */
export const COMMENT_STATUS = {
    MENUNGGU: { label: 'Menunggu Konfirmasi', className: 'bg-warning-soft text-warning-icon' },
    DIBACA: { label: 'Dibaca', className: 'bg-badge-event-bg text-badge-event-fg' },
    DITINDAKLANJUTI: { label: 'Sudah Ditindaklanjuti', className: 'bg-badge-active-bg text-badge-active-fg' },
};

/** Label & warna pil. `label` = label dari BE (bila ada) yang mengalahkan label cadangan. */
export function statusOf(status, label = null) {
    const known = COMMENT_STATUS[status];
    return {
        label: label || known?.label || status,
        className: known?.className ?? 'bg-progress-track text-fg-subtle',
    };
}

/**
 * Pilihan dropdown dari BE (`jenisOptions`, `bagianOptions`) → `[{ value, label }]`.
 * Menerima daftar teks (`['Lainnya']`) atau objek (`[{ value, label }]`); entri kosong/rusak dibuang.
 */
export function toOptions(list) {
    if (!Array.isArray(list)) return [];
    return list
        .map((item) => {
            if (typeof item === 'string') return { value: item, label: item };
            if (item && typeof item === 'object' && item.value != null) return { value: String(item.value), label: String(item.label ?? item.value) };
            return null;
        })
        .filter((item) => item && item.value !== '');
}

/** Label untuk nilai tersimpan (chip jenis/bagian); nilai yang tidak dikenal ditampilkan apa adanya. */
export function optionLabel(options, value) {
    if (value == null || value === '') return '';
    return options.find((option) => option.value === String(value))?.label ?? String(value);
}

/** Jenis naskah yang boleh dikomentari (BE NaskahCommentService::COMMENTABLE_TYPES) → label tampilan. */
const DOCUMENT_TYPE_LABELS = { mou: 'MoU', pks: 'PKS', ia: 'IA' };

/**
 * Label jenis naskah halaman tempat panel dipasang: 'pks' / 'PKS' → 'PKS'. Panel dipakai di halaman daftar MoU, PKS, dan IA
 * (Figma "User PKS Daftar Dekan": "Naskah PKS"; MoU & IA sama, konfirmasi Cahaya 08/12). Nilai lain → '' (teks umum).
 */
export function documentTypeLabel(type) {
    if (typeof type !== 'string') return '';
    return DOCUMENT_TYPE_LABELS[type.trim().toLowerCase()] ?? '';
}

/** Label pilihan naskah di form: "Doc-7 · PKS · Judul · Mitra" (desain: "Doc-07 · Program magang … · PT Telkom"). */
export const documentOptionLabel = (document) => `Doc-${document.id} · ${document.type} · ${document.title} · ${document.partner}`;

const TIME_ZONE = 'Asia/Jakarta';

/** "12 Nov 2026 · 09.12" (WIB), seperti desain. */
export function formatCommentTime(value) {
    if (!value) return '';
    const date = new Date(value);
    const day = new Intl.DateTimeFormat('id-ID', { timeZone: TIME_ZONE, day: 'numeric', month: 'short', year: 'numeric' }).format(date);
    const time = new Intl.DateTimeFormat('id-ID', { timeZone: TIME_ZONE, hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).format(date);
    return `${day} · ${time}`;
}

/** "Dilaporkan 1 Des 2026, 08.40" (Figma KSDAS 1:4996), WIB. */
export function formatReportedTime(value) {
    if (!value) return '';
    const date = new Date(value);
    const day = new Intl.DateTimeFormat('id-ID', { timeZone: TIME_ZONE, day: 'numeric', month: 'short', year: 'numeric' }).format(date);
    const time = new Intl.DateTimeFormat('id-ID', { timeZone: TIME_ZONE, hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).format(date);
    return `Dilaporkan ${day}, ${time}`;
}

/** Panjang seperti mb_strlen di BE (emoji dihitung satu). */
export const textLength = (text) => [...text].length;

/** Pesan sama dengan NaskahCommentLivewire; null berarti valid. */
export function validateComment(content, maxLength = DEFAULT_MAX_COMMENT_LENGTH) {
    const text = content.trim();
    if (!text) return 'Komentar wajib diisi.';
    if (textLength(text) > maxLength) return `Komentar maksimal ${maxLength} karakter.`;
    return null;
}

/**
 * User hanya melihat komentar miliknya (desain: "Komentar yang Anda kirim untuk naskah ini"); admin melihat semua.
 * Terbaru di atas, seperti desain Riwayat Komentar.
 */
export function visibleComments(comments, { viewerId = null, isAdmin = false } = {}) {
    const shown = isAdmin ? comments : comments.filter((comment) => viewerId !== null && comment.author?.id === viewerId);
    return [...shown].sort((a, b) => (b.createdAt ?? '').localeCompare(a.createdAt ?? ''));
}
