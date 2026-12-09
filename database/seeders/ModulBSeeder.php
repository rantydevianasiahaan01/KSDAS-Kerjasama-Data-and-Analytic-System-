<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ModulBSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed 4 Fakultas IT Del (idempotent)
        $fakultasList = [
            ['kode' => 'VOKASI', 'nama' => 'Fakultas Vokasi'],
            ['kode' => 'FITE', 'nama' => 'Fakultas Informatika dan Teknik Elektro'],
            ['kode' => 'FTI', 'nama' => 'Fakultas Teknologi Industri'],
            ['kode' => 'FB', 'nama' => 'Fakultas Bioteknologi'],
        ];

        foreach ($fakultasList as $f) {
            DB::table('fakultas')->upsert($f, ['kode'], ['nama']);
        }

        $fakultasMap = DB::table('fakultas')->pluck('id', 'kode');

        // 2. Seed 9 Prodi IT Del (idempotent)
        $prodiList = [
            ['fakultas_kode' => 'VOKASI', 'kode' => 'D3-TK', 'nama' => 'D3 Teknologi Komputer'],
            ['fakultas_kode' => 'VOKASI', 'kode' => 'D3-TI', 'nama' => 'D3 Teknologi Informasi'],
            ['fakultas_kode' => 'VOKASI', 'kode' => 'S-TRPL', 'nama' => 'Sarjana Terapan Teknologi Rekayasa Perangkat Lunak'],
            ['fakultas_kode' => 'FITE', 'kode' => 'S1-IF', 'nama' => 'S1 Informatika'],
            ['fakultas_kode' => 'FITE', 'kode' => 'S1-SI', 'nama' => 'S1 Sistem Informasi'],
            ['fakultas_kode' => 'FITE', 'kode' => 'S1-TE', 'nama' => 'S1 Teknik Elektro'],
            ['fakultas_kode' => 'FTI', 'kode' => 'S1-MR', 'nama' => 'S1 Manajemen Rekayasa'],
            ['fakultas_kode' => 'FTI', 'kode' => 'S1-TM', 'nama' => 'S1 Teknik Metalurgi'],
            ['fakultas_kode' => 'FB', 'kode' => 'S1-TB', 'nama' => 'S1 Teknik Bioproses'],
        ];

        foreach ($prodiList as $p) {
            DB::table('modul_b_prodi')->upsert([
                'fakultas_id' => $fakultasMap[$p['fakultas_kode']],
                'kode' => $p['kode'],
                'nama' => $p['nama'],
            ], ['kode'], ['fakultas_id', 'nama']);
        }

        // 3. Seed Pengguna stub Modul A (idempotent)
        if (DB::table('pengguna')->count() === 0) {
            DB::table('pengguna')->insert([
                ['nama' => 'Admin Kerjasama IT Del', 'peran' => 'Admin'],
                ['nama' => 'Staf KUI & Kerjasama', 'peran' => 'Staf'],
                ['nama' => 'Wakil Rektor Bidang Kemitraan', 'peran' => 'Pimpinan'],
            ]);
        }

        // 4. Seed Mitra Uji (idempotent berdasarkan lower(btrim(nama)))
        $mitraList = [
            ['nama' => 'PT Telkom Indonesia (Persero) Tbk', 'asal_mitra' => 'Nasional', 'bidang_mitra' => 'Industri'],
            ['nama' => 'Universitas Gadjah Mada', 'asal_mitra' => 'Nasional', 'bidang_mitra' => 'Pendidikan'],
            ['nama' => 'Pemerintah Kabupaten Toba', 'asal_mitra' => 'Lokal/Wilayah', 'bidang_mitra' => 'Pemerintah'],
            ['nama' => 'Singapore Management University', 'asal_mitra' => 'Internasional', 'bidang_mitra' => 'Pendidikan'],
            ['nama' => 'PT Bank Mandiri (Persero) Tbk', 'asal_mitra' => 'Nasional', 'bidang_mitra' => 'Industri'],
        ];

        foreach ($mitraList as $m) {
            $exists = DB::table('mitra')
                ->whereRaw('lower(btrim(nama)) = lower(btrim(?))', [$m['nama']])
                ->exists();

            if (! $exists) {
                DB::table('mitra')->insert($m);
            }
        }
    }
}
