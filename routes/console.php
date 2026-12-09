<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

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
