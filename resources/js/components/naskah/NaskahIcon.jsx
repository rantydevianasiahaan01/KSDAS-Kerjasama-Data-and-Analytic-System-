/**
 * Ikon garis Modul B yang belum ada di components/icons (Adendum, Perpanjang, gembok, centang, silang, unduh, unggah).
 * Warna mengikuti currentColor. Ikon lain memakai Icon bersama (eye, edit, trash, kebab, filter, search).
 */
const paths = {
    filePlus: (
        <>
            <path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z" />
            <path d="M14 3v5h5M12 11v6M9 14h6" />
        </>
    ),
    refresh: (
        <>
            <path d="M20 11a8 8 0 0 0-14.5-4.5L4 8" />
            <path d="M4 3v5h5M4 13a8 8 0 0 0 14.5 4.5L20 16" />
            <path d="M20 21v-5h-5" />
        </>
    ),
    lock: (
        <>
            <rect x="5" y="11" width="14" height="10" rx="2" />
            <path d="M8 11V7a4 4 0 0 1 8 0v4" />
        </>
    ),
    check: <path d="M5 12.5l4.5 4.5L19 7.5" />,
    x: <path d="M6 6l12 12M18 6L6 18" />,
    chevronDown: <path d="M7 10l5 5 5-5" />,
    download: <path d="M12 4v11M7 10l5 5 5-5M5 20h14" />,
    upload: <path d="M12 16V5M7 10l5-5 5 5M5 20h14" />,
    message: <path d="M5 5h14a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H10l-4 3v-3H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1zM8 9h8M8 13h5" />,
};

export default function NaskahIcon({ name, size = 14, strokeWidth = 2, className = '' }) {
    return (
        <svg viewBox="0 0 24 24" width={size} height={size} fill="none" stroke="currentColor" strokeWidth={strokeWidth} strokeLinecap="round" strokeLinejoin="round" aria-hidden="true" className={`shrink-0 ${className}`}>
            {paths[name]}
        </svg>
    );
}
