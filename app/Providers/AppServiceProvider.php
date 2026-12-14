<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (app()->environment('remote') || env('FORCE_HTTPS', false)) {
            URL::forceScheme('https');
        }

        if ($caBundle = config('sdi.http_ca_bundle')) {
            Http::globalOptions(['verify' => $caBundle]);
        }

        RateLimiter::for('req-limit', function ($request) {
            return Limit::perMinutes(5, 200)  // 200 requests per 5 minutes
                ->by($request->auth?->id ?: $request->ip())
                ->response(function ($request, array $headers) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Terlalu banyak percobaan. Silakan coba lagi dalam 5 menit.',
                        'retry_after' => $headers['Retry-After'] ?? null,
                    ], 429);
                });
        });
    }
}
