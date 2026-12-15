<?php

namespace App\Http\Middleware;

use App\Helper\DemoAuthHelper;
use App\Helper\ToolsHelper;
use App\Http\Api\UserApi;
use App\Services\CrossModuleSyncService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Closure;

class CheckAuthMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $auth = $this->resolveSessionAuth();
        if ($auth !== null) {
            $request->attributes->set('auth', $auth);

            return $next($request);
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            $message = 'Sesi login tidak ditemukan atau sudah berakhir. Silakan masuk kembali.';

            return response()->json(['success' => false, 'status' => 'error', 'message' => $message], 401);
        }

        return redirect()->route('auth.login');
    }

    /**
     * Resolusi sesi login aktif tanpa redirect (dipakai halaman terbuka Modul B dan API internal).
     */
    public function resolveSessionAuth(): ?object
    {
        // Login dummy (hanya bila config ksdas.demo_login aktif).
        if ($demoUser = DemoAuthHelper::user()) {
            // Komentar, notifikasi, dan riwayat butuh baris di `users`; migrate:fresh menghapusnya.
            app(CrossModuleSyncService::class)->ensureAuthUserSynced($demoUser);

            return $demoUser;
        }

        $authToken = ToolsHelper::getAuthToken();
        if (empty($authToken)) {
            return null;
        }

        $response = UserApi::getMe($authToken);
        if (! isset($response->data->user)) {
            return null;
        }

        $auth = $response->data->user;
        $auth->photo = $auth->photo ?? '/assets/images/profile/' . (($auth->gender ?? '') === 'F' ? 'F' : 'M') . '.avif';

        $this->syncHakAkses($auth);

        return $auth;
    }

    private function syncHakAkses(object $auth): void
    {
        $record = app(CrossModuleSyncService::class)->syncExternalAuth($auth);
        if (! $record) {
            $auth->akses = $auth->akses ?? [];
            $auth->is_master_admin = (bool) ($auth->is_master_admin ?? false);
        }
    }
}
