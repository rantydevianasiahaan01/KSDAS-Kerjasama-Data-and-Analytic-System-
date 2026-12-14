import { layoutByRole } from './layout';

/**
 * Isi Pusat Panduan & SOP (admin.pdf hlm. 14–16), satu entri per tab peran.
 * Teks mendukung **tebal** dan *miring*; email otomatis menjadi tautan.
 * Baris isi: string | { bullet } | { success } | { danger } | { grid: [{ title, caption }] } | { formula: { expr, notes } }
 * `href` pintasan relatif terhadap awalan peran ('/admin' atau '').
 */
const flowSteps = (captions, iaTitle = 'Kegiatan Nyata (IA)') => [
    { title: 'MoU Induk (Payung)', caption: captions[0] },
    { title: 'PKS Turunan', caption: captions[1] },
    { title: iaTitle, caption: captions[2] },
    { title: 'Evaluasi SPMI / AMI', caption: captions[3] },
];

export const tabs = [
    {
        id: 'staf',
        label: 'Staf & Operator UKS',
        title: 'Pusat Panduan & SOP Tata Kelola Kerjasama',
        subtitle: 'Dokumentasi operasional terstandardisasi untuk menjamin validitas audit dan akreditasi IT Del.',
        download: { label: 'Unduh SOP Staf (.pdf)', filename: 'SOP-Staf-Operator-UKS.pdf' },
        flowLabel: 'Hierarki & alur siklus hidup naskah kerjasama IT Del:',
        flow: flowSteps(['Tingkat Institut • Sah Rektor', 'Fakultas/Prodi • Sah Dekan', 'Magang, Riset, Kuliah • Kaprodi', 'Basis MoU Unik >= 45% (IKU 6)']),
        flowHighlight: { 1: 'info', 2: 'info', 4: 'success' },
        main: {
            icon: 'plus',
            title: 'Tata Kelola & SOP Penginputan Naskah',
            subtitle: 'Pedoman 4 langkah kerja terstandarisasi untuk menjamin validitas audit.',
            markers: 'letters',
            steps: [
                {
                    title: 'Pilih Menu "Naskah" > Tombol "+ Tambah Naskah"',
                    body: ['Buka modul Naskah pada sidebar, lalu tekan tombol biru di pojok kanan atas.', 'Sistem otomatis menampilkan form modal entri naskah baru.'],
                },
                {
                    title: 'Lengkapi 5 Kolom Wajib Integritas Sistem (Anti-Draft)',
                    body: [
                        'Semua naskah wajib memenuhi 5 atribut dasar untuk berstatus "Tervalidasi":',
                        {
                            grid: [
                                { title: '1. Nama Mitra Resmi', caption: '(Hindari singkatan/alias liar)' },
                                { title: '2. Jenis Dokumen', caption: '(Pilih MoU, PKS, atau IA)' },
                                { title: '3. Judul Dokumen', caption: '(Sesuai naskah fisik bertanda tangan)' },
                                { title: '4. Tanggal Mulai & Masa Berlaku', caption: '(Dasar perhitungan status otomatis)' },
                                { title: '5. Lingkup Fakultas / Prodi Terlibat', caption: '(Menentukan hak akses Dekan/Kaprodi)' },
                            ],
                        },
                    ],
                },
                {
                    title: 'Tautkan Relasi Hierarki Induk-Turunan (Tree)',
                    body: [
                        'Jika dokumen bertipe PKS, wajib memilih MoU induk mitra yang bersangkutan.',
                        'Jika bertipe IA, pilih PKS yang menaunginya. Sistem otomatis mencegah relasi melingkar (siklik).',
                    ],
                },
                {
                    title: 'Unggah Berkas PDF Asli Bertanda Tangan',
                    body: [
                        'Batas ukuran berkas maks. 10MB per dokumen. Format wajib file .pdf dengan cap basah/sah.',
                        { success: 'Berkas otomatis diamankan dengan standar enkripsi AES-256-GCM pada MinIO Storage.' },
                    ],
                },
                {
                    title: 'Alternatif: Impor Massal via Excel (.xlsx)',
                    body: [
                        'Untuk arsip naskah lama di atas 10 dokumen, gunakan fitur Impor Excel resmi.',
                        'Maksimal 1.000 baris per batch. Baris yang belum memiliki PDF otomatis disimpan sebagai Draft.',
                    ],
                },
            ],
            shortcuts: {
                title: 'Aksi pintas cepat operator (Efficiency of Use):',
                actions: [
                    { label: '→ Buka Form Tambah Naskah', href: '/mou' },
                    { label: 'Masuk ke Menu Impor Excel', href: '/mou' },
                ],
                note: 'Klik tombol di atas untuk langsung membuka formulir penginputan naskah baru tanpa navigasi manual.',
            },
        },
        side: [
            {
                kind: 'templates',
                icon: 'fileText',
                title: 'Template Naskah Resmi IT Del',
                subtitle: 'Format baku yang disahkan Biro Kemitraan & Hukum.',
                items: [
                    { code: 'MoU', tone: 'navy', title: 'Template Nota Kesepahaman', caption: 'Tingkat Rektorat • Format .docx & .pdf (124 KB)', file: 'Template-Nota-Kesepahaman-MoU.pdf' },
                    { code: 'PKS', tone: 'blue', title: 'Template Perjanjian Kerja Sama', caption: 'Fakultas / Program Studi • .docx (148 KB)', file: 'Template-Perjanjian-Kerja-Sama-PKS.pdf' },
                    { code: 'IA', tone: 'sky', title: 'Template Implementation Arrangement', caption: 'Pelaksanaan Kegiatan Riil • .docx (98 KB)', file: 'Template-Implementation-Arrangement-IA.pdf' },
                    { code: 'XLS', tone: 'green', title: 'Template Impor Massal Excel', caption: 'Format baku 5 kolom wajib • .xlsx (45 KB)', file: 'Template-Impor-Massal-Naskah.csv' },
                ],
                footnote: '*Format template diperbarui berkala sesuai keputusan Rektorat IT Del 2026.',
            },
            {
                kind: 'tips',
                icon: 'alertTriangle',
                title: 'Pencegahan Galat & Bantuan Operator',
                subtitle: 'Prinsip IMK: Menghindari duplikasi & kesalahan entri.',
                items: [
                    { title: '1. Pencegahan Duplikasi Nama Mitra:', body: ['Gunakan nama badan hukum resmi (misal: "PT Telkom Indonesia", bukan "Telkom").'] },
                    {
                        title: '2. Penentuan Status Naskah Otomatis:',
                        body: ['Status Aktif, Akan Berakhir (H-30), dan Nonaktif dihitung dari tanggal. Operator tidak perlu menekan tombol manual untuk mengubah status.'],
                    },
                ],
                contact: {
                    title: 'Butuh Asistensi Penomoran Dokumen / Legalitas?',
                    lines: ['Hubungi Unit Kerja Sama (UKS) IT Del: Gedung Rektorat Lt. 2', '**Email: kerjasama@del.ac.id | Telepon: (0632) 331234 Ext: 104**'],
                },
            },
        ],
    },
    {
        id: 'akademik',
        label: 'Dekan & Kaprodi (Unit Akademik)',
        title: 'Panduan Dekan & Kaprodi (Fakultas & Program Studi)',
        subtitle: 'SOP otorisasi data prodi (RBAC), unduh berkas sah PKS/IA, tindak lanjut MoU pasif, dan borang akreditasi.',
        roleChip: { label: 'Peran: Dekan & Kaprodi (Unit Akademik)', tone: 'info' },
        download: { label: 'Unduh SOP Akademik (.pdf)', filename: 'SOP-Dekan-Kaprodi.pdf' },
        flowLabel: 'Lingkup akademik fakultas & program studi (Tahap 2 & 3):',
        flow: flowSteps(['Tingkat Institut • Sah Rektor', 'Wewenang Sah Dekan FITE', 'Kegiatan Riil • Sah Kaprodi', 'Pelaporan Kinerja Prodi'], 'Implementation Arrangement'),
        flowHighlight: { 2: 'info', 3: 'info' },
        main: {
            icon: 'checkSquare',
            title: 'Panduan Akses & Tata Kelola Naskah Akademik',
            subtitle: 'Otorisasi data, unduh berkas sah, dan penguatan kemitraan program studi.',
            markers: 'numbers',
            steps: [
                {
                    title: 'Otorisasi Data Berbasis Fakultas & Prodi (RBAC)',
                    body: [
                        'Sistem membatasi akses data secara ketat demi kerahasiaan institusi:',
                        { bullet: 'Dekan melihat seluruh naskah PKS & IA di bawah Fakultasnya (FITE).' },
                        { bullet: 'Kaprodi melihat naskah MoU, PKS, dan IA yang melibatkan prodinya sendiri.' },
                    ],
                },
                {
                    title: 'Membuka & Mengunduh Berkas PDF Resmi PKS & IA',
                    body: [
                        'Dekan dan Kaprodi memiliki hak penuh untuk mengunduh naskah resmi.',
                        { success: 'Klik tombol "Unduh PDF" pada tabel naskah untuk mendapatkan tautan aman (15 menit).' },
                        { bullet: 'Berkas dijamin keasliannya dan telah diverifikasi oleh Biro Kemitraan.' },
                    ],
                },
                {
                    title: 'Menindaklanjuti MoU Pasif agar Menjadi PKS/IA Aktif',
                    body: [
                        'Kampus memiliki sejumlah MoU institusi yang belum memiliki kegiatan nyata.',
                        { bullet: 'Cek daftar "MoU Belum Ditindaklanjuti" pada modul Analisis.' },
                        { bullet: 'Kaprodi dapat mengajukan inisiasi PKS Magang/Riset kepada mitra tersebut.' },
                    ],
                },
                {
                    title: 'Ekspor Data Rekapitulasi untuk Borang Akreditasi',
                    body: ['Gunakan fitur ekspor data naskah prodi ke format Excel (.xlsx).', 'Format hasil ekspor telah dinormalisasi sesuai standar borang LAM-INFOKOM & BAN-PT.'],
                },
            ],
            shortcuts: {
                title: 'Pintasan navigasi khusus akademik:',
                actions: [
                    { label: 'Buka Daftar Naskah Prodi', href: '/pks' },
                    { label: 'Cek MoU Belum Ditindaklanjuti', href: '/analisis' },
                ],
                extra: {
                    title: 'Butuh Pengesahan Naskah Baru?',
                    lines: [
                        '1. Siapkan draf naskah PKS/IA dengan template resmi IT Del.',
                        '2. Ajukan draf ke Biro Kemitraan via email untuk proses paraf hukum sebelum tanda tangan.',
                        '**Kontak Bagian Hukum: humas@del.ac.id / Gedung Rektorat Lt. 2**',
                    ],
                },
            },
        },
        side: [
            {
                kind: 'faq',
                icon: 'helpCircle',
                title: 'Tanya Jawab Otorisasi & Hak Akses',
                subtitle: 'Jawaban atas pertanyaan umum pimpinan akademik.',
                items: [
                    {
                        title: 'Q: Mengapa Dosen dilarang mengunduh berkas PDF?',
                        body: [
                            'A: Sesuai klausul kepatuhan hukum IT Del (NFR-SEC), dokumen PKS dan IA memuat data finansial & rahasia dagang mitra. Dosen hanya diberikan hak melihat judul & masa berlaku (*metadata only*).',
                            { danger: 'Dosen mengunduh langsung akan mendapat pesan HTTP 403 Forbidden.' },
                        ],
                    },
                    {
                        title: 'Q: Mengapa Kaprodi tidak melihat naskah prodi lain?',
                        body: [
                            'A: Sistem menerapkan prinsip pemisahan wewenang (*least privilege*). Kaprodi S1 Informatika hanya mengelola dokumen prodinya sendiri, sedangkan Dekan Fakultas membawahi seluruh prodi di bawah FITE.',
                        ],
                    },
                    {
                        title: 'Q: Bagaimana cara memperpanjang PKS yang kedaluwarsa?',
                        body: [
                            'A: Perpanjangan naskah dilakukan oleh Staf Biro Kemitraan dengan membuat dokumen baru bertipe "Perpanjangan". Naskah lama otomatis diarsipkan ke folder Riwayat (*History*) sebagai data historis audit.',
                        ],
                    },
                    {
                        title: 'Q: Apa perbedaan wewenang sah Dekan vs Kaprodi?',
                        body: [
                            { bullet: 'PKS (Perjanjian Kerja Sama): Ditandatangani oleh Dekan Fakultas.' },
                            { bullet: 'IA (Implementation Arrangement): Ditandatangani oleh Kaprodi sebagai penanggung jawab operasional kegiatan kemitraan.' },
                        ],
                    },
                ],
                contact: {
                    title: 'Layanan Bantuan Khusus Unit Akademik',
                    lines: [
                        'Untuk permohonan reset akun, pembukaan hak akses, atau asistensi legalitas draf naskah kerja sama internasional:',
                        '**Biro Kemitraan & Kerja Sama (WR 3):**',
                        'Gedung Rektorat Lt. 2 • Email: biro.kerjasama@del.ac.id',
                        'Telepon Kampus: (0632) 331234 • Ext. 104',
                    ],
                },
            },
        ],
    },
    {
        id: 'eksekutif',
        label: 'Rektor, WR3 & Auditor SPMI/AMI',
        title: 'Panduan Eksekutif, Pimpinan & Auditor Mutu',
        subtitle: 'SOP evaluasi SPMI/AMI, formula IKU 6 berbasis MoU unik, reminder H-30, dan sertifikasi digital.',
        roleChip: { label: 'Peran: Rektor, WR3 & Auditor (SPMI/AMI)', tone: 'success' },
        download: { label: 'Unduh SOP Audit (.pdf)', filename: 'SOP-Audit-Eksekutif.pdf' },
        flowLabel: 'Lingkup audit mutu & kebijakan eksekutif Rektorat (Tahap 1 & 4):',
        flow: flowSteps(['Pengesahan Rektor IT Del', 'Fakultas / Program Studi', 'Pelaksanaan Kemitraan', 'Ambang Batas >= 45% (Memenuhi)']),
        flowHighlight: { 1: 'info', 4: 'success' },
        main: {
            icon: 'trendingUp',
            iconTone: 'success',
            title: 'SOP Audit Mutu Kerjasama & Formula IKU 6',
            subtitle: 'Standar evaluasi ketercapaian SPMI, rumus transparansi, dan digital signature.',
            markers: 'numbers',
            steps: [
                {
                    title: 'Formula Perhitungan SPMI / AMI (Basis MoU Unik)',
                    body: [
                        'Formula resmi yang telah disahkan Rektorat untuk evaluasi mutu kemitraan:',
                        {
                            formula: {
                                expr: 'Capaian SPMI (%) = ( Jumlah MoU Unik Ditindaklanjuti PKS/IA / Total MoU Unik ) × 100%',
                                notes: ['Target Minimum IT Del: >= 45% (Sesuai IKU 6 Kemendikbudristek)', '**Status Riil: 64.3% (Memenuhi)**'],
                            },
                        },
                    ],
                },
                {
                    title: 'Mengapa Dihitung dari Basis MoU Unik (Anti-Redundansi)?',
                    body: [
                        'Jika dihitung dari total berkas (misal 1 MoU punya 10 PKS), angka kinerja dapat tergelembungkan secara semu. Dengan basis mitra unik, auditor mengetahui secara presisi berapa persen institusi mitra yang benar-benar aktif berkolaborasi dengan IT Del.',
                    ],
                },
                {
                    title: 'Peringatan Masa Berlaku Naskah H-30 (Cron Scheduler)',
                    body: [
                        'Background cron job otomatis memeriksa seluruh naskah aktif setiap hari pukul 06:00.',
                        { bullet: 'Naskah yang akan berakhir dalam <= 30 hari otomatis berstatus "Akan Berakhir".' },
                        { bullet: 'Notifikasi peringatan dikirimkan ke pimpinan untuk rencana perpanjangan.' },
                    ],
                },
                {
                    title: 'Pencetakan Laporan Resmi A4 & Tanda Tangan Digital',
                    body: [
                        'Auditor dapat mengunduh berkas Laporan Kinerja Kemitraan standar A4 lengkap dengan kop surat resmi IT Del, visualisasi grafik batang, dan signature kriptografi HMAC-SHA256.',
                    ],
                },
            ],
            shortcuts: {
                title: 'Aksi pintas audit & eksekutif:',
                actions: [
                    { label: 'Buka Dasbor Evaluasi AMI', href: '/analisis', userHref: '/spmi-ami' },
                    { label: 'Cetak Laporan Audit Resmi A4', report: true },
                ],
                result: 'Hasil Audit Terakhir: SIKLUS EVALUASI 2026/2027 DINYATAKAN LENGKAP & SAH',
            },
        },
        side: [
            {
                kind: 'params',
                icon: 'alertTriangle',
                iconTone: 'success',
                title: 'Parameter Mutu SPMI / AMI IT Del',
                subtitle: 'Dasar hukum SPMI Dikti & Standar Mutu Del.',
                items: [
                    { title: '1. Rasio Keterlaksanaan MoU:', body: ['Ambang batas nasional IKU 6 adalah 45%.', { success: 'IT Del mencapai 64.3% (Predikat: Sangat Memenuhi).' }] },
                    { title: '2. Pembagian Dokumen Naskah:', body: ['Total 72 naskah: 28 MoU (39%), 30 PKS (42%), 14 IA (19%).'] },
                    { title: '3. Persebaran Wilayah Kemitraan:', body: ['Nasional (42 dokumen), Lokal (20 dokumen), Internasional (10 dokumen).'] },
                    { title: '4. Bidang Kemitraan Terbesar:', body: ['Industri & BUMN (35 dokumen), Pendidikan (25 dokumen), Pemerintahan (12).'] },
                    { title: '5. Snapshot Bulanan Berkala:', body: ['Angka rekap bulanan disimpan permanen setiap tanggal 1 jam 01:00.'] },
                ],
                footnote: '*Data disinkronkan langsung dari database audit terpusat.',
            },
            {
                kind: 'faq',
                icon: 'shield',
                title: 'Integritas Audit Trail & Keamanan',
                subtitle: 'Jaminan keaslian data terhadap ancaman manipulasi.',
                items: [
                    {
                        title: 'Q: Apakah log audit bisa dimodifikasi oleh admin?',
                        body: [
                            'A: Tidak bisa. Sistem menggunakan struktur Append-Only dengan rantai hash kriptografi (HMAC-SHA256). Setiap perubahan paksa akan merusak',
                            { danger: 'hash chain dan langsung memicu alarm integritas sistem.' },
                        ],
                    },
                    {
                        title: 'Q: Bagaimana auditor menelusuri asal nilai (Drill-Down)?',
                        body: [
                            'A: Dari persentase 64.3%, auditor dapat mengklik angka tersebut untuk membuka tabel 28 MoU unik, dan mengklik baris tabel untuk membuka berkas sumber asli PDF PKS/IA terkait.',
                        ],
                    },
                    {
                        title: 'Q: Siapa yang berhak menandatangani naskah?',
                        body: [{ bullet: 'Rektor: MoU Institusi • WR 3: Verifikasi & Review' }, { bullet: 'Dekan: PKS Fakultas • Kaprodi: Implementation Arrangement' }],
                    },
                ],
                contact: { lines: ['**Lembaga Penjaminan Mutu (LPM) IT Del: lpm@del.ac.id**'] },
            },
        ],
    },
];

export default {
    layoutByRole,
    tabs,
};
