<?php

use App\Http\Controllers\Api\ModulB\AdendumController;
use App\Http\Controllers\Api\ModulB\ImporController;
use App\Http\Controllers\Api\ModulB\KontrakModulCController;
use App\Http\Controllers\Api\ModulB\MitraController;
use App\Http\Controllers\Api\ModulB\NaskahController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes REST API — Modul B KSDAS (/api/modul-b/...)
|--------------------------------------------------------------------------
*/
Route::prefix('modul-b')->middleware([
    EncryptCookies::class,
    AddQueuedCookiesToResponse::class,
    StartSession::class,
    'check.auth',
])->group(function () {
    // Unduh berkas: semua pengguna login, dibatasi peran & cakupan (ModulBController::tolakUnduhan).
    Route::get('/naskah/{id}/unduh-pdf', [NaskahController::class, 'unduhPdf'])->whereNumber('id');
    Route::get('/naskah/{id}/unduh-lampiran', [NaskahController::class, 'unduhLampiran'])->whereNumber('id');
    Route::get('/adendum/{id}/unduh-pdf', [AdendumController::class, 'unduhPdf'])->whereNumber('id');
});

// Kelola data: hanya admin.
Route::prefix('modul-b')->middleware([
    EncryptCookies::class,
    AddQueuedCookiesToResponse::class,
    StartSession::class,
    'check.auth',
    'role:admin',
])->group(function () {
    // 1. Master Mitra
    Route::get('/mitra', [MitraController::class, 'index']);
    Route::post('/mitra', [MitraController::class, 'store']);
    Route::get('/mitra/{id}', [MitraController::class, 'show'])->whereNumber('id');
    Route::put('/mitra/{id}', [MitraController::class, 'update'])->whereNumber('id');
    Route::delete('/mitra/{id}', [MitraController::class, 'destroy'])->whereNumber('id');

    // 2. Naskah Kerja Sama (MoU, PKS, IA)
    Route::get('/naskah', [NaskahController::class, 'index']);
    Route::post('/naskah/cek-duplikat', [NaskahController::class, 'cekDuplikat']);
    Route::post('/naskah', [NaskahController::class, 'store']);
    Route::get('/naskah/{id}', [NaskahController::class, 'show'])->whereNumber('id');
    Route::put('/naskah/{id}', [NaskahController::class, 'update'])->whereNumber('id');
    Route::post('/naskah/{id}/perpanjang', [NaskahController::class, 'perpanjang'])->whereNumber('id');
    Route::delete('/naskah/{id}', [NaskahController::class, 'destroy'])->whereNumber('id');

    // 3. Adendum
    Route::get('/naskah/{naskahId}/adendum', [AdendumController::class, 'index'])->whereNumber('naskahId');
    Route::post('/naskah/{naskahId}/adendum', [AdendumController::class, 'store'])->whereNumber('naskahId');

    // 4. Impor Data Excel/CSV
    Route::post('/impor/pratinjau', [ImporController::class, 'pratinjau']);
    Route::get('/impor', [ImporController::class, 'index']);
    Route::get('/impor/{batchId}', [ImporController::class, 'show'])->whereNumber('batchId');
    Route::post('/impor/{batchId}/eksekusi', [ImporController::class, 'eksekusi'])->whereNumber('batchId');
    Route::post('/impor/{batchId}/batal', [ImporController::class, 'batal'])->whereNumber('batchId');

    // 5. Kontrak Data Modul C (KA-B05) & Utilitas Cron Manual
    Route::get('/kontrak-modul-c', [KontrakModulCController::class, 'index']);
    Route::post('/cron/perbarui-status', [KontrakModulCController::class, 'perbaruiStatus']);
});
