import Icon from '../icons/Icon';

/**
 * Tombol kembali "‹" di kiri judul halaman. Figma tidak konsisten (sebagian frame punya, sebagian tidak);
 * atas permintaan user (3 Des 2026) semua halaman naskah Modul B memakainya dengan bentuk yang sama.
 * Daftar → Beranda; Detail/Catat/Lanjutkan Draf/Impor → Daftar.
 */
export default function BackLink({ href, label, className = '' }) {
    return (
        <a
            href={href}
            aria-label={label}
            title={label}
            className={`inline-flex size-7 shrink-0 items-center justify-center rounded-control-sm text-fg hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link ${className}`}
        >
            <Icon name="chevronBack" size={18} />
        </a>
    );
}
