<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OidcLoginTest extends TestCase
{
    private const ISSUER = 'https://sdi.test/api/openId';

    private const CLIENT = 'client-abc';

    private $key;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config([
            'sdi.oidc_issuer' => self::ISSUER,
            'sdi.oidc_client_id' => self::CLIENT,
            'sdi.oidc_client_secret' => 'secret',
            'sdi.oidc_redirect_uri' => 'http://127.0.0.1:8000/auth/openid/callback',
            'sdi.oidc_client_auth' => 'post',
            'sdi.api_users_url' => 'http://users.test/api/v1',
            'ksdas.demo_login' => false,
        ]);
        $this->key = openssl_pkey_get_private(file_get_contents(__DIR__.'/../Fixtures/oidc-test-private.pem'));
    }

    private function b64(string $v): string
    {
        return rtrim(strtr(base64_encode($v), '+/', '-_'), '=');
    }

    private function idToken(string $nonce, array $override = []): string
    {
        $claims = $override + ['iss' => self::ISSUER, 'aud' => [self::CLIENT], 'sub' => 'u-1', 'exp' => time() + 600, 'nonce' => $nonce];
        $in = $this->b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT', 'kid' => 'login-openid'])).'.'.$this->b64(json_encode($claims));
        openssl_sign($in, $sig, $this->key, OPENSSL_ALGO_SHA256);

        return $in.'.'.$this->b64($sig);
    }

    private function fakeIdp(string $nonce, array $claimOverride = [], int $tokenStatus = 200): void
    {
        $d = openssl_pkey_get_details($this->key)['rsa'];
        Http::fake([
            'sdi.test/api/openId/.well-known/openid-configuration' => Http::response([
                'issuer' => self::ISSUER,
                'authorization_endpoint' => self::ISSUER.'/authorize',
                'token_endpoint' => self::ISSUER.'/token',
                'jwks_uri' => self::ISSUER.'/jwks',
            ]),
            'sdi.test/api/openId/jwks' => Http::response(['keys' => [[
                'kid' => 'login-openid', 'kty' => 'RSA', 'alg' => 'RS256', 'use' => 'sig',
                'n' => $this->b64($d['n']), 'e' => $this->b64($d['e']),
            ]]]),
            'sdi.test/api/openId/token' => Http::response(
                $tokenStatus === 200
                    ? ['access_token' => 'AT-1', 'id_token' => $this->idToken($nonce, $claimOverride), 'token_type' => 'Bearer']
                    : ['error' => 'invalid_grant'],
                $tokenStatus,
            ),
            'users.test/*' => Http::response(['status' => 'success', 'data' => ['user' => ['id' => 'u-1', 'name' => 'Uji', 'roles' => []]]]),
        ]);
    }

    /** Jalankan langkah 1 dan kembalikan [state, nonce] yang tersimpan di sesi. */
    private function startLogin(): array
    {
        Http::fake([
            'sdi.test/api/openId/.well-known/openid-configuration' => Http::response([
                'issuer' => self::ISSUER,
                'authorization_endpoint' => self::ISSUER.'/authorize',
                'token_endpoint' => self::ISSUER.'/token',
                'jwks_uri' => self::ISSUER.'/jwks',
            ]),
        ]);
        $res = $this->get('/auth/openid/login');
        $res->assertRedirect();
        $url = $res->headers->get('Location');
        parse_str(parse_url($url, PHP_URL_QUERY), $q);

        $this->assertStringStartsWith(self::ISSUER.'/authorize?', $url);
        $this->assertSame('S256', $q['code_challenge_method']);
        $this->assertSame(self::CLIENT, $q['client_id']);
        $this->assertSame('code', $q['response_type']);
        $this->assertNotEmpty($q['code_challenge']);
        $saved = session('oidc_login');
        $this->assertSame($saved['state'], $q['state']);
        $this->assertSame($saved['nonce'], $q['nonce']);

        return [$saved['state'], $saved['nonce']];
    }

    public function test_start_redirects_to_idp_with_pkce_and_stores_session(): void
    {
        $this->startLogin();
    }

    public function test_happy_path_creates_app_session(): void
    {
        [$state, $nonce] = $this->startLogin();
        $this->fakeIdp($nonce);

        $this->get('/auth/openid/callback?code=abc&state='.$state)->assertRedirect(route('app.beranda'));

        $this->assertSame('AT-1', session('auth_token'));
        $this->assertNull(session('oidc_login'), 'data OIDC sementara harus dihapus');
    }

    /** Gangguan koneksi sesaat ke SDI dicoba sekali lagi; bila tetap gagal, pesan & jenis galatnya dicatat. */
    public function test_connection_failure_is_retried_once(): void
    {
        foreach ([1 => true, 2 => false] as $failures => $succeeds) {
            session()->flush();
            Http::swap(new \Illuminate\Http\Client\Factory);
            [$state, $nonce] = $this->startLogin();
            $calls = 0;
            Http::fake(function ($request) use (&$calls, $failures) {
                if (str_ends_with($request->url(), '/token') && ++$calls <= $failures) {
                    throw new \Illuminate\Http\Client\ConnectionException('cURL error 28: Connection timed out');
                }
            });
            $this->fakeIdp($nonce);

            $this->get('/auth/openid/callback?code=abc&state='.$state)
                ->assertRedirect(route($succeeds ? 'app.beranda' : 'auth.login'));
            $this->assertSame(2, $calls);
        }
    }

    public function test_state_mismatch_is_rejected(): void
    {
        [, $nonce] = $this->startLogin();
        $this->fakeIdp($nonce);

        $this->get('/auth/openid/callback?code=abc&state=salah')->assertRedirect(route('auth.login'));
        $this->assertEmpty(session('auth_token'));
    }

    public function test_callback_without_prior_login_is_rejected(): void
    {
        $this->get('/auth/openid/callback?code=abc&state=x')->assertRedirect(route('auth.login'));
        $this->assertEmpty(session('auth_token'));
    }

    public function test_idp_error_param_is_rejected(): void
    {
        [$state] = $this->startLogin();
        $this->get('/auth/openid/callback?error=access_denied&state='.$state)->assertRedirect(route('auth.login'));
        $this->assertEmpty(session('auth_token'));
    }

    public function test_wrong_nonce_in_id_token_is_rejected(): void
    {
        [$state] = $this->startLogin();
        $this->fakeIdp('nonce-lain');

        $this->get('/auth/openid/callback?code=abc&state='.$state)->assertRedirect(route('auth.login'));
        $this->assertEmpty(session('auth_token'));
    }

    public function test_expired_id_token_is_rejected(): void
    {
        [$state, $nonce] = $this->startLogin();
        $this->fakeIdp($nonce, ['exp' => time() - 3600]);

        $this->get('/auth/openid/callback?code=abc&state='.$state)->assertRedirect(route('auth.login'));
        $this->assertEmpty(session('auth_token'));
    }

    public function test_token_endpoint_error_is_rejected(): void
    {
        [$state, $nonce] = $this->startLogin();
        $this->fakeIdp($nonce, [], 400);

        $this->get('/auth/openid/callback?code=abc&state='.$state)->assertRedirect(route('auth.login'));
        $this->assertEmpty(session('auth_token'));
    }

    public function test_state_cannot_be_replayed(): void
    {
        [$state, $nonce] = $this->startLogin();
        $this->fakeIdp($nonce);
        $this->get('/auth/openid/callback?code=abc&state='.$state)->assertRedirect(route('app.beranda'));

        session()->forget('auth_token');
        $this->get('/auth/openid/callback?code=abc&state='.$state)->assertRedirect(route('auth.login'));
        $this->assertEmpty(session('auth_token'));
    }

    public function test_not_configured_redirects_back_to_login(): void
    {
        config(['sdi.oidc_client_id' => '']);
        $this->get('/auth/openid/login')->assertRedirect(route('auth.login'));
    }
}
