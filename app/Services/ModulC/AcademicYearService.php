<?php

namespace App\Services\ModulC;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Tahun akademik resmi (temuan N16): 1 Agustus s.d. 31 Juli setiap tahun (dikonfirmasi 14/12), mis. "2026/2027".
 *
 * Satu-satunya tempat yang menentukan tahun berjalan, dipakai Modul C dan Beranda Modul A.
 * Penentunya tanggal hari ini; kolom academic_years.is_current tidak dibaca lagi karena
 * diisi manual dan mudah terlupa setiap Agustus.
 */
class AcademicYearService
{
    /** Tahun pertama = 2024/2025 (TS-2 dari 2026/2027, kebutuhan minimal laporan Dikti). Kecilkan bila perlu tahun lebih lama. */
    public const FIRST_START_YEAR = 2024;

    private const START_MONTH = 8;

    /** Tahun yang memuat hari ini. Bila barisnya belum dibuat: tahun terakhir yang sudah dimulai. */
    public function currentId(): ?int
    {
        $id = DB::table('academic_years')->where('start_date', '<=', now()->toDateString())->orderByDesc('start_date')->value('id');

        return $id !== null ? (int) $id : null;
    }

    /**
     * Melengkapi tahun akademik dari tahun pertama sampai tahun berjalan. Aman dijalankan berulang:
     * tahun yang namanya sudah ada atau periodenya beririsan dengan data yang ada dilewati.
     */
    public function ensureUntilCurrent(): void
    {
        $today = now();
        $lastStartYear = $today->month >= self::START_MONTH ? $today->year : $today->year - 1;
        $existing = DB::table('academic_years')->get(['start_date', 'end_date']);

        for ($year = self::FIRST_START_YEAR; $year <= $lastStartYear; $year++) {
            $start = Carbon::create($year, self::START_MONTH, 1)->toDateString();
            $end = Carbon::create($year + 1, self::START_MONTH, 1)->subDay()->toDateString();
            if ($existing->contains(fn ($row) => $row->start_date <= $end && $row->end_date >= $start)) {
                continue;
            }

            DB::table('academic_years')->insertOrIgnore(['name' => $year.'/'.($year + 1), 'start_date' => $start, 'end_date' => $end]);
        }
    }
}
