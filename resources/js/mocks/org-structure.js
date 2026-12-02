import { layoutByRole } from './layout';

/**
 * Struktur organisasi (frame #13), disusun per level bagan (1 = Pimpinan … 4 = Fakultas/Prodi).
 * Teks mengikuti Figma apa adanya (I-5: "WAKIL REKTOR 1" muncul dua kali di Figma).
 * `description`: potongan teks; `strong: true` = tebal.
 */
const auditDescription = [
    {
        text: 'Menjalankan audit berkala terhadap seluruh naskah kemitraan, memantau siklus PPEPP, mendeteksi kesenjangan relasi (MoU tanpa PKS), dan memastikan pemenuhan standar SN Dikti / Kemdiktisaintek.',
    },
];

export default {
    layoutByRole,
    subtitle: 'Bagan Struktur Organisasi & Pejabat Pimpinan IT Del (2025–2026)',
    period: { start: 2025, end: 2029 },
    levels: [
        {
            level: 1,
            nodes: [{ id: 1, title: 'REKTOR INSTITUT TEKNOLOGI DEL', name: 'Prof.Dr. Arnaldo Marulitua Sinaga, S.T., M.InfoTech.' }],
        },
        {
            level: 2,
            nodes: [
                {
                    id: 2,
                    title: 'WAKIL REKTOR 1',
                    subtitle: 'Akademik & Kemahasiswaan',
                    name: 'Good Fried Panggabean, S.T., M.T., Ph.D.',
                    description: [{ text: 'Mengkoordinasikan implementasi kurikulum kerja sama, program Merdeka Belajar Kampus Merdeka (MBKM), magang bersertifikat, dan pertukaran mahasiswa.' }],
                },
                {
                    id: 3,
                    title: 'WAKIL REKTOR 2',
                    subtitle: 'Keuangan & Sumber Daya',
                    name: 'Dr.Lisbeth Marianna Simajuntak',
                    description: [{ text: 'Mengelola tata kelola anggaran naskah kerja sama, sarana dan prasarana laboratorium bersama mitra industri, serta sumber daya manusia pendukung.' }],
                },
                {
                    id: 4,
                    title: 'WAKIL REKTOR 1',
                    subtitle: 'Kemitraan & Inovasi',
                    name: 'Dr. Ellyas Alga Nainggolan, S.TP., M.Sc., Ph.D.',
                    description: [
                        { text: 'Pimpinan Pembina Biro Kerja Sama:', strong: true },
                        { text: ' Membawahi Bagian Kerja Sama dan Kemitraan (UKS), memimpin negosiasi kemitraan strategis, hilirisasi inovasi, kewirausahaan, serta bertanggung jawab terhadap ketercapaian ' },
                        { text: 'IKU 6 Kemdiktisaintek', strong: true },
                        { text: '.' },
                    ],
                },
            ],
        },
        {
            level: 3,
            nodes: [
                { id: 5, title: 'UNIT PENJAMINAN MUTU', subtitle: 'Penyelenggara SPMI & Auditor Mutu Internal (AMI)', name: 'Satuan Penjaminan Mutu (SPM)', description: auditDescription },
                { id: 6, title: 'UNIT PELAKSANA KEMITRAAN', subtitle: 'Pusat Riset Bersama & PKM Kemitraan', name: 'Lembaga Penelitian & Pengabdian (LPPM)', description: auditDescription },
                { id: 7, title: 'UNIT PELAKSANA KEMITRAAN', subtitle: 'Unit Pelaksana Operasional Naskah', name: 'Bagian Kerja Sama dan Kemitraan (UKS)', description: auditDescription },
            ],
        },
        {
            level: 4,
            nodes: [
                {
                    id: 8,
                    title: 'FAKULTAS',
                    name: 'Fakultas Informatika dan Teknik Elektro (FITE)',
                    dean: 'Indra Hartarto Tambunan, Ph.D.',
                    programs: [
                        { id: 1, name: 'S1 Informatika' },
                        { id: 2, name: 'S1 Sistem Informasi' },
                        { id: 3, name: 'S1 Teknik Elektro' },
                    ],
                },
                {
                    id: 9,
                    title: 'FAKULTAS',
                    name: 'Fakultas Teknik Industri (FTI)',
                    dean: 'Dr. Fitriani Tupa Ronauli Silalahi, S.Si., M.Si.',
                    programs: [
                        { id: 4, name: 'S1 Manajemen Rekayasa' },
                        { id: 5, name: 'S1 Teknik Metalurgi' },
                    ],
                },
                {
                    id: 10,
                    title: 'FAKULTAS',
                    name: 'Fakultas Bioteknologi (FB)',
                    dean: 'Dr. Merry Meryam Martgrita, S.Si., M.Si.',
                    programs: [
                        { id: 6, name: 'S1 Teknik Bioproses' },
                        { id: 7, name: 'S1 Bioteknologi' },
                    ],
                },
                {
                    id: 11,
                    title: 'FAKULTAS',
                    name: 'Fakultas Vokasi (FV)',
                    dean: 'Riyanthi Angrainy Sianturi, S.Sos., M.Ds.',
                    programs: [
                        { id: 8, name: 'D4 Teknologi Rekayasa Perangkat Lunak' },
                        { id: 9, name: 'D3 Teknologi Informasi' },
                        { id: 10, name: 'D3 Teknologi Komputer' },
                    ],
                },
            ],
        },
    ],
    legend: [
        { level: 1, label: 'Pimpinan (Yayasan & Rektor)' },
        { level: 2, label: 'Wakil Rektor' },
        { level: 3, label: 'Unit & Fakultas' },
        { level: 4, label: 'Program Studi' },
    ],
};
