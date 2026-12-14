<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach (['admin', 'wr', 'dekan', 'kaprodi', 'dosen'] as $name) {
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

        $this->call([
            MasterAdminSeeder::class,
            ProvinceSeeder::class,
            ModulBSeeder::class,
            PanduanSopSeeder::class,
        ]);
    }
}
