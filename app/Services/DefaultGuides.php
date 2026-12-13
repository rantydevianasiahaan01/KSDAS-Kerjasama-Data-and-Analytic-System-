<?php

namespace App\Services;

/**
 * Panduan bawaan Panduan & SOP (judul, ringkasan, dan sasaran dari desain 12/2026).
 * Urutan = urutan tampil. Hanya mengisi tabel yang masih kosong; setelah itu admin yang mengelola.
 */
final class DefaultGuides
{
    /** @return list<array{audience: string, title: string, summary: string, steps: list<string>}> */
    public static function all(): array
    {
        return [
            [
                'audience' => 'admin',
                'title' => 'SOP Pencatatan, Unggah Massal & Impor Excel Naskah (2026)',
                'summary' => 'Langkah input MoU, PKS, IA, 5 data wajib, impor Excel, dan status Draft.',
                'steps' => [
                    'Pilih menu MoU, PKS, atau IA lalu klik + Tambah Naskah (atau Impor Excel untuk banyak naskah sekaligus).',
                    'Isi 5 data wajib: nama mitra, jenis naskah, judul, tanggal dokumen, dan fakultas/prodi.',
                    'Hubungkan PKS ke MoU induk (bila ada) dan IA ke PKS terkait agar hierarki naskah lengkap.',
                    'Unggah PDF bertanda tangan sebagai versi final; data belum lengkap otomatis tersimpan sebagai Draft.',
                ],
            ],
            [
                'audience' => 'admin',
                'title' => 'SOP Pencatatan Kegiatan Kerja Sama & Bukti Dukung (IA)',
                'summary' => 'Prosedur catat magang, riset, kunjungan, serta unggah bukti untuk AMI.',
                'steps' => [
                    'Pastikan naskah IA kegiatan sudah tercatat dan terhubung ke naskah induknya.',
                    'Buka halaman Bukti Manfaat lalu tambahkan kegiatan: pilih IA, tanggal, dan jenis manfaat.',
                    'Tuliskan uraian singkat kegiatan dan hasilnya.',
                    'Unggah laporan PDF atau tautan bukti agar kegiatan dapat dipakai pada perhitungan AMI.',
                ],
            ],
            [
                'audience' => 'admin',
                'title' => 'SOP Pengingat H-30 & Tindak Lanjut Komentar Kaprodi',
                'summary' => 'Prosedur tangani naskah mendekati berakhir dan balas laporan koreksi.',
                'steps' => [
                    'Periksa lonceng notifikasi untuk naskah yang berakhir dalam 30 hari dan komentar baru.',
                    'Untuk naskah yang akan berakhir, hubungi unit terkait dan siapkan perpanjangan bila kerja sama dilanjutkan.',
                    'Untuk laporan koreksi, buka naskahnya, periksa data yang dilaporkan, lalu perbaiki bila memang keliru.',
                    'Tandai komentar sudah ditindaklanjuti dari lonceng agar pelapor menerima pemberitahuan.',
                ],
            ],
            [
                'audience' => 'admin',
                'title' => 'SOP Pengelolaan Hak Akses, Riwayat & Backup Data',
                'summary' => 'Panduan atur masa jabatan akun, pantau audit log, dan cadangkan data.',
                'steps' => [
                    'Buka menu Hak Akses untuk menambah pengguna SDI, lalu tentukan peran, cakupan data, dan masa jabatan.',
                    'Nonaktifkan akses pengguna yang masa jabatannya sudah berakhir.',
                    'Pantau perubahan data pada menu Riwayat secara berkala.',
                    'Koordinasikan pencadangan data rutin dengan pengelola server.',
                ],
            ],
            [
                'audience' => 'admin',
                'title' => 'SOP Pembaruan Struktur Organisasi & Riwayat Pejabat',
                'summary' => 'Prosedur kelola unit kerja dan catat periode pejabat penandatangan.',
                'steps' => [
                    'Buka menu Struktur Organisasi dan pilih periode yang akan diperbarui.',
                    'Perbarui nama pejabat atau unit kerja sesuai surat keputusan yang berlaku.',
                    'Catat pejabat penandatangan beserta tanggal mulai dan berakhir jabatannya.',
                    'Periksa kembali bagan sebelum meninggalkan halaman.',
                ],
            ],
            [
                'audience' => 'umum',
                'title' => 'SOP Pengajuan Kerja Sama Baru & Perpanjangan (MoU, PKS, IA)',
                'summary' => 'Alur pengajuan ke Biro Kerja Sama, syarat berkas, dan penandatanganan.',
                'steps' => [
                    'Unit pengusul menyiapkan draf naskah dan profil singkat mitra.',
                    'Ajukan draf ke Biro Kerja Sama untuk diperiksa kelengkapan dan kesesuaiannya.',
                    'Perbaiki draf sesuai masukan hingga disetujui untuk ditandatangani.',
                    'Setelah ditandatangani kedua pihak, Biro Kerja Sama mencatat naskah ke sistem.',
                ],
            ],
            [
                'audience' => 'umum',
                'title' => 'Panduan Masuk Sistem & Mengenal Halaman Beranda',
                'summary' => 'Cara masuk dengan akun IT Del dan membaca ringkasan naskah di Beranda.',
                'steps' => [
                    'Buka halaman masuk lalu pilih Masuk dengan akun SDI.',
                    'Setelah berhasil masuk, halaman Beranda menampilkan ringkasan naskah kerja sama.',
                    'Gunakan menu di sisi kiri untuk membuka MoU, PKS, IA, Analisis, dan Panduan & SOP.',
                    'Klik lonceng di kanan atas untuk melihat pemberitahuan terbaru.',
                ],
            ],
            [
                'audience' => 'umum',
                'title' => 'Panduan Mencari & Menyaring Naskah Kerja Sama',
                'summary' => 'Cara cari naskah berdasarkan mitra, tahun, jenis naskah, dan fakultas/prodi.',
                'steps' => [
                    'Buka menu MoU, PKS, atau IA sesuai jenis naskah yang dicari.',
                    'Ketik nama mitra atau judul pada kotak pencarian.',
                    'Persempit hasil dengan filter tahun, status, atau fakultas/prodi.',
                    'Klik judul naskah untuk melihat ringkasannya.',
                ],
            ],
            [
                'audience' => 'umum',
                'title' => 'Panduan Memahami Hubungan MoU, PKS & IA',
                'summary' => 'Penjelasan alur MoU sebagai payung, PKS turunannya, dan IA sebagai bukti kegiatan.',
                'steps' => [
                    'MoU adalah payung kerja sama tingkat institut dengan mitra.',
                    'PKS merinci kerja sama pada tingkat fakultas atau program studi.',
                    'IA mencatat kegiatan nyata, misalnya magang, riset, atau kuliah tamu.',
                    'Buka detail naskah untuk melihat naskah induk dan turunannya.',
                ],
            ],
            [
                'audience' => 'dekan_kaprodi',
                'title' => 'Panduan Melihat & Mengunduh Naskah (MoU, PKS, IA)',
                'summary' => 'Ketentuan akses MoU (hanya lihat) serta cara melihat dan mengunduh PDF PKS dan IA sesuai unit Anda.',
                'steps' => [
                    'Buka menu MoU, PKS, atau IA pada bilah navigasi kiri sesuai jenis naskah yang dicari.',
                    'Gunakan kotak pencarian atau filter tahun dan unit kerja untuk menemukan naskah terkait.',
                    'Untuk MoU, klik judul naskah untuk melihat ringkasan dan masa berlaku (akses hanya lihat).',
                    'Untuk PKS dan IA milik fakultas/prodi Anda, klik tombol Unduh PDF pada halaman detail.',
                ],
            ],
            [
                'audience' => 'kaprodi',
                'title' => 'Cara Melaporkan Ketidaksesuaian Data Naskah',
                'summary' => 'Langkah Kaprodi mengirim laporan koreksi pada detail naskah dan memantau balasan dari Admin Biro.',
                'steps' => [
                    'Buka halaman detail naskah MoU, PKS, atau IA yang datanya belum sesuai.',
                    'Gulir ke bagian Komentar Ketidaksesuaian lalu klik tombol Kirim Laporan Koreksi.',
                    'Tuliskan bagian yang perlu diperbaiki secara jelas (misal tanggal, nama mitra, atau unit).',
                    'Pantau notifikasi lonceng di kanan atas saat Admin Biro sudah menanggapi laporan Anda.',
                ],
            ],
        ];
    }
}
