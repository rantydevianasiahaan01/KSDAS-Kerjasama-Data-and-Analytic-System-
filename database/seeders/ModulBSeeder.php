<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ModulBSeeder extends Seeder
{
    public function run(): void
    {
        $hasOfficialFaculties = Schema::hasTable('faculties') && Schema::hasColumn('fakultas', 'faculty_uuid');
        $hasOfficialProdi = Schema::hasTable('prodi') && Schema::hasColumn('modul_b_prodi', 'prodi_uuid');

        // 1. Seed 4 Fakultas IT Del (idempotent) + tautkan ke faculties (UUID)
        $fakultasList = [
            ['kode' => 'VOKASI', 'nama' => 'Fakultas Vokasi'],
            ['kode' => 'FITE', 'nama' => 'Fakultas Informatika dan Teknik Elektro'],
            ['kode' => 'FTI', 'nama' => 'Fakultas Teknologi Industri'],
            ['kode' => 'FB', 'nama' => 'Fakultas Bioteknologi'],
        ];

        $facultyUuidMap = [];
        foreach ($fakultasList as $f) {
            $payload = $f;
            if ($hasOfficialFaculties) {
                $facUuid = DB::table('faculties')
                    ->whereRaw('LOWER(name) = ?', [strtolower($f['nama'])])
                    ->value('id');
                if (! $facUuid) {
                    $facUuid = (string) Str::uuid();
                    DB::table('faculties')->insert([
                        'id' => $facUuid,
                        'name' => $f['nama'],
                    ]);
                }
                $payload['faculty_uuid'] = $facUuid;
                $facultyUuidMap[$f['kode']] = $facUuid;
            }

            DB::table('fakultas')->upsert(
                $payload,
                ['kode'],
                $hasOfficialFaculties ? ['nama', 'faculty_uuid'] : ['nama']
            );
        }

        $fakultasMap = DB::table('fakultas')->pluck('id', 'kode');

        // 2. Seed 10 Prodi IT Del (idempotent) + tautkan ke prodi (UUID)
        $prodiList = [
            ['fakultas_kode' => 'VOKASI', 'kode' => 'D3-TK', 'nama' => 'D3 Teknologi Komputer', 'jenjang' => 'D3'],
            ['fakultas_kode' => 'VOKASI', 'kode' => 'D3-TI', 'nama' => 'D3 Teknologi Informasi', 'jenjang' => 'D3'],
            ['fakultas_kode' => 'VOKASI', 'kode' => 'S-TRPL', 'nama' => 'Sarjana Terapan Teknologi Rekayasa Perangkat Lunak', 'jenjang' => 'D4'],
            ['fakultas_kode' => 'FITE', 'kode' => 'S1-IF', 'nama' => 'S1 Informatika', 'jenjang' => 'S1'],
            ['fakultas_kode' => 'FITE', 'kode' => 'S1-SI', 'nama' => 'S1 Sistem Informasi', 'jenjang' => 'S1'],
            ['fakultas_kode' => 'FITE', 'kode' => 'S1-TE', 'nama' => 'S1 Teknik Elektro', 'jenjang' => 'S1'],
            ['fakultas_kode' => 'FTI', 'kode' => 'S1-MR', 'nama' => 'S1 Manajemen Rekayasa', 'jenjang' => 'S1'],
            ['fakultas_kode' => 'FTI', 'kode' => 'S1-TM', 'nama' => 'S1 Teknik Metalurgi', 'jenjang' => 'S1'],
            ['fakultas_kode' => 'FB', 'kode' => 'S1-TB', 'nama' => 'S1 Teknik Bioproses', 'jenjang' => 'S1'],
            ['fakultas_kode' => 'FB', 'kode' => 'S1-BT', 'nama' => 'S1 Bioteknologi', 'jenjang' => 'S1'],
        ];

        foreach ($prodiList as $p) {
            $payload = [
                'fakultas_id' => $fakultasMap[$p['fakultas_kode']],
                'kode' => $p['kode'],
                'nama' => $p['nama'],
            ];

            if ($hasOfficialProdi) {
                $prodiUuid = null;
                if (Schema::hasColumn('prodi', 'kode')) {
                    $prodiUuid = DB::table('prodi')->where('kode', $p['kode'])->value('id');
                }
                if (! $prodiUuid) {
                    $prodiUuid = DB::table('prodi')
                        ->whereRaw('LOWER(name) = ?', [strtolower($p['nama'])])
                        ->value('id');
                }
                if (! $prodiUuid && isset($facultyUuidMap[$p['fakultas_kode']])) {
                    $prodiUuid = (string) Str::uuid();
                    $prodiInsert = [
                        'id' => $prodiUuid,
                        'faculty_id' => $facultyUuidMap[$p['fakultas_kode']],
                        'name' => $p['nama'],
                    ];
                    if (Schema::hasColumn('prodi', 'kode')) {
                        $prodiInsert['kode'] = $p['kode'];
                    }
                    if (Schema::hasColumn('prodi', 'jenjang')) {
                        $prodiInsert['jenjang'] = $p['jenjang'];
                    }
                    DB::table('prodi')->insert($prodiInsert);
                }

                if ($prodiUuid) {
                    $payload['prodi_uuid'] = $prodiUuid;
                }
            }

            DB::table('modul_b_prodi')->upsert(
                $payload,
                ['kode'],
                array_key_exists('prodi_uuid', $payload)
                    ? ['fakultas_id', 'nama', 'prodi_uuid']
                    : ['fakultas_id', 'nama']
            );
        }

        // Bagian 1-2 = data dasar (dipakai form naskah). Bagian 3-4 = data contoh, tidak diisi di server.
        if (app()->isProduction()) {
            return;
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
