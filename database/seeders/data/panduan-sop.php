<?php

/*
 * Panduan & SOP awal (PanduanSOP_Admin&User.pdf). `file` = berkas di
 * database/seeders/files/panduan-sop, null bila panduan tidak punya lampiran.
 */
return [
    [
        'title' => 'SOP Pencatatan, Unggah Massal & Impor Excel Naskah (2026)',
        'audience' => 'admin_biro',
        'summary' => 'Langkah input MoU, PKS, IA, 5 data wajib, impor Excel, dan status Draft.',
        'steps' => [
            'Pilih menu MoU, PKS, atau IA lalu klik + Tambah Naskah (atau Impor Excel untuk unggah massal).',
            'Isi 5 data wajib: nama mitra, jenis naskah, judul, tanggal dokumen, dan fakultas/prodi.',
            'Hubungkan PKS ke MoU induk (bila ada) dan IA ke PKS terkait agar hierarki naskah lengkap.',
            'Unggah PDF bertanda tangan sebagai versi final; data belum lengkap otomatis berstatus Draft.',
        ],
        'updated_at' => '2026-12-01 10:00:00',
        'file' => 'SOP_Pencatatan_Naskah_2026.pdf',
    ],
    [
        'title' => 'Panduan Masuk Sistem & Mengenal Halaman Beranda',
        'audience' => 'umum',
        'summary' => 'Cara masuk dengan akun IT Del dan membaca ringkasan naskah di Beranda.',
        'steps' => [
            'Buka halaman masuk KSDAS lalu pilih Masuk dengan akun SDI.',
            'Masukkan username dan kata sandi akun IT Del Anda.',
            'Baca ringkasan jumlah naskah dan naskah yang mendekati berakhir di Beranda.',
            'Gunakan bilah navigasi kiri untuk membuka MoU, PKS, IA, dan menu lainnya.',
        ],
        'updated_at' => '2026-12-01 09:00:00',
        'file' => 'Panduan_Masuk_Sistem_Beranda.pdf',
    ],
    [
        'title' => 'SOP Pencatatan Kegiatan Kerja Sama & Bukti Dukung (IA)',
        'audience' => 'admin_biro',
        'summary' => 'Prosedur catat magang, riset, kunjungan, serta unggah bukti untuk AMI.',
        'steps' => [
            'Buka menu IA lalu pilih naskah yang menaungi kegiatan.',
            'Catat jenis kegiatan (magang, riset, atau kunjungan), tanggal, dan unit pelaksana.',
            'Unggah bukti dukung seperti laporan, daftar hadir, atau dokumentasi kegiatan.',
            'Periksa kembali kelengkapan bukti sebelum dipakai untuk AMI.',
        ],
        'updated_at' => '2026-11-30 09:00:00',
        'file' => 'SOP_Pencatatan_Kegiatan_IA.pdf',
    ],
    [
        'title' => 'Panduan Mencari & Menyaring Naskah Kerja Sama',
        'audience' => 'umum',
        'summary' => 'Cara cari naskah berdasarkan mitra, tahun, jenis naskah, dan fakultas/prodi.',
        'steps' => [
            'Buka menu MoU, PKS, atau IA sesuai jenis naskah yang dicari.',
            'Ketik nama mitra atau judul naskah pada kotak pencarian.',
            'Persempit hasil dengan filter tahun dan fakultas/prodi.',
            'Klik judul naskah untuk melihat ringkasan dan masa berlakunya.',
        ],
        'updated_at' => '2026-11-29 09:00:00',
        'file' => null,
    ],
    [
        'title' => 'SOP Pengingat H-30 & Tindak Lanjut Komentar Kaprodi',
        'audience' => 'admin_biro',
        'summary' => 'Prosedur tangani naskah mendekati berakhir dan balas laporan koreksi.',
        'steps' => [
            'Periksa notifikasi lonceng untuk naskah yang berakhir dalam 30 hari.',
            'Hubungi unit terkait untuk memastikan naskah diperpanjang atau diakhiri.',
            'Buka komentar Kaprodi pada detail naskah lalu klik Tindak Lanjuti.',
            'Pilih keputusan dan tulis balasan agar Kaprodi menerima notifikasi.',
        ],
        'updated_at' => '2026-11-28 09:00:00',
        'file' => 'SOP_Pengingat_H30_Komentar.pdf',
    ],
    [
        'title' => 'Panduan Memahami Hubungan MoU, PKS & IA',
        'audience' => 'umum',
        'summary' => 'Penjelasan alur MoU sebagai payung, PKS turunannya, dan IA sebagai bukti kegiatan.',
        'steps' => [
            'MoU adalah naskah payung tingkat institut yang berlaku 5 tahun.',
            'PKS adalah turunan MoU pada tingkat fakultas atau program studi.',
            'IA mencatat kegiatan nyata seperti magang, riset, atau kuliah tamu.',
            'Lihat naskah induk pada halaman detail untuk menelusuri hubungannya.',
        ],
        'updated_at' => '2026-11-27 09:00:00',
        'file' => 'Panduan_Hubungan_MoU_PKS_IA.pdf',
    ],
    [
        'title' => 'SOP Pengelolaan Hak Akses, Riwayat & Backup Data',
        'audience' => 'admin_biro',
        'summary' => 'Panduan atur masa jabatan akun, pantau audit log, dan cadangkan data.',
        'steps' => [
            'Buka menu Hak Akses untuk menambah akun atau memperbarui peran dan masa jabatan.',
            'Nonaktifkan akun pejabat yang masa jabatannya sudah berakhir.',
            'Pantau perubahan data melalui menu Riwayat.',
            'Cadangkan data secara berkala sesuai jadwal Biro Kerja Sama.',
        ],
        'updated_at' => '2026-11-26 09:00:00',
        'file' => 'SOP_Hak_Akses_Riwayat_Backup.pdf',
    ],
    [
        'title' => 'SOP Pembaruan Struktur Organisasi & Riwayat Pejabat',
        'audience' => 'admin_biro',
        'summary' => 'Prosedur kelola unit kerja dan catat periode pejabat penandatangan.',
        'steps' => [
            'Buka menu Struktur Organisasi lalu pilih unit kerja yang akan diperbarui.',
            'Ubah nama pejabat dan keterangan unit sesuai surat keputusan terbaru.',
            'Catat periode pejabat penandatangan pada riwayat pejabat.',
            'Periksa kembali bagan sebelum meninggalkan halaman.',
        ],
        'updated_at' => '2026-11-25 09:00:00',
        'file' => 'SOP_Struktur_Organisasi_Pejabat.pdf',
    ],
    [
        'title' => 'SOP Pengajuan Kerja Sama Baru & Perpanjangan (MoU, PKS, IA)',
        'audience' => 'umum',
        'summary' => 'Alur pengajuan ke Biro Kerja Sama, syarat berkas, dan penandatangan.',
        'steps' => [
            'Siapkan draf naskah dan profil singkat mitra.',
            'Kirim pengajuan ke Biro Kerja Sama untuk diperiksa kelengkapannya.',
            'Perbaiki draf sesuai catatan sampai dinyatakan siap ditandatangani.',
            'MoU ditandatangani Rektor, PKS oleh Dekan, dan IA oleh Kaprodi.',
        ],
        'updated_at' => '2026-11-24 09:00:00',
        'file' => 'SOP_Pengajuan_Kerja_Sama.pdf',
    ],
    [
        'title' => 'Panduan Melihat & Mengunduh Naskah (MoU, PKS, IA)',
        'audience' => 'dekan_kaprodi',
        'summary' => 'Ketentuan MoU hanya-lihat serta cara unduh PDF PKS/IA sesuai unit.',
        'steps' => [
            'Buka menu MoU, PKS, atau IA pada bilah navigasi kiri sesuai jenis naskah yang dicari.',
            'Gunakan kotak pencarian atau filter tahun dan unit kerja untuk menemukan naskah terkait.',
            'Untuk MoU, klik judul naskah untuk melihat ringkasan dan masa berlaku (akses hanya lihat).',
            'Untuk PKS dan IA milik fakultas/prodi Anda, klik tombol Unduh PDF pada halaman detail.',
        ],
        'updated_at' => '2026-11-23 09:00:00',
        'file' => 'Panduan_Akses_Naskah_MoU_PKS_IA.pdf',
    ],
    [
        'title' => 'Cara Melaporkan Ketidaksesuaian Data Naskah',
        'audience' => 'kaprodi',
        'summary' => 'Langkah Kaprodi kirim koreksi pada detail naskah dan pantau balasan.',
        'steps' => [
            'Buka halaman detail naskah MoU, PKS, atau IA yang datanya belum sesuai.',
            'Gulir ke bagian Komentar Ketidaksesuaian lalu klik tombol Kirim Laporan Koreksi.',
            'Tuliskan bagian yang perlu diperbaiki secara jelas (misal tanggal, nama mitra, atau unit).',
            'Pantau notifikasi lonceng di kanan atas saat Admin Biro sudah menanggapi laporan Anda.',
        ],
        'updated_at' => '2026-11-22 09:00:00',
        'file' => null,
    ],
];
