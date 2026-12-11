<?php

/*
 * Route Modul B (Fase 1: preview React + mock, tanpa auth dan database).
 * Di-require dari routes/web.php SEBELUM route placeholder agar /admin/mou, /pks, dst.
 * menampilkan halaman Modul B, bukan placeholder. Jenis naskah: mou | pks | ia.
 */

use App\Http\Controllers\ModulB\PreviewController as ModulBPreviewController;
use Illuminate\Support\Facades\Route;

$jenis = 'mou|pks|ia';
$naskahId = '(?:DOC|Doc)-[0-9]+|[0-9]+';

Route::prefix('admin')->name('preview.modul-b.admin.')->group(function () use ($jenis, $naskahId) {
    Route::get('/{jenis}', [ModulBPreviewController::class, 'adminList'])->where('jenis', $jenis)->name('list');
    Route::get('/{jenis}/catat', [ModulBPreviewController::class, 'adminCreate'])->where('jenis', $jenis)->name('create');
    Route::get('/{jenis}/impor', [ModulBPreviewController::class, 'adminImport'])->where('jenis', $jenis)->name('import');
    Route::get('/{jenis}/{id}', [ModulBPreviewController::class, 'adminDetail'])->where(['jenis' => $jenis, 'id' => $naskahId])->name('detail');
    Route::get('/{jenis}/{id}/lanjutkan-draf', [ModulBPreviewController::class, 'adminDraft'])->where(['jenis' => $jenis, 'id' => $naskahId])->name('draft');
    Route::get('/{jenis}/{id}/adendum', [ModulBPreviewController::class, 'adminAddendum'])->where(['jenis' => $jenis, 'id' => $naskahId])->name('addendum');
    Route::get('/{jenis}/{id}/edit', [ModulBPreviewController::class, 'adminEdit'])->where(['jenis' => $jenis, 'id' => $naskahId])->name('edit');
});

// Sisi User (Dekan, Rektor, Akreditator). Peran preview: /mou?peran=dekan|dekan-terkunci|rektor|akreditator
Route::get('/{jenis}', [ModulBPreviewController::class, 'userList'])->where('jenis', $jenis)->name('preview.modul-b.user.list');
