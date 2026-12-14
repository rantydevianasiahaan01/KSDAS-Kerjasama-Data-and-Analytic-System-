<?php

namespace App\Http\Middleware;

use App\Helper\DemoAuthHelper;
use App\Helper\ToolsHelper;
use App\Http\Api\UserApi;
use App\Models\HakAksesModel;
use App\Services\CrossModuleSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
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

        return redirect()->route('auth.login');
    }

    /**
     * Resolusi sesi login aktif tanpa redirect (dipakai halaman terbuka Modul B dan API internal).
     */
    public function resolveSessionAuth(): ?object
    {
        // Login lokal Master Admin (NIM + password di users).
        if (($masterId = session('ksdas_master_admin_id')) && Schema::hasTable('users')) {
            $record = HakAksesModel::where('id', $masterId)
                ->where('is_master_admin', true)
                ->where('is_active', true)
                ->first();

            if ($record) {
                $syncedUserId = app(CrossModuleSyncService::class)->syncHakAkses($record);

                return (object) [
                    'id' => $syncedUserId,
                    'hak_akses_id' => $record->id,
                    'name' => $record->name ?: "Master Admin ({$record->nim})",
                    'username' => $record->username ?: $record->nim,
                    'nim' => $record->nim,
                    'email' => $record->email,
                    'roles' => ['Admin'],
                    'akses' => ['Kerjasama.Admin'],
                    'photo' => '/assets/images/profile/M.jpg',
                    'is_master_admin' => true,
                    'is_local_master_login' => true,
                ];
            }

            session()->forget('ksdas_master_admin_id');
        }

        // Login dummy (hanya bila config ksdas.demo_login aktif).
        if ($demoUser = DemoAuthHelper::user()) {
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
        $auth->photo = $auth->photo ?? '/assets/images/profile/' . (($auth->gender ?? '') === 'F' ? 'F' : 'M') . '.jpg';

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
