/**
 * Menu sidebar per peran (dokumen admin.pdf hlm. 1). Grup tanpa `title` tampil tanpa judul.
 * icon: { vector: nama di icon-paths } | { mask: path PNG Icons8 dari Figma } | { ui: nama di UiIcon }.
 */
const naskahIcon = { mask: '/images/ksdas/nav-naskah.png', width: 24, height: 24 };
const analisisIcon = { mask: '/images/ksdas/nav-analisis.png', width: 24, height: 23 };
const berandaIcon = { vector: 'home', size: 22 };
const strukturIcon = { vector: 'orgChart', size: 22 };
const panduanIcon = { ui: 'compass', size: 22 };

export const navigation = {
    admin: [
        { items: [{ label: 'Beranda', href: '/admin/dashboard', icon: berandaIcon }] },
        {
            title: 'Naskah Kerjasama',
            items: [
                { label: 'MoU', href: '/admin/mou', icon: naskahIcon },
                { label: 'PKS', href: '/admin/pks', icon: naskahIcon },
                { label: 'IA', href: '/admin/ia', icon: naskahIcon },
            ],
        },
        { title: 'Analisis & Mutu', items: [{ label: 'Analisis', href: '/admin/analisis', icon: analisisIcon }] },
        {
            title: 'Informasi & Dokumen',
            items: [
                { label: 'Struktur Organisasi', href: '/admin/struktur-organisasi', icon: strukturIcon },
                { label: 'Panduan & SOP', href: '/admin/panduan-sop', icon: panduanIcon },
            ],
        },
        {
            title: 'Administrasi',
            items: [
                { label: 'Hak Akses', href: '/admin/hak-akses', icon: { mask: '/images/ksdas/nav-hak-akses.png', width: 23, height: 25 } },
                { label: 'Riwayat', href: '/admin/riwayat', icon: { vector: 'history', size: 24 } },
            ],
        },
    ],
    user: [
        { items: [{ label: 'Beranda', href: '/dashboard', icon: berandaIcon }] },
        {
            title: 'Naskah Kerjasama',
            items: [
                { label: 'MoU', href: '/mou', icon: naskahIcon },
                { label: 'PKS', href: '/pks', icon: naskahIcon },
                { label: 'IA', href: '/ia', icon: naskahIcon },
            ],
        },
        {
            title: 'Analisis & Mutu',
            items: [
                { label: 'Analisis', href: '/analisis', icon: analisisIcon },
                { label: 'SPMI & AMI', href: '/spmi-ami', icon: analisisIcon },
            ],
        },
        {
            title: 'Informasi & Dokumen',
            items: [
                { label: 'Struktur Organisasi', href: '/struktur-organisasi', icon: strukturIcon },
                { label: 'Panduan & SOP', href: '/panduan-sop', icon: panduanIcon },
            ],
        },
    ],
};

export const LOGOUT_HREF = '/auth/logout';

/** Beranda tiap peran, dipakai breadcrumb di header. */
export const HOME_HREF = { admin: '/admin/dashboard', user: '/dashboard' };
