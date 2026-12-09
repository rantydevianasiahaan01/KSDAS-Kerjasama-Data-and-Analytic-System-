<?php

use App\Http\Controllers\AppController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GateController;
use App\Http\Controllers\ModulC\LaporanTindakLanjutController;
use App\Http\Controllers\ModulC\ModulCExportController;
use App\Http\Controllers\ModulC\NaskahCommentController;
use App\Http\Controllers\PreviewController;
use Illuminate\Support\Facades\Route;

Route::middleware(['throttle:req-limit'])->group(function () {
    Route::get('/', function () {
        return redirect()->route('app.beranda');
    })->name('/');

    Route::group(['prefix' => 'sso'], function () {
        Route::get('/callback', [AuthController::class, 'ssoCallback'])->name('sso.callback');
    });

    Route::group(['prefix' => 'auth'], function () {
        Route::get('/login/redirect/{redirectToken}', [AuthController::class, 'loginRedirect'])->name('auth.login.redirect');
        Route::get('/register', [AuthController::class, 'register'])->name('auth.register');
        Route::get('/login', [AuthController::class, 'login'])->name('auth.login');
        Route::get('/login/qrcode', [AuthController::class, 'loginQRCode'])->name('auth.login.qrcode');
        Route::get('/totp', [AuthController::class, 'totp'])->name('auth.totp');
        Route::get('/logout', [AuthController::class, 'logout'])->name('auth.logout');
    });

    Route::group(['prefix' => 'legal'], function () {
        Route::get('/privacy', [AppController::class, 'privacy'])->name('legal.privacy');
        Route::get('/terms', [AppController::class, 'terms'])->name('legal.terms');
    });

    // Fase 1 (frontend React + mock): preview tanpa auth dan tanpa database.
    Route::get('/dev/tokens', [PreviewController::class, 'tokens'])->name('preview.tokens');
    Route::get('/login', [PreviewController::class, 'login'])->name('preview.login');

    // Modul C (US-2.15): unduh PDF laporan tindak lanjut. Pindahkan ke grup check.auth saat SSO dipakai.
    Route::get('/modul-c/laporan/{evidenceId}/unduh', [LaporanTindakLanjutController::class, 'download'])
        ->whereUuid('evidenceId')
        ->name('modul-c.laporan.unduh');

    // Modul C (S4-04): ekspor Excel & template impor AMI. Pindahkan ke grup check.auth saat SSO dipakai.
    Route::prefix('modul-c')->name('modul-c.')->group(function () {
        Route::get('/ekspor/naskah', [ModulCExportController::class, 'naskah'])->name('ekspor.naskah');
        Route::get('/ekspor/ami', [ModulCExportController::class, 'ami'])->name('ekspor.ami');
        Route::get('/ami/template', [ModulCExportController::class, 'amiTemplate'])->name('ami.template');
        Route::get('/laporan-dikti', [ModulCExportController::class, 'laporanDikti'])->name('laporan.dikti');
        Route::get('/laporan-dikti/pdf', [ModulCExportController::class, 'laporanDiktiPdf'])->name('laporan.dikti.pdf');
    });

    Route::prefix('admin')->name('preview.admin.')->group(function () {
        Route::get('/dashboard', [PreviewController::class, 'adminDashboard'])->name('dashboard');
        Route::get('/hak-akses', [PreviewController::class, 'hakAkses'])->name('hak-akses');
        Route::get('/riwayat', [PreviewController::class, 'riwayat'])->name('riwayat');
        Route::get('/struktur-organisasi', [PreviewController::class, 'strukturOrganisasi'])->defaults('role', 'admin')->name('struktur-organisasi');
        Route::get('/analisis', [PreviewController::class, 'analysis'])->defaults('role', 'admin')->name('analysis');
        // Modul C S5-05: halaman Laporan Dikti, dibuka dari "Buat Laporan Dikti" di Analisis.
        Route::get('/analisis/laporan-dikti', [PreviewController::class, 'diktiReport'])->defaults('role', 'admin')->name('analysis.dikti-report');
        Route::get('/bukti-manfaat', [PreviewController::class, 'benefitEvidence'])->defaults('role', 'admin')->name('benefit-evidence');
        // Modul C US-5.4: tidak ada halaman komentar admin; admin menindaklanjuti komentar dari notifikasi lonceng (09/12).
        // Modul C S5-03: /admin/spmi-ami = halaman SPMI & AMI; impor/ekspor data AMI (S4-04) pindah ke /admin/spmi-ami/impor.
        Route::get('/spmi-ami', [PreviewController::class, 'amiAnalysis'])->defaults('role', 'admin')->name('spmi-ami');
        Route::get('/spmi-ami/impor', [PreviewController::class, 'spmiAmi'])->defaults('role', 'admin')->name('spmi-ami.impor');
        Route::get('/{slug}', [PreviewController::class, 'placeholder'])->where('slug', 'mou|pks|ia|analisis')->defaults('role', 'admin')->name('placeholder');
    });

    Route::name('preview.user.')->group(function () {
        Route::get('/dashboard', [PreviewController::class, 'userDashboard'])->name('dashboard');
        Route::get('/struktur-organisasi', [PreviewController::class, 'strukturOrganisasi'])->defaults('role', 'user')->name('struktur-organisasi');
        Route::get('/analisis', [PreviewController::class, 'analysis'])->defaults('role', 'user')->name('analysis');
        Route::get('/analisis/laporan-dikti', [PreviewController::class, 'diktiReport'])->defaults('role', 'user')->name('analysis.dikti-report');
        Route::get('/bukti-manfaat', [PreviewController::class, 'benefitEvidence'])->defaults('role', 'user')->name('benefit-evidence');
        Route::get('/komentar-naskah', [PreviewController::class, 'naskahComments'])->defaults('role', 'user')->name('naskah-comments');
        // Modul C S5-03: halaman SPMI & AMI user (didaftarkan sebelum placeholder agar tidak tertangkap {slug}).
        Route::get('/spmi-ami', [PreviewController::class, 'amiAnalysis'])->defaults('role', 'user')->name('spmi-ami');
        Route::get('/{slug}', [PreviewController::class, 'placeholder'])->where('slug', 'mou|pks|ia|analisis|spmi-ami|petunjuk')->defaults('role', 'user')->name('placeholder');
    });

    Route::group(['middleware' => 'check.auth'], function () {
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
            ->name('modul-c.komentar.tindaklanjuti');
    });
});
