<?php

namespace Tests\Feature;

use App\Models\ModulB\Mitra;
use App\Services\ModuleADashboardService;
use Database\Seeders\ProvinceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PartnerMapIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ProvinceSeeder::class);
    }

    public function test_saving_mitra_with_alamat_automatically_populates_provinsi_and_coordinates_for_map(): void
    {
        $lokal = Mitra::create([
            'nama' => 'PT Toba Teknologi',
            'asal_mitra' => 'Lokal',
            'bidang_mitra' => 'Industri',
            'alamat' => 'Sumatera Utara',
        ]);

        $internasional = Mitra::create([
            'nama' => 'Tokyo Tech Partner',
            'asal_mitra' => 'Internasional',
            'bidang_mitra' => 'Pendidikan',
            'alamat' => 'Japan',
        ]);

        $this->assertSame('12', $lokal->provinsi_kode);
        $this->assertSame('Indonesia', $lokal->negara);
        $this->assertNotNull($lokal->latitude);
        $this->assertNotNull($lokal->longitude);

        $this->assertSame('99', $internasional->provinsi_kode);
        $this->assertSame('Japan', $internasional->negara);
        $this->assertNotNull($internasional->latitude);
        $this->assertNotNull($internasional->longitude);

        $map = app(ModuleADashboardService::class)->partnerMap();
        $byName = collect($map['markers'])->keyBy('name');

        $this->assertSame(0, $map['unmappedCount']);
        $this->assertTrue($byName->has('PT Toba Teknologi'));
        $this->assertSame('indonesia', $byName['PT Toba Teknologi']['scope']);
        $this->assertTrue($byName->has('Tokyo Tech Partner'));
        $this->assertSame('international', $byName['Tokyo Tech Partner']['scope']);
    }

    public function test_legacy_mitra_without_provinsi_kode_resolves_from_alamat_and_tracks_unmapped(): void
    {
        // Simulasi data lama yang masuk sebelum sinkronisasi otomatis (tanpa provinsi_kode & koordinat).
        DB::table('mitra')->insert([
            [
                'nama' => 'Mitra Lama Jakarta',
                'asal_mitra' => 'Nasional',
                'bidang_mitra' => 'Pemerintah',
                'alamat' => 'Jl. Sudirman, Jakarta',
                'provinsi_kode' => null,
                'latitude' => null,
                'longitude' => null,
                'aktif' => true,
            ],
            [
                'nama' => 'Mitra Tanpa Lokasi',
                'asal_mitra' => 'Nasional',
                'bidang_mitra' => 'Lainnya',
                'alamat' => null,
                'provinsi_kode' => null,
                'latitude' => null,
                'longitude' => null,
                'aktif' => true,
            ],
        ]);

        $map = app(ModuleADashboardService::class)->partnerMap();
        $byName = collect($map['markers'])->keyBy('name');

        $this->assertTrue($byName->has('Mitra Lama Jakarta'));
        $this->assertSame('DKI Jakarta', $byName['Mitra Lama Jakarta']['provinceName']);
        $this->assertFalse($byName->has('Mitra Tanpa Lokasi'));
        $this->assertSame(1, $map['unmappedCount']);
    }
}
