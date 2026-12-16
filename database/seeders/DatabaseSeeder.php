<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            // Peran, provinsi, fakultas, dan prodi (juga dijalankan otomatis oleh docker/entrypoint.sh).
            DataDasarSeeder::class,
            MasterAdminSeeder::class,
            OrgStructureSeeder::class,
            PanduanSopSeeder::class,
        ]);
    }
}
