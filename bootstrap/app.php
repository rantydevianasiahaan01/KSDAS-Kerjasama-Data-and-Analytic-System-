<?php

use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Application;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__ . '/../routes/api.php',
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'check.auth' => \App\Http\Middleware\CheckAuthMiddleware::class,
            'api.check.auth' => \App\Http\Middleware\ApiCheckTokenMiddleware::class,
            'role' => \App\Http\Middleware\RoleMiddleware::class,
        ]);

        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Khusus api buat json
        $exceptions->renderable(function (Throwable $e, $request) {
            if ($request->is('api/*')) {
                $status = 500;
                if ($e instanceof HttpExceptionInterface) {
                    // abort(403) dkk. menyimpan status di getStatusCode(), bukan getCode().
                    $status = $e->getStatusCode();
                } elseif (method_exists($e, 'getCode') && is_int($e->getCode()) && $e->getCode() >= 400 && $e->getCode() < 600) {
                    $status = $e->getCode();
                }
                return response()->json([
                    'status' => 'error',
                    'message' => $e->getMessage(),
                    'details' => config('app.debug') ? [
                        'file' => $e->getFile(),
                        'line' => $e->getLine(),
                        'trace' => $e->getTrace(),
                    ] : null,
                ], $status);
            }
        });
    })
    ->create();
