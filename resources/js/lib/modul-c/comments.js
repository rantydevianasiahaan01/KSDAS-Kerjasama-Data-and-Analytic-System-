/** Batas panjang komentar bawaan; nilai asli dikirim BE (`maxLength`, NaskahCommentService::MAX_LENGTH). */
export const DEFAULT_MAX_COMMENT_LENGTH = 2000;

/**
 * Status di BE (tabel comments) → label desain "Riwayat Komentar" (Figma versi gelap).
 * DIBACA = sudah ditindaklanjuti admin (catatan migrasi add_status_to_comments_table).
 */
export const COMMENT_STATUS = {
    BARU: { label: 'Menunggu tinjauan', tone: 'event' },
    DIBACA: { label: 'Ditindaklanjuti', tone: 'valid' },
};

export const statusOf = (status) => COMMENT_STATUS[status] ?? { label: status, tone: 'inactive' };

const TIME_ZONE = 'Asia/Jakarta';

/** "12 Nov 2026 · 09.12" (WIB), seperti desain. */
export function formatCommentTime(value) {
    if (!value) return '';
    const date = new Date(value);
    const day = new Intl.DateTimeFormat('id-ID', { timeZone: TIME_ZONE, day: 'numeric', month: 'short', year: 'numeric' }).format(date);
    const time = new Intl.DateTimeFormat('id-ID', { timeZone: TIME_ZONE, hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).format(date);
    return `${day} · ${time}`;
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
