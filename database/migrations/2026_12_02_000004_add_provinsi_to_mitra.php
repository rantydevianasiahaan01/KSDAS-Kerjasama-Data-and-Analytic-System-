<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Lokasi mitra untuk peta pin di dasbor Beranda (S4-05).
 *
 * Mitra dalam negeri: provinsi_kode -> tabel referensi provinsi (kode Kemendagri,
 * koordinat perkiraan ibu kota provinsi untuk posisi pin).
 * Mitra luar negeri: tetap memakai kolom mitra.negara dari master.
 *
 * Kolom ini menambah tabel mitra milik Modul B: perlu disepakati dengan Modul B.
 */
return new class extends Migration
{
    /** kode => [nama, ibu kota, latitude, longitude] */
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

    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE IF NOT EXISTS provinsi (
                kode      VARCHAR(2)   PRIMARY KEY,
                nama      VARCHAR(100) NOT NULL UNIQUE,
                ibu_kota  VARCHAR(100) NOT NULL,
                latitude  NUMERIC(9,6) NOT NULL,
                longitude NUMERIC(9,6) NOT NULL
            );

            ALTER TABLE mitra
                ADD COLUMN IF NOT EXISTS provinsi_kode VARCHAR(2) REFERENCES provinsi (kode) ON DELETE SET NULL;

            CREATE INDEX IF NOT EXISTS idx_mitra_provinsi ON mitra (provinsi_kode);
            SQL);

        foreach (self::PROVINSI as $kode => [$nama, $ibuKota, $latitude, $longitude]) {
            DB::table('provinsi')->insertOrIgnore([
                'kode' => $kode, 'nama' => $nama, 'ibu_kota' => $ibuKota, 'latitude' => $latitude, 'longitude' => $longitude,
            ]);
        }
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP INDEX IF EXISTS idx_mitra_provinsi;
            ALTER TABLE mitra DROP COLUMN IF EXISTS provinsi_kode;
            DROP TABLE IF EXISTS provinsi;
            SQL);
    }
};
