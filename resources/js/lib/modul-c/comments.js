/** Batas panjang komentar bawaan; nilai asli dikirim BE (`maxLength`, NaskahCommentService::MAX_LENGTH). */
export const DEFAULT_MAX_COMMENT_LENGTH = 2000;

/**
 * Status di BE (tabel comments) → label & warna pil. BARU = "Menunggu" (Badge/Menunggu, Figma KSDAS 1:4988:
 * #fff1d6/#9a6200 → warning-soft/warning-icon). ASUMSI: DIBACA ditampilkan "Ditindaklanjuti" (hijau); status desain
 * Diproses/Selesai/Ditolak belum ada di BE.
 */
export const COMMENT_STATUS = {
    BARU: { label: 'Menunggu', className: 'bg-warning-soft text-warning-icon' },
    DIBACA: { label: 'Ditindaklanjuti', className: 'bg-badge-active-bg text-badge-active-fg' },
};

export const statusOf = (status) => COMMENT_STATUS[status] ?? { label: status, className: 'bg-progress-track text-fg-subtle' };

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
