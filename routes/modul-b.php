<?php

/*
 * Route halaman Modul B (MoU, PKS, IA). Jenis naskah: mou | pks | ia.
 * Di-require dari routes/web.php SEBELUM route placeholder agar /admin/mou, /pks, dst.
 * menampilkan halaman Modul B, bukan placeholder.
 *
 * Hak akses (audit keamanan Modul B): halaman Admin wajib login + peran admin;
 * halaman User wajib login. API-nya dijaga terpisah di routes/modul_b.php.
 */

use App\Http\Controllers\ModulB\PreviewController as ModulBPreviewController;
use Illuminate\Support\Facades\Route;

$jenis = 'mou|pks|ia';
$naskahId = '(?:DOC|Doc)-[0-9]+|[0-9]+';

Route::prefix('admin')->middleware(['check.auth', 'role:admin'])->name('preview.modul-b.admin.')->group(function () use ($jenis, $naskahId) {
    Route::get('/{jenis}', [ModulBPreviewController::class, 'adminList'])->where('jenis', $jenis)->name('list');
    Route::get('/{jenis}/catat', [ModulBPreviewController::class, 'adminCreate'])->where('jenis', $jenis)->name('create');
    Route::get('/{jenis}/impor', [ModulBPreviewController::class, 'adminImport'])->where('jenis', $jenis)->name('import');
    Route::get('/{jenis}/{id}', [ModulBPreviewController::class, 'adminDetail'])->where(['jenis' => $jenis, 'id' => $naskahId])->name('detail');
    Route::get('/{jenis}/{id}/lanjutkan-draf', [ModulBPreviewController::class, 'adminDraft'])->where(['jenis' => $jenis, 'id' => $naskahId])->name('draft');
    Route::get('/{jenis}/{id}/adendum', [ModulBPreviewController::class, 'adminAddendum'])->where(['jenis' => $jenis, 'id' => $naskahId])->name('addendum');
    Route::get('/{jenis}/{id}/edit', [ModulBPreviewController::class, 'adminEdit'])->where(['jenis' => $jenis, 'id' => $naskahId])->name('edit');
});

// Sisi User (Dekan, Rektor, Akreditator). Peran preview: /mou?peran=dekan|dekan-terkunci|rektor|akreditator
Route::get('/{jenis}', [ModulBPreviewController::class, 'userList'])->middleware('check.auth')->where('jenis', $jenis)->name('preview.modul-b.user.list');
