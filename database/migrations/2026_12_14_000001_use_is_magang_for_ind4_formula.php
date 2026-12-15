<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * C1 (keputusan PM 13/12): IND-4 "Persentase mitra MBKM" memakai naskah.is_magang milik Modul B.
 *
 * Flag lama naskah.is_pembelajaran_luar_kampus tidak pernah diisi formulir/impor Modul B,
 * sehingga IND-4 selalu 0%. AmiCalculationService kini membaca is_magang; migrasi ini hanya
 * menyelaraskan catatan rumus yang tampil di halaman Analisis dan ekspor Excel.
 * Kolom lama tidak dihapus. Nilai IND-4 yang sudah tersimpan diperbarui lewat `php artisan ami:hitung {tahun}`.
 */
return new class extends Migration
{
    private const FORMULA_BARU = 'mitra unik (nama dinormalisasi) dengan naskah.is_magang (magang = MBKM) / seluruh mitra unik x 100';

    private const FORMULA_LAMA = 'mitra unik (nama dinormalisasi) dengan naskah.is_pembelajaran_luar_kampus / seluruh mitra unik x 100';

    public function up(): void
    {
        DB::table('ami_indicators')->where('code', 'IND-4')->update(['formula_note' => self::FORMULA_BARU]);
    }

    public function down(): void
    {
        DB::table('ami_indicators')->where('code', 'IND-4')->update(['formula_note' => self::FORMULA_LAMA]);
    }
};
