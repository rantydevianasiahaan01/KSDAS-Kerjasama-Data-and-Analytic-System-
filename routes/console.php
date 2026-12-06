<?php

use App\Services\ModulC\AmiCalculationService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Modul C (S5-02): kalkulasi otomatis 6 indikator AMI + retensi naskah aktif (carry-over).
 *   php artisan ami:hitung              -> tahun akademik berjalan
 *   php artisan ami:hitung 2025/2026    -> tahun akademik tertentu
 */
Artisan::command('ami:hitung {tahun? : Nama tahun akademik, mis. 2025/2026}', function (AmiCalculationService $calculator) {
    $name = $this->argument('tahun');
    $id = $name !== null
        ? DB::table('academic_years')->where('name', $name)->value('id')
        : $calculator->currentAcademicYearId();

    if ($id === null) {
        $this->error($name !== null ? "Tahun akademik \"{$name}\" tidak ditemukan." : 'Belum ada tahun akademik.');

        return 1;
    }

    $result = $calculator->calculate((int) $id);
    $this->info("Data AMI {$result['academicYear']['name']} dihitung: ".count($result['entities'])." entitas, {$result['carryovers']} naskah carry-over.");
    $this->table(['Kode', 'Nama', 'Tercapai', 'Status'], array_map(
        fn ($entity) => [$entity['kode'], $entity['name'], "{$entity['achieved']}/{$entity['total']}", $entity['status']],
        $result['entities'],
    ));

    return 0;
})->purpose('Hitung 6 indikator AMI dari data naskah (Modul C)');

// Dijalankan setiap hari agar capaian AMI & carry-over mengikuti data naskah terbaru.
// Di server perlu cron: * * * * * php artisan schedule:run
Schedule::command('ami:hitung')->dailyAt('01:00')->withoutOverlapping();
