<?php

namespace Database\Seeders;

use App\Models\Province;
use Illuminate\Database\Seeder;

class ProvinceSeeder extends Seeder
{
    public function run(): void
    {
        $provinces = [
            ['name' => 'Aceh', 'latitude' => 4.6951, 'longitude' => 96.7494],
            ['name' => 'Bali', 'latitude' => -8.4095, 'longitude' => 115.1889],
            ['name' => 'Banten', 'latitude' => -6.4058, 'longitude' => 106.0640],
            ['name' => 'Bengkulu', 'latitude' => -3.7928, 'longitude' => 102.2608],
            ['name' => 'Yogyakarta', 'latitude' => -7.7956, 'longitude' => 110.3695],
            ['name' => 'DKI Jakarta', 'latitude' => -6.2088, 'longitude' => 106.8456],
            ['name' => 'Gorontalo', 'latitude' => 0.6999, 'longitude' => 122.4467],
            ['name' => 'Jambi', 'latitude' => -1.6101, 'longitude' => 103.6131],
            ['name' => 'Jawa Barat', 'latitude' => -6.9175, 'longitude' => 107.6191],
            ['name' => 'Jawa Tengah', 'latitude' => -7.1510, 'longitude' => 110.1403],
            ['name' => 'Jawa Timur', 'latitude' => -7.5361, 'longitude' => 112.2384],
            ['name' => 'Kalimantan Barat', 'latitude' => -0.2787, 'longitude' => 111.4753],
            ['name' => 'Kalimantan Selatan', 'latitude' => -3.0926, 'longitude' => 115.2838],
            ['name' => 'Kalimantan Tengah', 'latitude' => -1.6815, 'longitude' => 113.3824],
            ['name' => 'Kalimantan Timur', 'latitude' => -0.4300, 'longitude' => 116.3333],
            ['name' => 'Kalimantan Utara', 'latitude' => 3.3333, 'longitude' => 116.5000],
            ['name' => 'Kep. Bangka Belitung', 'latitude' => -2.7410, 'longitude' => 106.4406],
            ['name' => 'Kepulauan Riau', 'latitude' => 3.9456, 'longitude' => 108.1428],
            ['name' => 'Lampung', 'latitude' => -4.5586, 'longitude' => 105.4068],
            ['name' => 'Maluku', 'latitude' => -3.2385, 'longitude' => 130.1453],
            ['name' => 'Maluku Utara', 'latitude' => 1.5709, 'longitude' => 127.8088],
            ['name' => 'Nusa Tenggara Barat', 'latitude' => -8.6529, 'longitude' => 117.3616],
            ['name' => 'Nusa Tenggara Timur', 'latitude' => -8.6574, 'longitude' => 121.0794],
            ['name' => 'Papua', 'latitude' => -2.2820, 'longitude' => 139.0435],
            ['name' => 'Papua Barat', 'latitude' => -1.3329, 'longitude' => 133.1747],
            ['name' => 'Papua Barat Daya', 'latitude' => -0.8660, 'longitude' => 131.2500],
            ['name' => 'Papua Pegunungan', 'latitude' => -4.0833, 'longitude' => 138.9500],
            ['name' => 'Papua Selatan', 'latitude' => -7.5000, 'longitude' => 139.0000],
            ['name' => 'Papua Tengah', 'latitude' => -3.3667, 'longitude' => 135.5000],
            ['name' => 'Riau', 'latitude' => 0.5071, 'longitude' => 101.4478],
            ['name' => 'Sulawesi Barat', 'latitude' => -2.8441, 'longitude' => 119.2321],
            ['name' => 'Sulawesi Selatan', 'latitude' => -3.9722, 'longitude' => 120.2722],
            ['name' => 'Sulawesi Tengah', 'latitude' => -1.4300, 'longitude' => 121.4456],
            ['name' => 'Sulawesi Tenggara', 'latitude' => -4.1449, 'longitude' => 122.1746],
            ['name' => 'Sulawesi Utara', 'latitude' => 0.6247, 'longitude' => 123.9750],
            ['name' => 'Sumatera Barat', 'latitude' => -0.7399, 'longitude' => 100.8000],
            ['name' => 'Sumatera Selatan', 'latitude' => -3.3194, 'longitude' => 103.9144],
            ['name' => 'Sumatera Utara', 'latitude' => 2.1121, 'longitude' => 99.3923],
        ];

        foreach ($provinces as $province) {
            Province::updateOrCreate(
                ['name' => $province['name']],
                ['latitude' => $province['latitude'], 'longitude' => $province['longitude']]
            );
        }
    }
}
