<?php

use App\Http\Controllers\Api\ModulB\AdendumController;
use App\Http\Controllers\Api\ModulB\ImporController;
use App\Http\Controllers\Api\ModulB\KontrakModulCController;
use App\Http\Controllers\Api\ModulB\MitraController;
use App\Http\Controllers\Api\ModulB\NaskahController;
use App\Http\Controllers\Api\ModulB\ReferensiController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes REST API — Modul B KSDAS (/api/modul-b/...)
|--------------------------------------------------------------------------
| Dipanggil FE Modul B dari domain yang sama memakai cookie sesi login.
|
| Hak akses (audit keamanan Modul B):
| - Semua endpoint wajib login (api.session.auth): tanpa sesi dibalas JSON 401.
| - Baca mitra dan unduh berkas (hak per dokumen dicek canDownload): semua pengguna yang login.
| - Baca daftar/detail naskah dan adendum, kontrak Modul C, referensi penandatangan, ubah data, impor, dan cron manual: hanya admin (role:admin), selain itu 403
|   (aturan Modul A, keputusan PM 14/12, audit N25).
*/
Route::prefix('modul-b')->middleware([
    EncryptCookies::class,
    AddQueuedCookiesToResponse::class,
    StartSession::class,
    'api.session.auth',
])->group(function () {
    // Baca: semua pengguna yang login.
    Route::get('/mitra', [MitraController::class, 'index']);
    Route::get('/mitra/{id}', [MitraController::class, 'show'])->whereNumber('id');

    // Unduhan berkas: hak per dokumen diperiksa DocumentModuleAService::canDownload (aturan Modul A).
    Route::get('/naskah/{id}/unduh-pdf', [NaskahController::class, 'unduhPdf'])->whereNumber('id');
    Route::get('/naskah/{id}/unduh-lampiran', [NaskahController::class, 'unduhLampiran'])->whereNumber('id');
    Route::get('/adendum/{id}/unduh-pdf', [AdendumController::class, 'unduhPdf'])->whereNumber('id');

    // Baca data naskah lewat API: hanya admin (aturan Modul A, keputusan PM 14/12, audit N25).
    // Halaman daftar user memakai data dari server (Livewire), tidak memanggil endpoint ini.
    Route::middleware('role:admin')->group(function () {
        Route::get('/naskah', [NaskahController::class, 'index']);
        Route::get('/naskah/{id}', [NaskahController::class, 'show'])->whereNumber('id');
        Route::get('/naskah/{naskahId}/adendum', [AdendumController::class, 'index'])->whereNumber('naskahId');

        // Kontrak Data Modul C (KA-B05): hanya admin (audit B11 / S6).
        Route::get('/kontrak-modul-c', [KontrakModulCController::class, 'index']);

        // Referensi penandatangan IT Del dari Modul A untuk form naskah (audit B10 / US-2.9).
        Route::get('/referensi/penandatangan', [ReferensiController::class, 'penandatangan']);
    });

    // Tulis, impor, dan utilitas: hanya admin.
    Route::middleware('role:admin')->group(function () {
        // 1. Master Mitra
        Route::post('/mitra', [MitraController::class, 'store']);
        Route::put('/mitra/{id}', [MitraController::class, 'update'])->whereNumber('id');
        Route::delete('/mitra/{id}', [MitraController::class, 'destroy'])->whereNumber('id');

        // 2. Naskah Kerja Sama (MoU, PKS, IA)
        Route::post('/naskah/cek-duplikat', [NaskahController::class, 'cekDuplikat']);
        Route::post('/naskah', [NaskahController::class, 'store']);
        Route::put('/naskah/{id}', [NaskahController::class, 'update'])->whereNumber('id');
        Route::post('/naskah/{id}/perpanjang', [NaskahController::class, 'perpanjang'])->whereNumber('id');
        Route::delete('/naskah/{id}', [NaskahController::class, 'destroy'])->whereNumber('id');

        // 3. Adendum
        Route::post('/naskah/{naskahId}/adendum', [AdendumController::class, 'store'])->whereNumber('naskahId');

        // 4. Impor Data Excel/CSV (seluruh alur impor hanya untuk admin)
        Route::post('/impor/pratinjau', [ImporController::class, 'pratinjau']);
        Route::get('/impor', [ImporController::class, 'index']);
        Route::get('/impor/{batchId}', [ImporController::class, 'show'])->whereNumber('batchId');
        Route::post('/impor/{batchId}/eksekusi', [ImporController::class, 'eksekusi'])->whereNumber('batchId');
        Route::post('/impor/{batchId}/batal', [ImporController::class, 'batal'])->whereNumber('batchId');

        // 5. Utilitas cron manual
        Route::post('/cron/perbarui-status', [KontrakModulCController::class, 'perbaruiStatus']);
    });
});
