/**
 * Menu sidebar (I-1: satu konfigurasi terlengkap per peran).
 * icon: { vector: nama di icon-paths } atau { mask: path PNG Icons8 dari Figma }.
 */
const naskahIcon = { mask: '/images/ksdas/nav-naskah.png', width: 27, height: 27 };
const analisisIcon = { mask: '/images/ksdas/nav-analisis.png', width: 27, height: 26 };
const strukturIcon = { mask: '/images/ksdas/nav-struktur.png', width: 25, height: 26 };

export const navigation = {
    admin: [
        { title: 'Umum', items: [{ label: 'Beranda', href: '/admin/dashboard', icon: { vector: 'home', size: 25 } }] },
        {
            title: 'Naskah Kerjasama',
            items: [
                { label: 'MoU', href: '/admin/mou', icon: naskahIcon },
                { label: 'PKS', href: '/admin/pks', icon: naskahIcon },
                { label: 'IA', href: '/admin/ia', icon: naskahIcon },
            ],
        },
        {
            title: 'Admin',
            items: [
                { label: 'Hak Akses', href: '/admin/hak-akses', icon: { mask: '/images/ksdas/nav-hak-akses.png', width: 26, height: 28 } },
                { label: 'Analisis', href: '/admin/analisis', icon: analisisIcon },
                { label: 'Struktur Organisasi & Dokumen', href: '/admin/struktur-organisasi', icon: strukturIcon, compact: true },
                { label: 'Riwayat', href: '/admin/riwayat', icon: { vector: 'history', size: 28 } },
            ],
        },
    ],
    user: [
        { title: 'Umum', items: [{ label: 'Beranda', href: '/dashboard', icon: { vector: 'home', size: 25 } }] },
        {
            title: 'Naskah Kerjasama',
            items: [
                { label: 'MoU', href: '/mou', icon: naskahIcon },
                { label: 'PKS', href: '/pks', icon: naskahIcon },
                { label: 'IA', href: '/ia', icon: naskahIcon },
            ],
        },
        {
            title: 'Analisis',
            items: [
                { label: 'Analisis', href: '/analisis', icon: analisisIcon },
                { label: 'SPMI & AMI', href: '/spmi-ami', icon: analisisIcon },
            ],
        },
        {
            // I-3: typo "Organiasi" di Figma diperbaiki.
            title: 'Struktur Organisasi & Dokumen',
            items: [{ label: 'Struktur Organisasi & Dokumen', href: '/struktur-organisasi', icon: strukturIcon, compact: true }],
        },
    ],
};

export const LOGOUT_HREF = '/auth/logout';
