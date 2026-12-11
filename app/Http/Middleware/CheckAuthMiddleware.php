<?php

namespace App\Http\Middleware;

use App\Helper\DemoAuthHelper;
use App\Helper\ToolsHelper;
use App\Http\Api\UserApi;
use App\Models\HakAksesModel;
use App\Services\CrossModuleSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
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
        // Login lokal Master Admin (NIM + password di m_hak_akses).
        if (($masterId = session('ksdas_master_admin_id')) && Schema::hasTable('m_hak_akses')) {
            $record = HakAksesModel::where('id', $masterId)
                ->where('is_master_admin', true)
                ->where('status', 'active')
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
        if (! Schema::hasTable('m_hak_akses')) {
            $auth->akses = $auth->akses ?? [];
            $auth->is_master_admin = (bool) ($auth->is_master_admin ?? false);

            return;
        }

        if (! Schema::hasColumn('m_hak_akses', 'nim')) {
            $akses = Str::isUuid((string) ($auth->id ?? ''))
                ? HakAksesModel::where('user_id', $auth->id)->first()
                : null;
            $auth->akses = isset($akses->akses) ? array_values(array_filter(explode(',', $akses->akses))) : [];
            $auth->is_master_admin = false;

            return;
        }

        $rawUserId = isset($auth->id) ? (string) $auth->id : '';
        $userId = Str::isUuid($rawUserId) ? $rawUserId : null;
        $nim = ! empty($auth->nim) ? trim((string) $auth->nim) : null;
        $username = ! empty($auth->username) ? trim((string) $auth->username) : null;
        $name = ! empty($auth->name) ? trim((string) $auth->name) : ($username ?? $nim ?? 'Pengguna SDI');
        $email = ! empty($auth->email) ? trim((string) $auth->email) : null;

        if (! $userId && ! $nim && ! $username) {
            $auth->akses = [];
            $auth->is_master_admin = false;

            return;
        }

        $record = HakAksesModel::query()
            ->where(function ($query) use ($userId, $nim, $username) {
                if ($userId) {
                    $query->orWhere('user_id', $userId);
                }
                if ($nim) {
                    $query->orWhereRaw('LOWER(nim) = ?', [strtolower($nim)]);
                }
                if ($username) {
                    $query->orWhereRaw('LOWER(username) = ?', [strtolower($username)])
                        ->orWhereRaw('LOWER(nim) = ?', [strtolower($username)]);
                }
            })
            ->first();

        if (! $record) {
            $hasSdiAdmin = in_array('Admin', $auth->roles ?? [], true) || in_array('Super.Admin', $auth->roles ?? [], true);
            $record = HakAksesModel::create([
                'id' => Str::uuid()->toString(),
                'user_id' => $userId,
                'nim' => $nim,
                'username' => $username,
                'name' => $name,
                'email' => $email,
                'akses' => $hasSdiAdmin ? 'Kerjasama.Admin' : '',
                'peran' => $hasSdiAdmin ? 'admin' : 'pegawai',
                'jabatan' => $hasSdiAdmin ? 'Admin Kerja Sama' : 'Pengguna SDI',
                'cakupan' => $hasSdiAdmin ? 'Seluruh Institusi' : 'Sesuai unit kerja',
                'status' => 'active',
                'is_master_admin' => false,
            ]);
        } else {
            $updates = array_filter([
                'user_id' => $record->user_id ?: $userId,
                'nim' => $record->nim ?: $nim,
                'username' => $username ?: $record->username,
                'name' => $name ?: $record->name,
                'email' => $email ?: $record->email,
            ], fn ($v) => $v !== null && $v !== '');

            if ($updates !== []) {
                $record->update($updates);
            }
        }

        $syncedUserId = app(CrossModuleSyncService::class)->syncHakAkses($record->fresh());
        if (empty($auth->id) || ! Str::isUuid((string) $auth->id)) {
            $auth->id = $syncedUserId;
        }

        $isActive = ($record->status ?? 'active') === 'active';
        $aksesList = $isActive
            ? array_values(array_filter(array_map('trim', explode(',', (string) $record->akses))))
            : [];

        if ($isActive && $record->is_master_admin && ! in_array('Kerjasama.Admin', $aksesList, true)) {
            $aksesList[] = 'Kerjasama.Admin';
        }

        $auth->akses = $aksesList;
        $auth->is_master_admin = $isActive && (bool) $record->is_master_admin;
    }
}
