/**
 * Sidebar khusus halaman Modul B (Figma KSDAS, halaman MODUL B 118:32361;
 * admin mis. 150:1143, user mis. 150:13753). Modul lain tetap memakai `navigation.js`.
 *
 * Hanya menu Naskah Kerja Sama (MoU, PKS, IA) yang punya tautan. Menu lain
 * ditampilkan sebagai nama saja (tanpa `href`) karena isinya bukan bagian Modul B.
 */
// Ikon SVG yang sama dengan `navigation.js` (Sidebar hanya mendukung `vector` / `ui`, bukan mask PNG).
const beranda = { label: 'Beranda', icon: { vector: 'home', size: 22 } };
const naskah = { vector: 'navNaskah', size: 22 };

const naskahItems = (prefix) => [
    { label: 'MoU', href: `${prefix}/mou`, icon: naskah },
    { label: 'PKS', href: `${prefix}/pks`, icon: naskah },
    { label: 'IA', href: `${prefix}/ia`, icon: naskah },
];

const analisisMutu = { title: 'Analisis & Mutu', items: [{ label: 'Analisis', icon: { vector: 'navAnalisis', size: 22 } }] };
const informasiDokumen = {
    title: 'Informasi & Dokumen',
    items: [
        { label: 'Struktur Organisasi', icon: { vector: 'orgChart', size: 22 } },
        { label: 'Panduan & SOP', icon: { ui: 'compass', size: 22 } },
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
                { label: 'Hak Akses', icon: { vector: 'navHakAkses', size: 23 } },
                { label: 'Riwayat', icon: { vector: 'history', size: 24 } },
            ],
        },
    ],
    user: [{ items: [beranda] }, { title: 'Naskah Kerja Sama', items: naskahItems('') }, analisisMutu, informasiDokumen],
};
