<?php

use App\Http\Controllers\AppController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GateController;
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

    Route::group(['prefix' => 'sso'], function () {
        Route::get('/callback', [AuthController::class, 'ssoCallback'])->name('sso.callback');
    });

    Route::group(['prefix' => 'auth'], function () {
        Route::get('/login/redirect/{redirectToken}', [AuthController::class, 'loginRedirect'])->name('auth.login.redirect');
        Route::get('/register', [AuthController::class, 'register'])->name('auth.register');
        Route::get('/login', [AuthController::class, 'login'])->name('auth.login');
        Route::get('/openid/login', [AuthController::class, 'oidcLogin'])->name('auth.openid.login');
        Route::get('/openid/callback', [AuthController::class, 'oidcCallback'])->name('auth.openid.callback');
        Route::get('/login/qrcode', [AuthController::class, 'loginQRCode'])->name('auth.login.qrcode');
        Route::get('/totp', [AuthController::class, 'totp'])->name('auth.totp');
        Route::get('/logout', [AuthController::class, 'logout'])->name('auth.logout');
    });

    Route::group(['prefix' => 'legal'], function () {
        Route::get('/privacy', [AppController::class, 'privacy'])->name('legal.privacy');
        Route::get('/terms', [AppController::class, 'terms'])->name('legal.terms');
    });

    // Referensi design tokens untuk pengembangan UI.
    Route::get('/dev/tokens', [PreviewController::class, 'tokens'])->name('preview.tokens');

    Route::group(['middleware' => 'check.auth'], function () {
        Route::patch('/module-a/notifications/{notificationId}/read', [ModuleANotificationController::class, 'markRead'])
            ->name('module-a.notifications.read');

        Route::group(['prefix' => 'app'], function () {
            Route::get('/beranda', [AppController::class, 'umumBeranda'])->name('app.beranda');
            Route::get('/hak-akses', [AppController::class, 'hakAkses'])->name('app.hak-akses');
            Route::get('/profile', [AppController::class, 'profile'])->name('app.profile');
        });

        Route::group(['prefix' => 'gate'], function () {
            Route::get('/tutorial/{id}', [GateController::class, 'tutorial'])->name('gate.tutorial');
        });

        // Halaman setelah login: frontend React dibungkus Livewire dengan backend Laravel.
        // Admin di /admin/* (resources/js/pages/admin), user di /* (resources/js/pages/user).
        Route::prefix('admin')->name('admin.')->group(function () {
            Route::get('/dashboard', [KsdasController::class, 'adminDashboard'])->name('dashboard');
            Route::get('/hak-akses', [KsdasController::class, 'hakAkses'])->name('hak-akses');
            Route::get('/riwayat', [KsdasController::class, 'riwayat'])->name('riwayat');
            Route::get('/struktur-organisasi', [KsdasController::class, 'strukturOrganisasi'])->defaults('role', 'admin')->name('struktur-organisasi');
            Route::get('/panduan-sop', [KsdasController::class, 'panduanSop'])->defaults('role', 'admin')->name('panduan-sop');
            Route::get('/{slug}', [KsdasController::class, 'placeholder'])->where('slug', 'mou|pks|ia|analisis')->defaults('role', 'admin')->name('placeholder');
        });

        Route::name('user.')->group(function () {
            Route::get('/dashboard', [KsdasController::class, 'userDashboard'])->name('dashboard');
            Route::get('/struktur-organisasi', [KsdasController::class, 'strukturOrganisasi'])->defaults('role', 'user')->name('struktur-organisasi');
            Route::get('/panduan-sop', [KsdasController::class, 'panduanSop'])->defaults('role', 'user')->name('panduan-sop');
            Route::get('/{slug}', [KsdasController::class, 'placeholder'])->where('slug', 'mou|pks|ia|analisis|spmi-ami|petunjuk')->defaults('role', 'user')->name('placeholder');
        });
    });
});
