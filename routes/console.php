<?php

use App\Services\ModulC\AcademicYearService;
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
 *   php artisan ami:hitung              -> tahun akademik berjalan (dibuat otomatis mulai 1 Agustus)
 *   php artisan ami:hitung 2025/2026    -> tahun akademik tertentu
 */
Artisan::command('ami:hitung {tahun? : Nama tahun akademik, mis. 2025/2026}', function (AmiCalculationService $calculator, AcademicYearService $years) {
    $years->ensureUntilCurrent();
    $name = $this->argument('tahun');
    $id = $name !== null
        ? DB::table('academic_years')->where('name', $name)->value('id')
        : $years->currentId();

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
    if ($result['withoutTridharma'] > 0) {
        $this->warn("{$result['withoutTridharma']} naskah aktif di TS ini tidak dihitung karena belum punya kategori Tri Dharma.");
    }

    return 0;
})->purpose('Hitung 6 indikator AMI dari data naskah (Modul C)');

// Dijalankan setiap hari agar capaian AMI & carry-over mengikuti data naskah terbaru.
// Di server dijalankan service `scheduler` pada docker-compose.yml (lihat .docs/DEPLOY.md).
Schedule::command('ami:hitung')->dailyAt('01:00')->withoutOverlapping();

Schedule::command('module-a:notify-expiring-agreements')
    ->dailyAt('08:00')
    ->withoutOverlapping();

// Modul B — Job harian pembaruan status naskah kedaluwarsa (Aktif -> Nonaktif)
Artisan::command('modul-b:perbarui-status-naskah', function () {
    $result = DB::selectOne('SELECT fn_perbarui_status_naskah() AS jumlah');
    $jumlah = (int) ($result->jumlah ?? 0);
    $this->info("Berhasil memperbarui {$jumlah} naskah menjadi Nonaktif.");
})->purpose('Menjalankan fn_perbarui_status_naskah() untuk memperbarui status naskah yang kedaluwarsa');

Schedule::command('modul-b:perbarui-status-naskah')->dailyAt('00:05');
