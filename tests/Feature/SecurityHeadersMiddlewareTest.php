<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Vite;
use Tests\TestCase;

class SecurityHeadersMiddlewareTest extends TestCase
{
    public function test_csp_header_allows_blob_iframe_for_pdf_preview(): void
    {
        $response = $this->get('/auth/login')->assertOk();

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $csp = (string) $response->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("frame-src 'self' blob:", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
    }

    public function test_csp_header_is_skipped_when_vite_dev_server_is_running_hot(): void
    {
        $hotFile = storage_path('framework/testing-vite-hot');
        file_put_contents($hotFile, 'http://127.0.0.1:5173');

        try {
            Vite::useHotFile($hotFile);

            $response = $this->get('/auth/login')->assertOk();

            $response->assertHeader('X-Content-Type-Options', 'nosniff');
            $this->assertFalse($response->headers->has('Content-Security-Policy'));
        } finally {
            Vite::useHotFile(public_path('hot'));
            @unlink($hotFile);
        }
    }
}
