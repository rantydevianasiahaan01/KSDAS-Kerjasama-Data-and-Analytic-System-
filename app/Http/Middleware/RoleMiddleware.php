<?php

namespace App\Http\Middleware;

use App\Helper\ToolsHelper;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Otorisasi per peran (RBAC). Dipasang SETELAH check.auth / api.check.auth, yang mengisi attribute `auth`:
 *
 *   Route::middleware(['check.auth', 'role:admin'])
 *   Route::middleware(['check.auth', 'role:admin,kaprodi'])   // salah satu peran cukup
 *
 * Sumber peran:
 *   admin      : is_master_admin atau ToolsHelper::hasFullMenuAccess (role SDI + akses lokal), sama dengan menu admin
 *   peran lain : role dari API SDI, digabung peran akun lokal yang aktif (users.role_id)
 *
 * auth->peran sengaja tidak dipakai: nilainya tetap terisi walau akun sudah dinonaktifkan, sedangkan
 * roles & akses dikosongkan (CrossModuleSyncService::syncExternalAuth).
 *
 * Batas prodi/fakultas tetap diperiksa di controller (ProdiScope, ModulCAccess).
 */
class RoleMiddleware
{
    public const MESSAGE = 'Anda tidak memiliki hak akses untuk menjalankan tindakan ini.';

    private const ADMIN = 'admin';

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $allowed = self::normalize($roles);
        if ($allowed === []) {
            throw new InvalidArgumentException('Middleware role membutuhkan minimal satu peran, mis. role:admin.');
        }

        $auth = $request->attributes->get('auth');
        if (is_object($auth) && $this->isAllowed($auth, $allowed)) {
            return $next($request);
        }

        return $this->deny($request);
    }

    /**
     * @param  list<string>  $allowed
     */
    private function isAllowed(object $auth, array $allowed): bool
    {
        if (in_array(self::ADMIN, $allowed, true)
            && (! empty($auth->is_master_admin) || ToolsHelper::hasFullMenuAccess($auth->roles ?? [], $auth->akses ?? []))) {
            return true;
        }

        // Admin hanya ditentukan oleh pemeriksaan di atas, bukan dari nama peran.
        $others = array_values(array_diff($allowed, [self::ADMIN]));
        if ($others === []) {
            return false;
        }

        return array_intersect($others, self::normalize((array) ($auth->roles ?? []))) !== []
            || in_array($this->localRole($auth), $others, true);
    }

    /** Peran akun lokal (users.role_id) selama akunnya aktif. */
    private function localRole(object $auth): ?string
    {
        $id = $auth->id ?? null;
        if (! is_string($id) || ! Str::isUuid($id)) {
            return null;
        }

        $role = DB::table('users as u')
            ->join('roles as r', 'r.id', '=', 'u.role_id')
            ->where('u.id', $id)
            ->where('u.is_active', true)
            ->value('r.name');

        return $role === null ? null : strtolower(trim((string) $role));
    }

    /**
     * Halaman admin dialihkan ke dashboard user (perilaku lama KsdasController); selain itu 403.
     * Respons JSON dibuat langsung agar bentuknya sama untuk api/* dan web.
     */
    private function deny(Request $request): Response
    {
        // API Modul B memakai format respons sendiri {success, message, data, meta}, sama dengan 401
        // (ApiSessionAuthMiddleware) dan galat controller Modul B (temuan SQA 15/12). Modul lain tetap format lama.
        if ($request->is('api/modul-b', 'api/modul-b/*')) {
            return response()->json([
                'success' => false,
                'message' => self::MESSAGE,
                'data' => null,
                'meta' => (object) [],
            ], 403);
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['ok' => false, 'status' => 'error', 'message' => self::MESSAGE], 403);
        }

        if ($request->isMethod('GET') && $request->routeIs('admin.*', 'preview.modul-b.admin.*')) {
            return redirect()->route('user.dashboard');
        }

        abort(403, self::MESSAGE);
    }

    /**
     * @param  array<mixed>  $roles
     * @return list<string>
     */
    private static function normalize(array $roles): array
    {
        $names = array_map(fn ($role) => strtolower(trim($role)), array_filter($roles, 'is_string'));

        return array_values(array_unique(array_filter($names, fn (string $name) => $name !== '')));
    }
}
