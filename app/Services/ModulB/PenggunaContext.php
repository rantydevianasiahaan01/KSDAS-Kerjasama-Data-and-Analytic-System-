<?php

namespace App\Services\ModulB;

use App\Helper\ToolsHelper;
use App\Http\Middleware\CheckAuthMiddleware;
use App\Models\ModulB\Pengguna;
use App\Services\CrossModuleSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PenggunaContext
{
    /**
     * Mengambil ID pengguna aktif untuk kolom dibuat_oleh / pengguna_id.
     * Urutan prioritas:
     * 1. User login Modul A (CheckAuthMiddleware -> attributes->get('auth')) yang ditautkan via pengguna.user_id
     * 2. User terautentikasi Laravel ($request->user())
     * 3. Header X-Pengguna-Id atau input dibuat_oleh / pengguna_id
     * 4. Pengguna stub pertama di tabel `pengguna` (fallback development/testing)
     */
    public function resolveId(Request $request): int
    {
        $auth = $this->resolveAuth($request);
        if (is_object($auth) && ! empty($auth->id) && Schema::hasColumn('pengguna', 'user_id')) {
            $userUuid = (string) $auth->id;
            if (Str::isUuid($userUuid) && Schema::hasTable('users')) {
                $sync = app(CrossModuleSyncService::class);
                $sync->ensureAuthUserSynced($auth);

                $existing = Pengguna::query()->where('user_id', $userUuid)->first();
                if ($existing) {
                    return (int) $existing->id;
                }

                if (DB::table('users')->where('id', $userUuid)->exists()) {
                    $isAdmin = ToolsHelper::hasFullMenuAccess($auth->roles ?? [], $auth->akses ?? [])
                        || ! empty($auth->is_master_admin);
                    $userRow = DB::table('users')->where('id', $userUuid)->first();

                    return $sync->upsertPenggunaRow(
                        $userUuid,
                        trim((string) ($auth->name ?? ($userRow->name ?? 'Pengguna SDI'))) ?: 'Pengguna SDI',
                        $isAdmin,
                        isset($userRow->position) && $userRow->position !== '' ? (string) $userRow->position : null,
                        isset($userRow->faculty_id) && $userRow->faculty_id ? (string) $userRow->faculty_id : null,
                        isset($userRow->prodi_id) && $userRow->prodi_id ? (string) $userRow->prodi_id : null,
                    );
                }
            }
        }

        $authUser = $request->user();
        if ($authUser && isset($authUser->id) && Pengguna::whereKey($authUser->id)->exists()) {
            return (int) $authUser->id;
        }

        $candidate = $request->header('X-Pengguna-Id')
            ?? $request->input('dibuat_oleh')
            ?? $request->input('pengguna_id');

        if ($candidate !== null && is_numeric($candidate)) {
            $id = (int) $candidate;
            if (Pengguna::whereKey($id)->exists()) {
                return $id;
            }
        }

        $default = Pengguna::query()->orderBy('id')->first();
        if ($default) {
            return (int) $default->id;
        }

        $created = Pengguna::create([
            'nama' => 'Admin Kerjasama IT Del',
            'peran' => 'Admin',
        ]);

        return (int) $created->id;
    }

    /**
     * Mengambil UUID users.id untuk pencatatan audit_logs.
     */
    public function resolveUserUuid(Request $request, ?int $penggunaId = null): ?string
    {
        $auth = $this->resolveAuth($request);
        if (is_object($auth) && ! empty($auth->id) && Str::isUuid((string) $auth->id)) {
            return (string) $auth->id;
        }

        if ($penggunaId !== null && Schema::hasColumn('pengguna', 'user_id')) {
            $uuid = Pengguna::query()->whereKey($penggunaId)->value('user_id');
            if ($uuid && Str::isUuid((string) $uuid)) {
                return (string) $uuid;
            }
        }

        return null;
    }

    private function resolveAuth(Request $request): ?object
    {
        $auth = $request->attributes->get('auth');
        if (is_object($auth)) {
            return $auth;
        }

        if (! $request->hasSession()) {
            return null;
        }

        $resolved = app(CheckAuthMiddleware::class)->resolveSessionAuth();
        if ($resolved !== null) {
            $request->attributes->set('auth', $resolved);
        }

        return $resolved;
    }
}
