<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProvinceSeeder extends Seeder
{
    /** @var array<string, array{0: string, 1: string, 2: float, 3: float}> */
    public const PROVINSI_NASIONAL = [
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

    /** @var array<string, array{0: string, 1: string, 2: float, 3: float}> */
    public const WILAYAH_INTERNASIONAL = [
        '97' => ['United States', 'Washington, D.C.', 38.907192, -77.036871],
        '98' => ['China', 'Beijing', 39.904200, 116.407396],
        '99' => ['Japan', 'Tokyo', 35.676192, 139.650311],
        '100' => ['Germany', 'Berlin', 52.520007, 13.404954],
        '101' => ['United Kingdom', 'London', 51.507218, -0.127586],
        '102' => ['France', 'Paris', 48.856614, 2.352222],
        '103' => ['Canada', 'Ottawa', 45.421530, -75.697193],
        '104' => ['Australia', 'Canberra', -35.280937, 149.130009],
        '105' => ['South Korea', 'Seoul', 37.566535, 126.977969],
        '106' => ['Italy', 'Rome', 41.902783, 12.496366],
        '107' => ['Netherlands', 'Amsterdam', 52.367573, 4.904139],
        '108' => ['Switzerland', 'Bern', 46.947974, 7.447447],
        '109' => ['Sweden', 'Stockholm', 59.329323, 18.068581],
        '110' => ['Norway', 'Oslo', 59.913869, 10.752245],
        '111' => ['Denmark', 'Copenhagen', 55.676098, 12.568337],
        '112' => ['Finland', 'Helsinki', 60.169856, 24.938379],
        '113' => ['Belgium', 'Brussels', 50.850340, 4.351710],
        '114' => ['Austria', 'Vienna', 48.208174, 16.373819],
        '115' => ['Spain', 'Madrid', 40.416775, -3.703790],
        '116' => ['Ireland', 'Dublin', 53.349805, -6.260310],
        '117' => ['New Zealand', 'Wellington', -41.286460, 174.776236],
        '118' => ['Singapore', 'Singapore', 1.352083, 103.819836],
        '119' => ['Taiwan', 'Taipei', 25.032969, 121.565418],
        '120' => ['Israel', 'Jerusalem', 31.768319, 35.213710],
        '121' => ['Luxembourg', 'Luxembourg', 49.611621, 6.131935],
        '122' => ['Iceland', 'Reykjavik', 64.146582, -21.942635],
        '123' => ['Portugal', 'Lisbon', 38.722252, -9.139337],
        '124' => ['Greece', 'Athens', 37.983810, 23.727539],
        '125' => ['Czechia', 'Prague', 50.075538, 14.437800],
        '126' => ['Estonia', 'Tallinn', 59.437000, 24.753575],
        '127' => ['Slovenia', 'Ljubljana', 46.056947, 14.505752],
        '128' => ['Slovakia', 'Bratislava', 48.148597, 17.107748],
        '129' => ['Lithuania', 'Vilnius', 54.687156, 25.279651],
        '130' => ['Latvia', 'Riga', 56.949649, 24.105186],
    ];

    public function run(): void
    {
        if (! Schema::hasTable('provinsi')) {
            return;
        }

        $hasLingkup = Schema::hasColumn('provinsi', 'lingkup');
        $rows = [];

        foreach (self::PROVINSI_NASIONAL as $kode => [$nama, $ibuKota, $lat, $lng]) {
            $row = [
                'kode' => (string) $kode,
                'nama' => $nama,
                'ibu_kota' => $ibuKota,
                'latitude' => $lat,
                'longitude' => $lng,
            ];
            if ($hasLingkup) {
                $row['lingkup'] = 'nasional';
            }
            $rows[] = $row;
        }

        foreach (self::WILAYAH_INTERNASIONAL as $kode => [$nama, $ibuKota, $lat, $lng]) {
            $row = [
                'kode' => (string) $kode,
                'nama' => $nama,
                'ibu_kota' => $ibuKota,
                'latitude' => $lat,
                'longitude' => $lng,
            ];
            if ($hasLingkup) {
                $row['lingkup'] = 'internasional';
            }
            $rows[] = $row;
        }

        $updateCols = ['nama', 'ibu_kota', 'latitude', 'longitude'];
        if ($hasLingkup) {
            $updateCols[] = 'lingkup';
        }

        DB::table('provinsi')->upsert($rows, ['kode'], $updateCols);
    }
}
