<?php

namespace App\Services\ModulC;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Pemetaan kolom naskah/mitra rancangan Modul B ke istilah Modul C (penyelarasan skema 09/12/2026).
 *
 * Sejak 09/12, tabel naskah & mitra milik Modul B (kunci id, bukan naskah_id/mitra_id).
 * Aturan pemetaan dikumpulkan di sini supaya hanya ada satu tempat yang perlu diubah.
 * Potongan SQL memakai alias tabel dari pemanggil (default: n = naskah, m = mitra), contoh:
 *   ->get([DB::raw(NaskahModulB::skala().' as skala_wilayah')])
 *   ->whereRaw(NaskahModulB::terbit())
 */
final class NaskahModulB
{
    /** Nilai tridharma Modul B => kunci bagian laporan Dikti Modul C. */
    public const TRIDHARMA = ['Pendidikan' => 'pendidikan', 'Penelitian' => 'penelitian', 'PKM' => 'pengabdian'];

    /**
     * Naskah yang sudah terbit (Aktif/Nonaktif). Draft belum lengkap datanya, jadi tidak dihitung.
     * ASUMSI A1 (menunggu konfirmasi SA): pengganti aturan lama "semua kecuali status_validasi ditolak".
     */
    public static function terbit(string $naskah = 'n'): string
    {
        return "{$naskah}.status <> 'Draft'";
    }

    /** asal_mitra Modul B => skala AMI INTERNASIONAL / NASIONAL / LOKAL (NULL bila belum diisi). */
    public static function skala(string $mitra = 'm'): string
    {
        return "CASE {$mitra}.asal_mitra WHEN 'Internasional' THEN 'INTERNASIONAL'"
            ." WHEN 'Nasional' THEN 'NASIONAL' WHEN 'Lokal/Wilayah' THEN 'LOKAL' WHEN 'Lokal' THEN 'LOKAL' END";
    }

    /** bidang_mitra Modul B ('Industri') => kategori Modul C ('INDUSTRI'). */
    public static function kategori(string $mitra = 'm'): string
    {
        return "UPPER({$mitra}.bidang_mitra)";
    }

    /** Nama mitra dinormalisasi, sama dengan indeks unik Modul B (uq_mitra_nama_norm). */
    public static function namaNormal(string $mitra = 'm'): string
    {
        return "lower(btrim({$mitra}.nama))";
    }

    /** 'PKM' => 'pengabdian'; nilai lain dikecilkan hurufnya. */
    public static function tridharma(string $value): string
    {
        return self::TRIDHARMA[$value] ?? strtolower($value);
    }

    /**
     * Semua turunan terbit (anak, cucu, ...) dari naskah $ids yang berjenis $types.
     * Di Modul B hierarkinya MoU -> PKS -> IA (induk_id), jadi IA tempat bukti dicatat adalah cucu MoU.
     * Satu turunan muncul sekali untuk tiap akar di $ids. Trigger Modul B menolak siklus induk_id.
     *
     * @param  list<int>  $ids
     * @param  list<string>  $types
     * @return Collection<int, object{naskah_id: int, akar_id: int, judul: ?string, jenis: string}>
     */
    public static function turunan(array $ids, array $types): Collection
    {
        if ($ids === [] || $types === []) {
            return collect();
        }

        $marks = fn (array $values) => implode(', ', array_fill(0, count($values), '?'));

        return collect(DB::select(
            "WITH RECURSIVE turunan AS (
                SELECT n.id, n.induk_id AS akar_id FROM naskah n WHERE n.induk_id IN ({$marks($ids)})
                UNION ALL
                SELECT n.id, t.akar_id FROM naskah n JOIN turunan t ON n.induk_id = t.id
            )
            SELECT t.id AS naskah_id, t.akar_id, n.judul, n.jenis
            FROM turunan t JOIN naskah n ON n.id = t.id
            WHERE n.jenis IN ({$marks($types)}) AND ".self::terbit(),
            [...$ids, ...$types],
        ));
    }
}
