/**
 * Tombol kembali "‹" di kiri judul halaman (Figma KSDAS halaman MODUL B, node "Back":
 * ikon Icons8 24×21, judul mulai 30px dari tepi kiri ikon → jarak 6px). Dipakai di semua
 * halaman naskah Modul B: Daftar Admin/User, Detail, Catat, Lanjutkan Draf, Impor.
 *
 * - `href` diisi: tautan biasa (Detail/Catat/Lanjutkan Draf/Impor → Daftar).
 * - `href` kosong: kembali ke halaman sebelumnya di riwayat browser (halaman Daftar;
 *   Beranda bukan bagian Modul B sehingga tidak punya tujuan tetap).
 */
export default function BackLink({ href, label = 'Kembali', className = '', onClick }) {
    const style = `inline-flex h-[21px] w-6 shrink-0 items-center justify-center rounded-[4px] hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link ${className}`;
    const icon = (
        <picture className="size-[21px]">
            <source type="image/avif" srcSet="/images/ksdas/back.avif" />
            <img src="/images/ksdas/back.png" alt="" width={21} height={21} decoding="async" className="size-[21px] object-contain dark:brightness-0 dark:invert" />
        </picture>
    );

    if (href) {
        return (
            <a href={href} aria-label={label} title={label} onClick={onClick} className={style}>
                {icon}
            </a>
        );
    }

    return (
        <button type="button" aria-label={label} title={label} onClick={() => window.history.back()} className={`cursor-pointer ${style}`}>
            {icon}
        </button>
    );
}
