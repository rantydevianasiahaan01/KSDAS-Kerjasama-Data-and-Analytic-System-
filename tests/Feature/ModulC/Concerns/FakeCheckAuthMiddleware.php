<?php

namespace Tests\Feature\ModulC\Concerns;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pengganti CheckAuthMiddleware di tes (yang asli memanggil API SSO): mengisi attribute `auth`
 * dari $auth, atau mengalihkan ke halaman login bila belum login, sama seperti middleware asli.
 * Dipasang lewat trait LoginUji.
 */
class FakeCheckAuthMiddleware
{
    public static ?object $auth = null;

    public function handle(Request $request, Closure $next): Response
    {
        if (self::$auth === null) {
            return redirect()->route('auth.login');
        }

        $request->attributes->set('auth', self::$auth);

        return $next($request);
    }
}
