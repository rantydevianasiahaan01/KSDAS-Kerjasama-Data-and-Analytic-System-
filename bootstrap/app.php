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
            'api.session.auth' => \App\Http\Middleware\ApiSessionAuthMiddleware::class,
            'role' => \App\Http\Middleware\RoleMiddleware::class,
        ]);

        $middleware->append(\App\Http\Middleware\SecurityHeadersMiddleware::class);
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Khusus api buat json
        $exceptions->renderable(function (Throwable $e, $request) {
            if ($request->is('api/modul-b/*') || $request->is('api/modul-b')) {
                if ($e instanceof \Illuminate\Validation\ValidationException) {
                    return response()->json([
                        'success' => false,
                        'message' => $e->getMessage() ?: 'Data yang dikirim tidak valid.',
                        'data' => null,
                        'meta' => (object) [],
                        'errors' => $e->errors(),
                    ], 422);
                }

                if ($e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException
                    || $e instanceof \Symfony\Component\HttpKernel\Exception\NotFoundHttpException) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Data tidak ditemukan.',
                        'data' => null,
                        'meta' => (object) [],
                    ], 404);
                }

                if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
                    return response()->json([
                        'success' => false,
                        'message' => $e->getMessage() ?: 'Permintaan tidak dapat diproses.',
                        'data' => null,
                        'meta' => (object) [],
                    ], $e->getStatusCode());
                }

                if ($e instanceof \Illuminate\Database\QueryException || $e instanceof \PDOException) {
                    $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
                    if (in_array($sqlState, ['23001', '23505', '23503', '23514', 'P0001'], true)) {
                        $rawMessage = $e->errorInfo[2] ?? $e->getMessage();
                        // Ambil pesan bersih dari PostgreSQL RAISE EXCEPTION bila ada
                        if (preg_match('/ERROR:\s*(.+?)(?:\n|CONTEXT:|$)/s', (string) $rawMessage, $m)) {
                            $rawMessage = trim($m[1]);
                        }
                        return response()->json([
                            'success' => false,
                            'message' => $rawMessage,
                            'data' => null,
                            'meta' => (object) [],
                        ], $sqlState === '23505' ? 409 : 422);
                    }
                }
            }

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
