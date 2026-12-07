/**
 * Sidebar khusus halaman Modul B (Figma KSDAS, halaman MODUL B 118:32361;
 * admin mis. 150:1143, user mis. 150:13753). Modul lain tetap memakai `navigation.js`.
 *
 * Hanya menu Naskah Kerja Sama (MoU, PKS, IA) yang punya tautan. Menu lain
 * ditampilkan sebagai nama saja (tanpa `href`) karena isinya bukan bagian Modul B.
 */
const icon = (src, size = 27) => ({ mask: src, width: size, height: size });

const beranda = { label: 'Beranda', icon: icon('/images/ksdas/nav-home.png') };
const naskah = icon('/images/ksdas/nav-naskah.png');

const naskahItems = (prefix) => [
    { label: 'MoU', href: `${prefix}/mou`, icon: naskah },
    { label: 'PKS', href: `${prefix}/pks`, icon: naskah },
    { label: 'IA', href: `${prefix}/ia`, icon: naskah },
];

const analisisMutu = { title: 'Analisis & Mutu', items: [{ label: 'Analisis', icon: icon('/images/ksdas/nav-analisis.png') }] };
const informasiDokumen = {
    title: 'Informasi & Dokumen',
    items: [
        { label: 'Struktur Organisasi', icon: icon('/images/ksdas/nav-struktur.png') },
        { label: 'Panduan & SOP', icon: icon('/images/ksdas/nav-panduan.png'), small: true },
    ],
};

export const navigationModulB = {
    admin: [
        { items: [beranda] },
        { title: 'Naskah Kerjasama', items: naskahItems('/admin') },
        analisisMutu,
        informasiDokumen,
        {
            // Figma menulis "Adminsitrasi" (salah ketik), diperbaiki di sini.
            title: 'Administrasi',
            items: [
                { label: 'Hak Akses', icon: icon('/images/ksdas/nav-hak-akses.png', 28) },
                { label: 'Riwayat', icon: { vector: 'history', size: 27 } },
            ],
        },
    ],
    user: [{ items: [beranda] }, { title: 'Naskah Kerja Sama', items: naskahItems('') }, analisisMutu, informasiDokumen],
};
