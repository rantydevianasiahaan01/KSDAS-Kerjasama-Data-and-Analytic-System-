<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mencocokkan alamat / negara / provinsi_kode milik tabel `mitra` (Modul B)
 * ke baris referensi tabel `provinsi` agar otomatis memiliki koordinat untuk Peta Beranda.
 */
class MitraWilayahResolver
{
    /** Alias umum nama provinsi / negara (huruf kecil) -> nama baku di tabel `provinsi`. */
    private const ALIASES = [
        'jakarta' => 'DKI Jakarta',
        'jogja' => 'DI Yogyakarta',
        'jogjakarta' => 'DI Yogyakarta',
        'yogyakarta' => 'DI Yogyakarta',
        'diy' => 'DI Yogyakarta',
        'sumut' => 'Sumatera Utara',
        'sumbar' => 'Sumatera Barat',
        'sumsel' => 'Sumatera Selatan',
        'jabar' => 'Jawa Barat',
        'jateng' => 'Jawa Tengah',
        'jatim' => 'Jawa Timur',
        'kalbar' => 'Kalimantan Barat',
        'kalteng' => 'Kalimantan Tengah',
        'kalsel' => 'Kalimantan Selatan',
        'kaltim' => 'Kalimantan Timur',
        'kaltara' => 'Kalimantan Utara',
        'sulut' => 'Sulawesi Utara',
        'sulteng' => 'Sulawesi Tengah',
        'sulsel' => 'Sulawesi Selatan',
        'sultra' => 'Sulawesi Tenggara',
        'sulbar' => 'Sulawesi Barat',
        'ntb' => 'Nusa Tenggara Barat',
        'ntt' => 'Nusa Tenggara Timur',
        'babel' => 'Kepulauan Bangka Belitung',
        'kepri' => 'Kepulauan Riau',
        'malut' => 'Maluku Utara',
        'usa' => 'United States',
        'us' => 'United States',
        'amerika serikat' => 'United States',
        'amerika' => 'United States',
        'uk' => 'United Kingdom',
        'inggris' => 'United Kingdom',
        'britania raya' => 'United Kingdom',
        'jepang' => 'Japan',
        'jerman' => 'Germany',
        'singapura' => 'Singapore',
        'belanda' => 'Netherlands',
        'prancis' => 'France',
        'perancis' => 'France',
        'korea selatan' => 'South Korea',
        'korea' => 'South Korea',
        'tiongkok' => 'China',
        'cina' => 'China',
        'italia' => 'Italy',
        'spanyol' => 'Spain',
        'swiss' => 'Switzerland',
        'swedia' => 'Sweden',
        'norwegia' => 'Norway',
        'finlandia' => 'Finland',
        'belgia' => 'Belgium',
        'irlandia' => 'Ireland',
        'selandia baru' => 'New Zealand',
        'kanada' => 'Canada',
        'yunani' => 'Greece',
        'ceko' => 'Czechia',
    ];

    /**
     * @param  array<int, object>|null  $provinces  Cache daftar provinsi opsional agar tidak query berulang di loop.
     */
    public static function resolve(
        ?string $provinsiKode = null,
        ?string $alamat = null,
        ?string $negara = null,
        ?string $asalMitra = null,
        ?array $provinces = null,
    ): ?object {
        $rows = $provinces ?? self::loadProvinces();
        if ($rows === []) {
            return null;
        }

        $kode = trim((string) $provinsiKode);
        if ($kode !== '') {
            foreach ($rows as $row) {
                if ((string) $row->kode === $kode) {
                    return $row;
                }
            }
        }

        $preferInternational = strcasecmp(trim((string) $asalMitra), 'Internasional') === 0;
        $candidates = array_values(array_filter([
            trim((string) $alamat),
            trim((string) $negara),
        ], fn (string $v) => $v !== '' && strcasecmp($v, 'Indonesia') !== 0));

        if ($candidates === []) {
            return null;
        }

        // Urutkan sesuai lingkup yang diharapkan agar tidak salah cocok antara nasional & internasional.
        $ordered = $rows;
        usort($ordered, function (object $a, object $b) use ($preferInternational): int {
            $aMatch = (($a->lingkup ?? 'nasional') === 'internasional') === $preferInternational ? 0 : 1;
            $bMatch = (($b->lingkup ?? 'nasional') === 'internasional') === $preferInternational ? 0 : 1;

            return $aMatch <=> $bMatch;
        });

        // 1) Cocok persis nama provinsi/negara atau alias.
        foreach ($candidates as $text) {
            $lower = mb_strtolower($text);
            $aliased = self::ALIASES[$lower] ?? null;

            foreach ($ordered as $row) {
                $namaLower = mb_strtolower((string) $row->nama);
                if ($lower === $namaLower || ($aliased !== null && mb_strtolower($aliased) === $namaLower)) {
                    return $row;
                }
            }
        }

        // 2) Cocok sebagian (untuk alamat teks bebas dari impor Excel lama, mis. "Medan, Sumatera Utara").
        foreach ($candidates as $text) {
            $lower = mb_strtolower($text);

            foreach (self::ALIASES as $alias => $canonical) {
                if (preg_match('/\b'.preg_quote($alias, '/').'\b/u', $lower) === 1) {
                    foreach ($ordered as $row) {
                        if (mb_strtolower((string) $row->nama) === mb_strtolower($canonical)) {
                            return $row;
                        }
                    }
                }
            }

            foreach ($ordered as $row) {
                $namaLower = mb_strtolower((string) $row->nama);
                $ibukotaLower = mb_strtolower(trim((string) ($row->ibukota ?? '')));
                if ($namaLower !== '' && str_contains($lower, $namaLower)) {
                    return $row;
                }
                if ($ibukotaLower !== '' && mb_strlen($ibukotaLower) >= 4 && preg_match('/\b'.preg_quote($ibukotaLower, '/').'\b/u', $lower) === 1) {
                    return $row;
                }
            }
        }

        return null;
    }

    /**
     * @return array<int, object>
     */
    public static function loadProvinces(): array
    {
        if (! Schema::hasTable('provinsi')) {
            return [];
        }

        $columns = ['kode', 'nama'];
        foreach (['ibukota', 'lingkup', 'latitude', 'longitude'] as $col) {
            if (Schema::hasColumn('provinsi', $col)) {
                $columns[] = $col;
            }
        }

        return DB::table('provinsi')->get($columns)->all();
    }
}
