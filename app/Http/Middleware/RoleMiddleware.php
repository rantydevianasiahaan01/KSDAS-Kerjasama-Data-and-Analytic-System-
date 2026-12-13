<?php

namespace App\Http\Middleware;

use App\Helper\ToolsHelper;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Otorisasi per route: `role:admin` atau `role:admin,kaprodi` (cukup salah satu cocok).
 * Dipasang setelah check.auth / api.check.auth, yang mengisi atribut request `auth`.
 */
class RoleMiddleware
{
    private const DENIED = 'Anda tidak memiliki hak akses untuk menjalankan tindakan ini.';

    /**
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $auth = $request->attributes->get('auth');

        if (is_object($auth) && $this->hasAnyRole($auth, $roles)) {
            return $next($request);
        }

        // Halaman yang dibuka langsung di browser dialihkan; API dan aksi tulis mendapat 403.
        if (is_object($auth) && $request->isMethodSafe() && ! $request->expectsJson() && ! $request->is('api/*')) {
            return redirect()->route('user.dashboard');
        }

        abort(403, self::DENIED);
    }

    /**
     * @param  array<int, string>  $allowed
     */
    private function hasAnyRole(object $auth, array $allowed): bool
    {
        $allowed = $this->normalize($allowed);

        if (in_array('admin', $allowed, true) && $this->isAdmin($auth)) {
            return true;
        }

        // `admin` sengaja tidak dicocokkan lewat nama: `peran` hanyalah label, dan akun
        // berperan admin tetap bisa diberi akses "user" pada halaman Hak Akses.
        $named = array_diff($allowed, ['admin']);
        $owned = $this->normalize([...(array) ($auth->roles ?? []), $auth->peran ?? null]);

        return array_intersect($named, $owned) !== [];
    }

    private function isAdmin(object $auth): bool
    {
        return ToolsHelper::hasFullMenuAccess($auth->roles ?? [], $auth->akses ?? [])
            || ($auth->is_master_admin ?? false) === true;
    }

    /**
     * @param  array<int, mixed>  $roles
     * @return array<int, string>
     */
    private function normalize(array $roles): array
    {
        $names = array_map(fn ($role) => is_string($role) ? strtolower(trim($role)) : '', $roles);

        return array_values(array_filter($names, fn (string $name) => $name !== ''));
    }
}
