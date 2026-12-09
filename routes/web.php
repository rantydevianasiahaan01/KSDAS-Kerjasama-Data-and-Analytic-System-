<?php

use App\Http\Controllers\AppController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GateController;
use App\Http\Controllers\HakAksesController;
use App\Http\Controllers\KsdasController;
use App\Http\Controllers\ModuleANotificationController;
use App\Http\Controllers\PreviewController;
use Illuminate\Support\Facades\Route;

Route::middleware(['throttle:req-limit'])->group(function () {
    Route::get('/', function () {
        return redirect()->route('app.beranda');
    })->name('/');

    Route::get('/login', function () {
        return redirect()->route('auth.login');
    })->name('login');

    Route::get('/national-partnerships', function () {
        return view('pages.national-partnerships');
    })->name('national-partnerships');

    Route::group(['prefix' => 'auth'], function () {
        Route::get('/login', [AuthController::class, 'login'])->name('auth.login');
        Route::get('/openid/login', [AuthController::class, 'oidcLogin'])->name('auth.openid.login');
        Route::get('/openid/callback', [AuthController::class, 'oidcCallback'])->name('auth.openid.callback');
        Route::get('/logout', [AuthController::class, 'logout'])->name('auth.logout');
    });

    Route::group(['prefix' => 'legal'], function () {
        Route::get('/privacy', [AppController::class, 'privacy'])->name('legal.privacy');
        Route::get('/terms', [AppController::class, 'terms'])->name('legal.terms');
    });

    // Referensi design tokens untuk pengembangan UI.
    Route::get('/dev/tokens', [PreviewController::class, 'tokens'])->name('preview.tokens');

    require __DIR__.'/modul-b.php'; // Modul B: naskah MoU, PKS, IA (Admin & User).

    Route::group(['middleware' => 'check.auth'], function () {
        Route::patch('/module-a/notifications/{notificationId}/read', [ModuleANotificationController::class, 'markRead'])
            ->name('module-a.notifications.read');
        Route::patch('/module-a/theme', [ModuleANotificationController::class, 'updateTheme'])
            ->name('module-a.theme.update');

        Route::group(['prefix' => 'app'], function () {
            Route::get('/beranda', [AppController::class, 'umumBeranda'])->name('app.beranda');
            Route::get('/hak-akses', [AppController::class, 'hakAkses'])->name('app.hak-akses');
            Route::get('/profile', [AppController::class, 'profile'])->name('app.profile');
        });

        Route::group(['prefix' => 'gate'], function () {
            Route::get('/tutorial/{id}', [GateController::class, 'tutorial'])->name('gate.tutorial');
        });

        Route::get('/panduan-sop/attachments/{attachmentId}/download', [\App\Http\Controllers\GuideController::class, 'downloadAttachment'])
            ->name('panduan-sop.attachments.download');
        Route::get('/documents/{id}/download/{format}', [\App\Http\Controllers\DocumentModuleAController::class, 'download'])
            ->where('format', 'pdf|excel')
            ->name('documents.download');
        Route::post('/documents/{id}/comments', [\App\Http\Controllers\DocumentModuleAController::class, 'storeComment'])
            ->name('documents.comments.store');

        // Halaman setelah login: frontend React dibungkus Livewire dengan backend Laravel.
        // Admin di /admin/* (resources/js/pages/admin), user di /* (resources/js/pages/user).
        Route::prefix('admin')->name('admin.')->group(function () {
            Route::get('/dashboard', [KsdasController::class, 'adminDashboard'])->name('dashboard');
            Route::get('/hak-akses', [KsdasController::class, 'hakAkses'])->name('hak-akses');
            Route::post('/hak-akses/accounts', [HakAksesController::class, 'store'])->name('hak-akses.store');
            Route::put('/hak-akses/accounts/{id}', [HakAksesController::class, 'update'])->name('hak-akses.update');
            Route::patch('/hak-akses/accounts/{id}/status', [HakAksesController::class, 'toggleStatus'])->name('hak-akses.toggle-status');
            Route::delete('/hak-akses/accounts/{id}', [HakAksesController::class, 'destroy'])->name('hak-akses.destroy');
            Route::put('/hak-akses/password', [HakAksesController::class, 'updatePassword'])->name('hak-akses.password');
            Route::post('/study-programs', [\App\Http\Controllers\Api\ModuleAController::class, 'storeManualStudyProgram'])->name('study-programs.store');
            Route::get('/riwayat', [KsdasController::class, 'riwayat'])->name('riwayat');
            Route::get('/struktur-organisasi', [KsdasController::class, 'strukturOrganisasi'])->defaults('role', 'admin')->name('struktur-organisasi');
            Route::put('/struktur-organisasi/units/{unitId}', [\App\Http\Controllers\OrgStructureController::class, 'updateUnit'])->name('struktur-organisasi.units.update');
            Route::post('/struktur-organisasi/signatories', [\App\Http\Controllers\OrgStructureController::class, 'storeSignatory'])->name('struktur-organisasi.signatories.store');
            Route::put('/struktur-organisasi/signatories/{id}', [\App\Http\Controllers\OrgStructureController::class, 'updateSignatory'])->name('struktur-organisasi.signatories.update');
            Route::get('/panduan-sop', [KsdasController::class, 'panduanSop'])->defaults('role', 'admin')->name('panduan-sop');
            Route::post('/panduan-sop/guides', [\App\Http\Controllers\GuideController::class, 'store'])->name('panduan-sop.guides.store');
            Route::put('/panduan-sop/guides/{id}', [\App\Http\Controllers\GuideController::class, 'update'])->name('panduan-sop.guides.update');
            Route::patch('/panduan-sop/guides/{id}/status', [\App\Http\Controllers\GuideController::class, 'toggleStatus'])->name('panduan-sop.guides.status');
            Route::delete('/panduan-sop/guides/{id}', [\App\Http\Controllers\GuideController::class, 'destroy'])->name('panduan-sop.guides.destroy');
            Route::post('/panduan-sop/guides/{id}/attachments', [\App\Http\Controllers\GuideController::class, 'storeAttachment'])->name('panduan-sop.guides.attachments.store');
            Route::delete('/panduan-sop/attachments/{attachmentId}', [\App\Http\Controllers\GuideController::class, 'destroyAttachment'])->name('panduan-sop.attachments.destroy');
            Route::patch('/comments/{commentId}/decision', [\App\Http\Controllers\DocumentModuleAController::class, 'decideComment'])->name('comments.decision');
            Route::get('/{slug}', [KsdasController::class, 'documents'])->where('slug', 'mou|pks|ia')->defaults('role', 'admin')->name('documents');
            Route::get('/{slug}', [KsdasController::class, 'placeholder'])->where('slug', 'analisis')->defaults('role', 'admin')->name('placeholder');
        });

        Route::name('user.')->group(function () {
            Route::get('/dashboard', [KsdasController::class, 'userDashboard'])->name('dashboard');
            Route::get('/struktur-organisasi', [KsdasController::class, 'strukturOrganisasi'])->defaults('role', 'user')->name('struktur-organisasi');
            Route::get('/panduan-sop', [KsdasController::class, 'panduanSop'])->defaults('role', 'user')->name('panduan-sop');
            Route::get('/{slug}', [KsdasController::class, 'documents'])->where('slug', 'mou|pks|ia')->defaults('role', 'user')->name('documents');
            Route::get('/{slug}', [KsdasController::class, 'placeholder'])->where('slug', 'analisis|spmi-ami|petunjuk')->defaults('role', 'user')->name('placeholder');
        });
    });
});
