<?php

namespace Tests\Feature;

use App\Livewire\PartnershipMap;
use App\Models\Partnership;
use App\Models\Province;
use Database\Seeders\PartnershipSeeder;
use Database\Seeders\ProvinceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PartnershipMapTest extends TestCase
{
    use RefreshDatabase;

    public function test_national_partnerships_route_renders_map_with_seeded_data(): void
    {
        $this->seed(ProvinceSeeder::class);
        $prov = Province::where('name', 'DKI Jakarta')->firstOrFail();
        Partnership::create([
            'province_id' => $prov->id,
            'institution_name' => 'PT Pertamina (Persero)',
            'expiry_date' => '2027-06-15',
            'is_active' => true,
        ]);

        $this->assertSame(38, Province::count());
        $this->assertSame(1, Partnership::count());

        $this->get('/national-partnerships')
            ->assertOk()
            ->assertSee('ITB National Active Partnership')
            ->assertSee('leaflet@1.9.4/dist/leaflet.js')
            ->assertSee('DKI Jakarta');
    }

    public function test_partnership_map_sorts_expiry_asc_with_nulls_last_and_excludes_inactive(): void
    {
        $prov = Province::create([
            'name' => 'DKI Jakarta',
            'latitude' => -6.2088,
            'longitude' => 106.8456,
        ]);

        Partnership::create([
            'province_id' => $prov->id,
            'institution_name' => 'BMKG',
            'expiry_date' => null,
            'expiry_note' => 'Unlimited',
            'is_active' => true,
        ]);
        Partnership::create([
            'province_id' => $prov->id,
            'institution_name' => 'PT Pertamina (Persero)',
            'expiry_date' => '2027-06-15',
            'is_active' => true,
        ]);
        Partnership::create([
            'province_id' => $prov->id,
            'institution_name' => 'Mitra Nonaktif',
            'expiry_date' => '2026-01-01',
            'is_active' => false,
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
