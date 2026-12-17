<?php

namespace Tests\Feature;

use App\Livewire\PartnershipMap;
use Database\Seeders\ProvinceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class PartnershipMapTest extends TestCase
{
    use RefreshDatabase;

    public function test_national_partnerships_route_renders_map_with_seeded_data(): void
    {
        $this->seed(ProvinceSeeder::class);
        DB::table('mitra')->insert([
            'nama' => 'ITB National Active Partnership',
            'asal_mitra' => 'Nasional',
            'bidang_mitra' => 'Pendidikan',
            'provinsi_kode' => '31',
            'aktif' => true,
            'dibuat_pada' => now(),
            'diubah_pada' => now(),
        ]);

        $this->assertSame(38, DB::table('provinsi')->where('lingkup', 'nasional')->count());
        $this->assertSame(34, DB::table('provinsi')->where('lingkup', 'internasional')->count());
        $this->assertSame(1, DB::table('mitra')->count());

        $this->get('/national-partnerships')
            ->assertOk()
            ->assertSee('ITB National Active Partnership')
            ->assertSee('partnership-map-public')
            ->assertSee('vendor-leaflet')
            ->assertSee('DKI Jakarta');
    }

    public function test_partnership_map_sorts_expiry_asc_with_nulls_last_and_excludes_inactive(): void
    {
        $activeMitraId = DB::table('mitra')->insertGetId([
            'nama' => 'PT Pertamina (Persero)',
            'asal_mitra' => 'Nasional',
            'provinsi_kode' => '31',
            'aktif' => true,
            'dibuat_pada' => now(),
            'diubah_pada' => now(),
        ]);
        $unlimitedMitraId = DB::table('mitra')->insertGetId([
            'nama' => 'BMKG',
            'asal_mitra' => 'Nasional',
            'provinsi_kode' => '31',
            'aktif' => true,
            'dibuat_pada' => now(),
            'diubah_pada' => now(),
        ]);
        $inactiveMitraId = DB::table('mitra')->insertGetId([
            'nama' => 'Mitra Nonaktif',
            'asal_mitra' => 'Nasional',
            'provinsi_kode' => '31',
            'aktif' => false,
            'dibuat_pada' => now(),
            'diubah_pada' => now(),
        ]);
        $penggunaId = DB::table('pengguna')->insertGetId([
            'nama' => 'Pengguna Peta',
            'peran' => 'Admin',
        ]);

        DB::table('naskah')->insert([
            [
                'jenis' => 'PKS',
                'mitra_id' => $activeMitraId,
                'nomor_dokumen' => 'PETA/PKS/2027',
                'judul' => 'PT Pertamina (Persero)',
                'tgl_mulai' => '2026-01-01',
                'tgl_berakhir' => '2027-06-15',
                'tingkat' => 'Institusi',
                'berkas_pdf_path' => 'uji/peta-2027.pdf',
                'status' => 'Aktif',
                'dibuat_oleh' => $penggunaId,
                'is_tanpa_batas_waktu' => false,
            ],
            [
                'jenis' => 'MoU',
                'mitra_id' => $unlimitedMitraId,
                'nomor_dokumen' => 'PETA/MOU/UNLIMITED',
                'judul' => 'BMKG',
                'tgl_mulai' => '2026-01-01',
                'tgl_berakhir' => null,
                'tingkat' => 'Institusi',
                'berkas_pdf_path' => 'uji/peta-unlimited.pdf',
                'status' => 'Aktif',
                'dibuat_oleh' => $penggunaId,
                'is_tanpa_batas_waktu' => true,
            ],
            [
                'jenis' => 'PKS',
                'mitra_id' => $inactiveMitraId,
                'nomor_dokumen' => 'PETA/PKS/INACTIVE',
                'judul' => 'Mitra Nonaktif',
                'tgl_mulai' => '2025-01-01',
                'tgl_berakhir' => '2026-01-01',
                'tingkat' => 'Institusi',
                'berkas_pdf_path' => 'uji/peta-inactive.pdf',
                'status' => 'Aktif',
                'dibuat_oleh' => $penggunaId,
                'is_tanpa_batas_waktu' => false,
            ],
        ]);

        $component = Livewire::test(PartnershipMap::class);
        $markers = $component->get('markers');

        $this->assertCount(1, $markers);
        $this->assertSame('DKI Jakarta', $markers[0]['province']);
        $this->assertCount(2, $markers[0]['partnerships']);
        $this->assertSame('PT Pertamina (Persero)', $markers[0]['partnerships'][0]['institution']);
        $this->assertSame('2027', $markers[0]['partnerships'][0]['expiry_label']);
        $this->assertSame('BMKG', $markers[0]['partnerships'][1]['institution']);
        $this->assertSame('Unlimited', $markers[0]['partnerships'][1]['expiry_label']);
    }
}
