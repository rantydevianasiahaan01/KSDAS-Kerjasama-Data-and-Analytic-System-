/**
 * Fakultas dan program studi Modul B (Figma 2001:2002). Teks Figma menyebut "9 prodi", tetapi PNG terbaru
 * menampilkan 10 (S1 Bioteknologi di FB) — mengikuti PNG (I-18, I-21).
 * USULAN, belum sesuai PDM (TASK-MODUL-B_KSDAS.md § 6.2, I-14, K-15).
 * @typedef {{ id: string, label: string }} Prodi
 * @typedef {{ id: string, code: string, name: string, prodi: Prodi[] }} Fakultas
 */

/** @type {Fakultas[]} */
export const fakultas = [
    {
        id: 'fv',
        code: 'FV',
        name: 'Fakultas Vokasi',
        prodi: [
            { id: 'd3-tk', label: 'D3 Teknologi Komputer' },
            { id: 'd3-ti', label: 'D3 Teknologi Informasi' },
            { id: 'd4-trpl', label: 'D4 Teknologi Rekayasa Perangkat Lunak' },
        ],
    },
    {
        id: 'fite',
        code: 'FITE',
        name: 'Fakultas Informatika dan Teknik Elektro',
        prodi: [
            { id: 's1-if', label: 'S1 Informatika' },
            { id: 's1-si', label: 'S1 Sistem Informasi' },
            { id: 's1-te', label: 'S1 Teknik Elektro' },
        ],
    },
    {
        id: 'fti',
        code: 'FTI',
        name: 'Fakultas Teknologi Industri',
        prodi: [
            { id: 's1-mr', label: 'S1 Manajemen Rekayasa' },
            { id: 's1-met', label: 'S1 Teknik Metalurgi' },
        ],
    },
    {
        id: 'fb',
        code: 'FB',
        name: 'Fakultas Bioteknologi',
        // PNG ekspor terbaru (2001-2002.png) menampilkan 2 prodi FB; metadata 11:04 hanya 1 (I-21).
        prodi: [
            { id: 's1-tb', label: 'S1 Teknik Bioproses' },
            { id: 's1-btk', label: 'S1 Bioteknologi' },
        ],
    },
];

/** Pilihan bidang dan asal mitra (selaras dengan Mitra::BIDANG_OPTIONS & ASAL_OPTIONS). */
export const bidangMitra = [
    { id: 'pendidikan', label: 'Pendidikan' },
    { id: 'industri', label: 'Industri' },
    { id: 'pemerintah', label: 'Pemerintah' },
    { id: 'lembaga', label: 'Lembaga' },
    { id: 'organisasi', label: 'Organisasi' },
    { id: 'yayasan', label: 'Yayasan' },
    { id: 'umkm', label: 'UMKM' },
    { id: 'lainnya', label: 'Lainnya' },
];

export const asalMitra = [
    { id: 'internasional', label: 'Internasional' },
    { id: 'nasional', label: 'Nasional' },
    { id: 'lokal', label: 'Lokal' },
];
