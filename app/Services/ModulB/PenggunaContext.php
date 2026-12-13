<?php

namespace App\Services\ModulB;

use App\Helper\ToolsHelper;
use App\Http\Middleware\ApiSessionAuthMiddleware;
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
     * Mengambil ID pengguna aktif untuk kolom dibuat_oleh / pengguna_id, HANYA dari sesi login:
     * 1. User login (CheckAuthMiddleware -> attribute `auth`) yang ditautkan via pengguna.user_id
     * 2. User terautentikasi Laravel ($request->user())
     *
     * Audit keamanan Modul B: identitas tidak lagi diambil dari header X-Pengguna-Id, input
     * dibuat_oleh / pengguna_id, atau "pengguna pertama", karena klien bisa memalsukannya.
     * Tanpa sesi login yang bisa dipetakan ke tabel `pengguna` dibalas 401.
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
        if ($authUser && isset($authUser->id) && is_numeric($authUser->id) && Pengguna::whereKey((int) $authUser->id)->exists()) {
            return (int) $authUser->id;
        }

        abort(401, ApiSessionAuthMiddleware::MESSAGE);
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
