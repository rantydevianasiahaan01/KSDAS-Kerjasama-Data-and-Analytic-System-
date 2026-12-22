/**
 * Warna lencana (badge) hijau komponen Modul C (Tercapai, Aktif, Naik, MBKM, "+1 / prodi", carry-over aktif).
 *
 * BUG-C-006: teks badge-valid-fg (#15803d) di atas badge-active-bg (#e3f4ea) hanya 4,39:1, di bawah WCAG AA 4,5:1 untuk
 * teks 11,5 px. Mode terang memakai token success (#166534, 6,25:1). Mode gelap tetap badge-valid-fg (#7ddeae di atas
 * #163d31, 7,41:1). Token global tidak diubah karena dipakai modul lain.
 */
export const GREEN_BADGE = 'bg-badge-active-bg text-success dark:text-badge-valid-fg';
