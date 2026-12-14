<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Seed deploy pertama (.docs/DEPLOY.md langkah 5): server hanya menerima data dasar, tanpa mitra dan pengguna contoh.
 */
class ProductionSeedTest extends TestCase
{
    use RefreshDatabase;

    private function seedAs(string $environment): void
    {
        $this->app['env'] = $environment;
        $this->app->make(DatabaseSeeder::class)->setContainer($this->app)->__invoke();
        $this->app['env'] = 'testing';
    }

    public function test_seed_di_server_tanpa_data_contoh_dan_aman_diulang(): void
    {
        $this->seedAs('production');
        $this->seedAs('production');

        $this->assertSame([4, 10, 4, 10], [
            DB::table('faculties')->count(), DB::table('prodi')->count(), DB::table('fakultas')->count(), DB::table('modul_b_prodi')->count(),
        ]);
        $this->assertSame(0, DB::table('modul_b_prodi')->whereNull('prodi_uuid')->count());
        $this->assertSame(0, DB::table('prodi')->whereNull('kode')->count());
        $this->assertSame(1, DB::table('prodi')->where(['kode' => 'S1-BT', 'name' => 'S1 Bioteknologi'])->count());
        $this->assertGreaterThan(0, DB::table('provinsi')->count());

        $this->assertSame(0, DB::table('mitra')->count());
        // Hanya baris Master Admin; pengguna contoh tidak punya user_id.
        $this->assertSame(0, DB::table('pengguna')->whereNull('user_id')->count());
    }

    public function test_seed_lokal_tetap_berisi_data_contoh(): void
    {
        $this->seedAs('local');

        $this->assertSame(5, DB::table('mitra')->count());
    }
}
