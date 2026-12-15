<?php

namespace Tests\Feature\ModulC;

use Database\Seeders\ModulCContohSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Audit M2: data contoh lokal (ModulCContohSeeder) memakai kode prodi yang sama dengan ModulBSeeder,
 * sumber prodi di server, sehingga tidak ada prodi yang tercatat dua kali.
 */
class ModulCContohSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_data_contoh_tidak_membuat_prodi_ganda(): void
    {
        $this->seed(ModulCContohSeeder::class);
        $this->seed(ModulCContohSeeder::class);

        $ganda = DB::table('prodi')->selectRaw('LOWER(name) as nama, COUNT(*) as jumlah')
            ->groupByRaw('LOWER(name)')->havingRaw('COUNT(*) > 1')->pluck('jumlah', 'nama')->all();
        $this->assertSame([], $ganda, 'prodi tercatat dua kali');

        $this->assertSame(0, DB::table('prodi')->whereIn('kode', ['S1-BP', 'D4-TRPL'])->count());
        $this->assertSame(1, DB::table('prodi')->where('kode', 'S1-TB')->count());
        $this->assertSame(1, DB::table('prodi')->where('kode', 'S-TRPL')->count());
    }
}
