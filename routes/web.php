<?php

use App\Http\Controllers\Api\ModuleAController;
use App\Http\Controllers\AppController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DocumentModuleAController;
use App\Http\Controllers\GateController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\HakAksesController;
use App\Http\Controllers\KsdasController;
use App\Http\Controllers\ModulC\LaporanTindakLanjutController;
use App\Http\Controllers\ModulC\ModulCExportController;
use App\Http\Controllers\ModulC\ModulCPageController;
use App\Http\Controllers\ModulC\NaskahCommentController;
use App\Http\Controllers\ModuleANotificationController;
use App\Http\Controllers\OrgStructureController;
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
        Route::get('/module-a/notifications', [ModuleANotificationController::class, 'index'])
            ->name('module-a.notifications.index');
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

        // Modul C US-5.4: centang di lonceng notifikasi admin = komentar "Sudah Ditindaklanjuti".
        // Wajib login (identitas dari check.auth, tanpa ?sebagai=): hanya admin, selain itu 403.
        Route::patch('/modul-c/komentar/{commentId}/tindaklanjuti', [NaskahCommentController::class, 'followUp'])
            ->middleware('role:admin')
            ->name('modul-c.komentar.tindaklanjuti');

        // Modul C (US-2.15): unduh PDF laporan tindak lanjut. Wajib login.
        Route::get('/modul-c/laporan/{evidenceId}/unduh', [LaporanTindakLanjutController::class, 'download'])
            ->whereUuid('evidenceId')
            ->name('modul-c.laporan.unduh');

        // Modul C (S4-04, S5-05): ekspor Excel, template impor AMI, laporan Dikti. Wajib login;
        // identitas & batas prodi dari pengguna login (ModulCExportController, tanpa ?sebagai=).
        // Tanpa middleware role: peran capaian AMI (admin, wr, dekan, kaprodi  ; keputusan PM 14/12) dan laporan Dikti
        // (admin, kaprodi; US-2.14) diperiksa ModulCAccess, yang juga mencatat penolakan di audit_logs (H5).
        Route::prefix('modul-c')->name('modul-c.')->group(function () {
            Route::get('/ekspor/naskah', [ModulCExportController::class, 'naskah'])->name('ekspor.naskah');
            // Tombol Ekspor di daftar MoU/PKS/IA: id naskah di body, karena daftar panjang melebihi batas alamat GET (N26).
            Route::post('/ekspor/naskah', [ModulCExportController::class, 'naskah'])->name('ekspor.naskah.daftar');
            Route::get('/ekspor/ami', [ModulCExportController::class, 'ami'])->name('ekspor.ami');
            Route::get('/ami/template', [ModulCExportController::class, 'amiTemplate'])->name('ami.template');
            Route::get('/laporan-dikti', [ModulCExportController::class, 'laporanDikti'])->name('laporan.dikti');
            Route::get('/laporan-dikti/pdf', [ModulCExportController::class, 'laporanDiktiPdf'])->name('laporan.dikti.pdf');
        });

        Route::get('/panduan-sop/attachments/{attachmentId}/download', [GuideController::class, 'downloadAttachment'])
            ->name('panduan-sop.attachments.download');
        Route::get('/documents/{id}/download/{format}', [DocumentModuleAController::class, 'download'])
            ->where('format', 'pdf|excel')
            ->name('documents.download');
        Route::post('/documents/{id}/comments', [DocumentModuleAController::class, 'storeComment'])
            ->name('documents.comments.store');

        // Halaman setelah login: frontend React dibungkus Livewire dengan backend Laravel.
        // Admin di /admin/* (resources/js/pages/admin), user di /* (resources/js/pages/user).
        Route::prefix('admin')->middleware('role:admin')->name('admin.')->group(function () {
            Route::get('/dashboard', [KsdasController::class, 'adminDashboard'])->name('dashboard');
            Route::get('/hak-akses', [KsdasController::class, 'hakAkses'])->name('hak-akses');
            Route::get('/hak-akses/sdi-users', [HakAksesController::class, 'searchSdiUsers'])->name('hak-akses.sdi-users');
            Route::post('/hak-akses/accounts', [HakAksesController::class, 'store'])->name('hak-akses.store');
            Route::put('/hak-akses/accounts/{id}', [HakAksesController::class, 'update'])->name('hak-akses.update');
            Route::patch('/hak-akses/accounts/{id}/status', [HakAksesController::class, 'toggleStatus'])->name('hak-akses.toggle-status');
            Route::delete('/hak-akses/accounts/{id}', [HakAksesController::class, 'destroy'])->name('hak-akses.destroy');
            Route::post('/study-programs', [ModuleAController::class, 'storeManualStudyProgram'])->name('study-programs.store');
            Route::get('/riwayat', [KsdasController::class, 'riwayat'])->name('riwayat');
            Route::get('/struktur-organisasi', [KsdasController::class, 'strukturOrganisasi'])->defaults('role', 'admin')->name('struktur-organisasi');
            Route::put('/struktur-organisasi/units/{unitId}', [OrgStructureController::class, 'updateUnit'])->name('struktur-organisasi.units.update');
            Route::post('/struktur-organisasi/signatories', [OrgStructureController::class, 'storeSignatory'])->name('struktur-organisasi.signatories.store');
            Route::put('/struktur-organisasi/signatories/{id}', [OrgStructureController::class, 'updateSignatory'])->name('struktur-organisasi.signatories.update');
            Route::get('/panduan-sop', [KsdasController::class, 'panduanSop'])->defaults('role', 'admin')->name('panduan-sop');
            Route::post('/panduan-sop/guides', [GuideController::class, 'store'])->name('panduan-sop.guides.store');
            Route::put('/panduan-sop/guides/{id}', [GuideController::class, 'update'])->name('panduan-sop.guides.update');
            Route::patch('/panduan-sop/guides/{id}/status', [GuideController::class, 'toggleStatus'])->name('panduan-sop.guides.status');
            Route::delete('/panduan-sop/guides/{id}', [GuideController::class, 'destroy'])->name('panduan-sop.guides.destroy');
            Route::patch('/comments/{commentId}/decision', [DocumentModuleAController::class, 'decideComment'])->name('comments.decision');
            // Modul C: halaman Analisis, Bukti Manfaat, SPMI & AMI (sebelum placeholder agar tidak tertangkap {slug}).
            Route::group([], function () {
                Route::get('/analisis', [ModulCPageController::class, 'analysis'])->defaults('role', 'admin')->name('analysis');
                Route::get('/analisis/laporan-dikti', [ModulCPageController::class, 'diktiReport'])->defaults('role', 'admin')->name('analysis.dikti-report');
                Route::get('/bukti-manfaat', [ModulCPageController::class, 'benefitEvidence'])->defaults('role', 'admin')->name('benefit-evidence');
                // US-5.4: tidak ada halaman komentar admin; admin menindaklanjuti dari notifikasi lonceng.
                Route::get('/spmi-ami', [ModulCPageController::class, 'amiAnalysis'])->defaults('role', 'admin')->name('spmi-ami');
                Route::get('/spmi-ami/impor', [ModulCPageController::class, 'spmiAmi'])->defaults('role', 'admin')->name('spmi-ami.impor');
            });
            Route::get('/{slug}', [KsdasController::class, 'documents'])->where('slug', 'mou|pks|ia')->defaults('role', 'admin')->name('documents');
        });

        Route::name('user.')->group(function () {
            Route::get('/dashboard', [KsdasController::class, 'userDashboard'])->name('dashboard');
            Route::get('/struktur-organisasi', [KsdasController::class, 'strukturOrganisasi'])->defaults('role', 'user')->name('struktur-organisasi');
            Route::get('/panduan-sop', [KsdasController::class, 'panduanSop'])->defaults('role', 'user')->name('panduan-sop');
            // Modul C: halaman user (sebelum placeholder).
            Route::group([], function () {
                Route::get('/analisis', [ModulCPageController::class, 'analysis'])->defaults('role', 'user')->name('analysis');
                Route::get('/analisis/laporan-dikti', [ModulCPageController::class, 'diktiReport'])->defaults('role', 'user')->name('analysis.dikti-report');
                Route::get('/bukti-manfaat', [ModulCPageController::class, 'benefitEvidence'])->defaults('role', 'user')->name('benefit-evidence');
                Route::get('/komentar-naskah', [ModulCPageController::class, 'naskahComments'])->defaults('role', 'user')->name('naskah-comments');
                Route::get('/spmi-ami', [ModulCPageController::class, 'amiAnalysis'])->defaults('role', 'user')->name('spmi-ami');
            });
            Route::get('/{slug}', [KsdasController::class, 'documents'])->where('slug', 'mou|pks|ia')->defaults('role', 'user')->name('documents');
            Route::get('/{slug}', [KsdasController::class, 'placeholder'])->where('slug', 'petunjuk')->defaults('role', 'user')->name('placeholder');
        });
    });
});
