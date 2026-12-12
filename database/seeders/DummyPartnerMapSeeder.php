<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DummyPartnerMapSeeder extends Seeder
{
    /**
     * Seed 5 dummy mitra nasional dan 5 dummy mitra global untuk peta sebaran.
     */
    public function run(): void
    {
        $partners = [
            // 5 Nasional (Indonesia)
            [
                'nama' => 'Institut Teknologi Bandung',
                'alamat' => 'Jl. Ganesa No. 10, Bandung, Jawa Barat',
                'bidang' => 'Pendidikan & Riset',
                'negara' => 'Indonesia',
                'latitude' => -6.8915000,
                'longitude' => 107.6107000,
                'naskah' => [
                    ['jenis' => 'MoU', 'nomor' => 'DUMMY/NAS/001/2025', 'judul' => 'Kerja Sama Riset Bersama & Pertukaran Akademik ITB', 'tgl_mulai' => '2025-01-15', 'tgl_berakhir' => '2028-01-15'],
                    ['jenis' => 'PKS', 'nomor' => 'DUMMY/NAS/002/2025', 'judul' => 'Implementasi Penelitian Kecerdasan Buatan Terapan', 'tgl_mulai' => '2025-03-01', 'tgl_berakhir' => '2027-03-01'],
                ],
            ],
            [
                'nama' => 'Universitas Gadjah Mada',
                'alamat' => 'Bulaksumur, Sleman, DI Yogyakarta',
                'bidang' => 'Pendidikan & Riset',
                'negara' => 'Indonesia',
                'latitude' => -7.7714000,
                'longitude' => 110.3775000,
                'naskah' => [
                    ['jenis' => 'MoU', 'nomor' => 'DUMMY/NAS/003/2025', 'judul' => 'Sinergi Tridharma Perguruan Tinggi UGM', 'tgl_mulai' => '2025-02-10', 'tgl_berakhir' => '2028-02-10'],
                ],
            ],
            [
                'nama' => 'Universitas Indonesia',
                'alamat' => 'Kampus UI Depok, Jawa Barat',
                'bidang' => 'Pendidikan Tinggi',
                'negara' => 'Indonesia',
                'latitude' => -6.3606000,
                'longitude' => 106.8272000,
                'naskah' => [
                    ['jenis' => 'PKS', 'nomor' => 'DUMMY/NAS/004/2025', 'judul' => 'Program Pertukaran Mahasiswa & Publikasi Bersama UI', 'tgl_mulai' => '2025-04-01', 'tgl_berakhir' => '2027-12-31'],
                ],
            ],
            [
                'nama' => 'Institut Teknologi Sepuluh Nopember',
                'alamat' => 'Kampus ITS Sukolilo, Surabaya, Jawa Timur',
                'bidang' => 'Teknologi & Rekayasa',
                'negara' => 'Indonesia',
                'latitude' => -7.2824000,
                'longitude' => 112.7949000,
                'naskah' => [
                    ['jenis' => 'IA', 'nomor' => 'DUMMY/NAS/005/2025', 'judul' => 'Pengembangan Sistem Analitik Kampus Cerdas ITS', 'tgl_mulai' => '2025-05-20', 'tgl_berakhir' => '2027-05-20'],
                ],
            ],
            [
                'nama' => 'Universitas Sumatera Utara',
                'alamat' => 'Jl. Dr. T. Mansur No. 9, Medan, Sumatera Utara',
                'bidang' => 'Pendidikan & Pengabdian',
                'negara' => 'Indonesia',
                'latitude' => 3.5625000,
                'longitude' => 98.6567000,
                'naskah' => [
                    ['jenis' => 'MoU', 'nomor' => 'DUMMY/NAS/006/2025', 'judul' => 'Kolaborasi Riset Regional Sumatera Utara', 'tgl_mulai' => '2025-06-01', 'tgl_berakhir' => '2028-06-01'],
                ],
            ],

            // 5 Global (Internasional)
            [
                'nama' => 'National University of Singapore',
                'alamat' => '21 Lower Kent Ridge Rd, Singapore',
                'bidang' => 'Pendidikan & Teknologi',
                'negara' => 'Singapura',
                'latitude' => 1.2966000,
                'longitude' => 103.7764000,
                'naskah' => [
                    ['jenis' => 'MoU', 'nomor' => 'DUMMY/GLB/001/2025', 'judul' => 'Joint Research & Visiting Lecturer Program NUS', 'tgl_mulai' => '2025-01-20', 'tgl_berakhir' => '2028-01-20'],
                    ['jenis' => 'PKS', 'nomor' => 'DUMMY/GLB/002/2025', 'judul' => 'ASEAN Data Science Academic Exchange', 'tgl_mulai' => '2025-03-15', 'tgl_berakhir' => '2027-09-15'],
                ],
            ],
            [
                'nama' => 'The University of Tokyo',
                'alamat' => '7-3-1 Hongo, Bunkyo-ku, Tokyo',
                'bidang' => 'Riset & Inovasi',
                'negara' => 'Jepang',
                'latitude' => 35.7127000,
                'longitude' => 139.7620000,
                'naskah' => [
                    ['jenis' => 'MoU', 'nomor' => 'DUMMY/GLB/003/2025', 'judul' => 'International Joint Symposium & Student Mobility', 'tgl_mulai' => '2025-02-01', 'tgl_berakhir' => '2028-02-01'],
                ],
            ],
            [
                'nama' => 'Universiti Malaya',
                'alamat' => 'Jalan Profesor Diraja Ungku Aziz, Kuala Lumpur',
                'bidang' => 'Pendidikan Tinggi',
                'negara' => 'Malaysia',
                'latitude' => 3.1209000,
                'longitude' => 101.6538000,
                'naskah' => [
                    ['jenis' => 'PKS', 'nomor' => 'DUMMY/GLB/004/2025', 'judul' => 'Cross-Border Academic & Cultural Collaboration', 'tgl_mulai' => '2025-04-10', 'tgl_berakhir' => '2027-10-10'],
                ],
            ],
            [
                'nama' => 'KAIST',
                'alamat' => '291 Daehak-ro, Yuseong-gu, Daejeon',
                'bidang' => 'Sains & Teknologi',
                'negara' => 'Korea Selatan',
                'latitude' => 36.3721000,
                'longitude' => 127.3604000,
                'naskah' => [
                    ['jenis' => 'IA', 'nomor' => 'DUMMY/GLB/005/2025', 'judul' => 'AI & Robotics Visiting Research Fellowship', 'tgl_mulai' => '2025-05-05', 'tgl_berakhir' => '2027-11-05'],
                ],
            ],
            [
                'nama' => 'The University of Melbourne',
                'alamat' => 'Grattan Street, Parkville, Victoria',
                'bidang' => 'Pendidikan & Riset',
                'negara' => 'Australia',
                'latitude' => -37.7983000,
                'longitude' => 144.9610000,
                'naskah' => [
                    ['jenis' => 'MoU', 'nomor' => 'DUMMY/GLB/006/2025', 'judul' => 'Academic Partnership & Joint Supervision Program', 'tgl_mulai' => '2025-06-15', 'tgl_berakhir' => '2028-06-15'],
                ],
            ],
        ];

        foreach ($partners as $item) {
            $mitra = DB::table('mitra')->where('nama', $item['nama'])->first();

            if ($mitra) {
                $mitraId = $mitra->mitra_id;
                DB::table('mitra')->where('mitra_id', $mitraId)->update([
                    'alamat' => $item['alamat'],
                    'bidang' => $item['bidang'],
                    'negara' => $item['negara'],
                    'aktif' => true,
                    'latitude' => $item['latitude'],
                    'longitude' => $item['longitude'],
                ]);
            } else {
                $mitraId = DB::table('mitra')->insertGetId([
                    'nama' => $item['nama'],
                    'alamat' => $item['alamat'],
                    'bidang' => $item['bidang'],
                    'negara' => $item['negara'],
                    'aktif' => true,
                    'latitude' => $item['latitude'],
                    'longitude' => $item['longitude'],
                ], 'mitra_id');
            }

            foreach ($item['naskah'] as $doc) {
                $exists = DB::table('naskah')->where('nomor', $doc['nomor'])->exists();
                if ($exists) {
                    continue;
                }

                DB::table('naskah')->insert([
                    'jenis' => $doc['jenis'],
                    'nomor' => $doc['nomor'],
                    'judul' => $doc['judul'],
                    'mitra_id' => $mitraId,
                    'tgl_mulai' => $doc['tgl_mulai'],
                    'tgl_berakhir' => $doc['tgl_berakhir'],
                    'keterangan' => 'Data dummy peta sebaran',
                    'is_naskah_induk' => $doc['jenis'] === 'MoU',
                    'status_validasi' => 'valid',
                    'waktu_dibuat' => now(),
                    'waktu_diubah' => now(),
                ]);
            }
        }
    }
}
