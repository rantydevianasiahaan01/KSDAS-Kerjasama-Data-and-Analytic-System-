<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Wajib login untuk API internal yang dipanggil FE dari domain yang sama (mis. /api/modul-b/*).
 *
 * Memakai sesi login yang sama dengan check.auth (Master Admin lokal, akun demo, SSO), tetapi
 * membalas JSON 401 alih-alih redirect ke halaman login. Mengisi attribute `auth` sehingga bisa
 * diikuti role:<peran>. Route harus sudah memakai StartSession (sesi dibaca dari cookie).
 */
class ApiSessionAuthMiddleware
{
    public const MESSAGE = 'Sesi login tidak ditemukan atau sudah berakhir. Silakan masuk kembali.';

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $auth = app(CheckAuthMiddleware::class)->resolveSessionAuth();

        if ($auth === null) {
            return response()->json([
                'success' => false,
                'message' => self::MESSAGE,
                'data' => null,
                'meta' => (object) [],
            ], 401);
        }

        if (isset($auth->is_active) && $auth->is_active === false) {
            return response()->json([
                'success' => false,
                'message' => CheckAuthMiddleware::DEACTIVATED_MESSAGE,
                'data' => null,
                'meta' => (object) [],
            ], 403);
        }

        if (! empty($auth->limited_access)) {
            return response()->json([
                'success' => false,
                'message' => CheckAuthMiddleware::LIMITED_ACCESS_MESSAGE,
                'data' => null,
                'meta' => (object) [],
            ], 403);
        }

        $request->attributes->set('auth', $auth);

        return $next($request);
    }
}
