<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProvinceSeeder extends Seeder
{
    /** @var array<string, array{0: string, 1: string, 2: float, 3: float}> */
    private const PROVINSI = [
        '11' => ['Aceh', 'Banda Aceh', 5.548290, 95.323753],
        '12' => ['Sumatera Utara', 'Medan', 3.595196, 98.672226],
        '13' => ['Sumatera Barat', 'Padang', -0.947083, 100.417181],
        '14' => ['Riau', 'Pekanbaru', 0.507068, 101.447777],
        '15' => ['Jambi', 'Jambi', -1.610123, 103.613120],
        '16' => ['Sumatera Selatan', 'Palembang', -2.976074, 104.775431],
        '17' => ['Bengkulu', 'Bengkulu', -3.800440, 102.265542],
        '18' => ['Lampung', 'Bandar Lampung', -5.397140, 105.266792],
        '19' => ['Kepulauan Bangka Belitung', 'Pangkalpinang', -2.129162, 106.113808],
        '21' => ['Kepulauan Riau', 'Tanjungpinang', 0.918550, 104.466507],
        '31' => ['DKI Jakarta', 'Jakarta', -6.208763, 106.845599],
        '32' => ['Jawa Barat', 'Bandung', -6.917464, 107.619123],
        '33' => ['Jawa Tengah', 'Semarang', -6.966667, 110.416664],
        '34' => ['DI Yogyakarta', 'Yogyakarta', -7.795580, 110.369492],
        '35' => ['Jawa Timur', 'Surabaya', -7.250445, 112.768845],
        '36' => ['Banten', 'Serang', -6.120000, 106.150276],
        '51' => ['Bali', 'Denpasar', -8.650000, 115.216667],
        '52' => ['Nusa Tenggara Barat', 'Mataram', -8.583333, 116.116667],
        '53' => ['Nusa Tenggara Timur', 'Kupang', -10.177200, 123.607000],
        '61' => ['Kalimantan Barat', 'Pontianak', -0.026330, 109.342503],
        '62' => ['Kalimantan Tengah', 'Palangka Raya', -2.209202, 113.913984],
        '63' => ['Kalimantan Selatan', 'Banjarbaru', -3.442000, 114.832000],
        '64' => ['Kalimantan Timur', 'Samarinda', -0.502106, 117.153709],
        '65' => ['Kalimantan Utara', 'Tanjung Selor', 2.837500, 117.366700],
        '71' => ['Sulawesi Utara', 'Manado', 1.474830, 124.842079],
        '72' => ['Sulawesi Tengah', 'Palu', -0.900000, 119.870000],
        '73' => ['Sulawesi Selatan', 'Makassar', -5.147665, 119.432732],
        '74' => ['Sulawesi Tenggara', 'Kendari', -3.972201, 122.514900],
        '75' => ['Gorontalo', 'Gorontalo', 0.543544, 123.056769],
        '76' => ['Sulawesi Barat', 'Mamuju', -2.680000, 118.886000],
        '81' => ['Maluku', 'Ambon', -3.695430, 128.181412],
        '82' => ['Maluku Utara', 'Sofifi', 0.737500, 127.556400],
        '91' => ['Papua', 'Jayapura', -2.533333, 140.716667],
        '92' => ['Papua Barat', 'Manokwari', -0.861453, 134.062042],
        '93' => ['Papua Selatan', 'Merauke', -8.493300, 140.401800],
        '94' => ['Papua Tengah', 'Nabire', -3.366700, 135.483300],
        '95' => ['Papua Pegunungan', 'Wamena', -4.093100, 138.948200],
        '96' => ['Papua Barat Daya', 'Sorong', -0.876200, 131.255800],
    ];

    public function run(): void
    {
        if (! Schema::hasTable('provinsi')) {
            return;
        }

        $rows = [];
        foreach (self::PROVINSI as $kode => [$nama, $ibuKota, $lat, $lng]) {
            $rows[] = [
                'kode' => (string) $kode,
                'nama' => $nama,
                'ibu_kota' => $ibuKota,
                'latitude' => $lat,
                'longitude' => $lng,
            ];
        }

        DB::table('provinsi')->upsert(
            $rows,
            ['kode'],
            ['nama', 'ibu_kota', 'latitude', 'longitude'],
        );
    }
}
