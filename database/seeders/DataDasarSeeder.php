<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Data dasar agar server baru langsung bisa dipakai (N40). Dijalankan otomatis oleh docker/entrypoint.sh setiap
 * container app mulai (setelah migrate, hanya APP_ENV=production), karena di server tidak ada yang menjalankan
 * db:seed manual. Tanpa ini Analisis, AMI, dan Laporan Dikti menampilkan "Belum ada program studi".
 *
 * Aman diulang:
 * - peran, provinsi, fakultas, dan prodi dicocokkan lewat nama/kode, jadi tidak dobel;
 * - Master Admin hanya dibuat bila belum ada satu pun. MasterAdminSeeder mengaktifkan lagi akun yang sudah ada,
 *   jadi bila dijalankan setiap start, admin yang sengaja dinonaktifkan akan aktif sendiri;
 * - panduan SOP hanya diisi bila tabelnya kosong, supaya panduan bawaan yang dihapus admin tidak muncul lagi.
 *   Diisi sesudah Master Admin: bila tabel users masih kosong, GuideService membuat akun "System Admin" sendiri.
 */
class DataDasarSeeder extends Seeder
{
    public const ROLES = ['admin', 'wr', 'dekan', 'kaprodi', 'dosen'];

    public function run(): void
    {
        $this->seedRoles();

        $this->call([
            ProvinceSeeder::class,
            // Bagian data contoh (mitra & pengguna uji) di seeder ini dilewati bila APP_ENV=production.
            ModulBSeeder::class,
        ]);

        if (! DB::table('users')->where('is_master_admin', true)->exists()) {
            $this->call(MasterAdminSeeder::class);
        }

        if (! DB::table('guides')->exists()) {
            $this->call(PanduanSopSeeder::class);
        }
    }

    private function seedRoles(): void
    {
        foreach (self::ROLES as $name) {
            if (DB::table('roles')->where('name', $name)->exists()) {
                continue;
            }

            $role = ['name' => $name];
            if (Schema::hasColumn('roles', 'created_at')) {
                $role['created_at'] = now();
            }
            if (Schema::hasColumn('roles', 'updated_at')) {
                $role['updated_at'] = now();
            }

            DB::table('roles')->insertOrIgnore($role);
        }
    }
}
