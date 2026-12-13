<?php

namespace App\Http\Middleware;

use App\Helper\DemoAuthHelper;
use App\Helper\ToolsHelper;
use App\Http\Api\UserApi;
use App\Models\HakAksesModel;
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
        // Login lokal Master Admin (NIM + password di m_hak_akses).
        if ($masterId = session('ksdas_master_admin_id')) {
            $record = HakAksesModel::where('id', $masterId)
                ->where('is_master_admin', true)
                ->where('status', 'active')
                ->first();

            if ($record) {
                $request->attributes->set('auth', (object) [
                    'id' => $record->user_id ?: $record->id,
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
                ]);

                return $next($request);
            }

            session()->forget('ksdas_master_admin_id');
        }

        // Login dummy (hanya bila config ksdas.demo_login aktif).
        if ($demoUser = DemoAuthHelper::user()) {
            $request->attributes->set('auth', $demoUser);
            return $next($request);
        }

        $authToken = ToolsHelper::getAuthToken();
        if (empty($authToken)) {
            // Redirect to login page if auth token is not set
            return redirect()->route('auth.login');
        }

        $response = UserApi::getMe($authToken);

        if (!isset($response->data->user)) {
            // If the token is invalid, redirect to login page
            return redirect()->route('auth.login');
        }

        $auth = $response->data->user;
        $auth->photo = $auth->photo ?? '/assets/images/profile/' . (($auth->gender ?? '') === 'F' ? 'F' : 'M') . '.jpg';

        $this->syncHakAkses($auth);

        $request->attributes->set('auth', $auth);
        return $next($request);
    }

    private function syncHakAkses(object $auth): void
    {
        if (! Schema::hasColumn('m_hak_akses', 'nim')) {
            $akses = HakAksesModel::where('user_id', $auth->id)->first();
            $auth->akses = isset($akses->akses) ? array_values(array_filter(explode(',', $akses->akses))) : [];
            $auth->is_master_admin = false;

            return;
        }

        $userId = $auth->id ?? null;
        $nim = ! empty($auth->nim) ? trim((string) $auth->nim) : null;
        $username = ! empty($auth->username) ? trim((string) $auth->username) : null;
        $name = ! empty($auth->name) ? trim((string) $auth->name) : ($username ?? $nim ?? 'Pengguna SDI');
        $email = ! empty($auth->email) ? trim((string) $auth->email) : null;

        $record = HakAksesModel::query()
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->when($nim, fn ($q) => $q->orWhereRaw('LOWER(nim) = ?', [strtolower($nim)]))
            ->when($username, fn ($q) => $q->orWhereRaw('LOWER(username) = ?', [strtolower($username)])->orWhereRaw('LOWER(nim) = ?', [strtolower($username)]))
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

        $isActive = ($record->status ?? 'active') === 'active';
        $aksesList = $isActive
            ? array_values(array_filter(array_map('trim', explode(',', (string) $record->akses))))
            : [];

        if ($isActive && $record->is_master_admin && ! in_array('Kerjasama.Admin', $aksesList, true)) {
            $aksesList[] = 'Kerjasama.Admin';
        }

        $auth->akses = $aksesList;
        $auth->peran = $isActive ? $record->peran : null;
        $auth->is_master_admin = $isActive && (bool) $record->is_master_admin;
    }
}
