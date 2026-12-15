<?php

// Mengukur waktu & jumlah query layanan Modul C (cek N+1): bila jumlah query tetap saat data bertambah, tidak ada N+1.
// Jalankan: $env:DB_DATABASE="itdel_kerjasama_perf"; php artisan tinker --execute="require '.docs/pengujian/ukur-layanan.php';"
// Tiap pengukuran diulang 3 kali; yang dilaporkan rata-ratanya.

use App\Services\ModulC\AnalysisReportService;
use App\Services\ModulC\NaskahAnalyticsService;

$analytics = app(NaskahAnalyticsService::class);
$report = app(AnalysisReportService::class);
$filter = ['programIds' => [], 'type' => null, 'academicYearId' => null, 'status' => null];
$now = now();
$documents = $analytics->documents();

$ukur = function (string $nama, callable $fn) {
    $durasi = [];
    $query = 0;
    for ($i = 0; $i < 3; $i++) {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $mulai = hrtime(true);
        $fn();
        $durasi[] = (hrtime(true) - $mulai) / 1e6;
        $query = count(DB::getQueryLog());
        DB::disableQueryLog();
    }
    printf("%-48s %6d query %10.1f ms\n", $nama, $query, array_sum($durasi) / count($durasi));
};

printf("Database: %s | naskah terbit: %d | memori PHP awal: %.1f MB\n", DB::connection()->getDatabaseName(), count($documents), memory_get_usage(true) / 1048576);
$ukur('NaskahAnalyticsService::documents()', fn () => $analytics->documents());
$ukur('Generate analisis: AnalysisReportService::build()', fn () => $report->build($documents, $filter, $now));
$ukur('Tabel rincian halaman 1: results()', fn () => $report->results($documents, $filter, 1, $now));
printf("Memori PHP puncak: %.1f MB\n", memory_get_peak_usage(true) / 1048576);
