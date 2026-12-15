<?php

namespace App\Services;

use App\Support\Oidc\JwtVerifier;
use App\Support\Oidc\OidcException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Login OpenID Connect (Authorization Code + PKCE S256) ke SDI.
 * Rujukan: panduan "OpenID Connect - Panduan Implementasi Login" (IdP IT Del).
 */
class OidcService
{
    private const SESSION_KEY = 'oidc_login';

    private const LOGIN_TTL = 600; // detik

    public static function configured(): bool
    {
        return config('sdi.oidc_issuer') && config('sdi.oidc_client_id') && config('sdi.oidc_client_secret');
    }

    public function redirectUri(): string
    {
        return config('sdi.oidc_redirect_uri') ?: url('/auth/openid/callback');
    }

    /** Langkah 1: siapkan PKCE/state/nonce, simpan di sesi, kembalikan URL authorize. */
    public function begin(): string
    {
        $state = self::random(24);
        $nonce = self::random(24);
        $verifier = self::random(48);
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

        // Sesi ditulis SEBELUM redirect agar callback tidak kehilangan data.
        session([self::SESSION_KEY => [
            'state' => $state, 'nonce' => $nonce, 'verifier' => $verifier,
            'redirect_uri' => $this->redirectUri(), 'created' => time(),
        ]]);
        session()->save();

        return $this->endpoints()['authorization_endpoint'].'?'.http_build_query([
            'response_type' => 'code',
            'client_id' => config('sdi.oidc_client_id'),
            'redirect_uri' => $this->redirectUri(),
            'scope' => config('sdi.oidc_scope'),
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => $challenge,
            'code_challenge_method' => 'S256',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * Langkah 2: proses callback. Mengembalikan access_token dan klaim id_token yang sudah tervalidasi.
     *
     * @param  array<string, mixed>  $query
     * @return array{access_token: string, claims: array<string, mixed>}
     */
    public function complete(array $query): array
    {
        $saved = session()->pull(self::SESSION_KEY); // sekali pakai

        if (! empty($query['error'])) {
            throw new OidcException('Login ke SDI dibatalkan atau ditolak.', 'error='.$query['error']);
        }
        if (! is_array($saved)) {
            throw new OidcException('Sesi login tidak ditemukan. Silakan ulangi dari awal.', 'sesi OIDC kosong');
        }
        if (time() - (int) $saved['created'] > self::LOGIN_TTL) {
            throw new OidcException('Sesi login kedaluwarsa. Silakan ulangi dari awal.', 'sesi OIDC lewat TTL');
        }
        $state = $query['state'] ?? null;
        if (! is_string($state) || ! hash_equals($saved['state'], $state)) {
            throw new OidcException('Permintaan login tidak valid. Silakan ulangi dari awal.', 'state tidak cocok');
        }
        $code = $query['code'] ?? null;
        if (! is_string($code) || $code === '') {
            throw new OidcException('Kode otorisasi tidak ditemukan.', 'code kosong');
        }

        $token = $this->exchange($code, $saved);
        $claims = $this->validateIdToken($token['id_token'], $saved['nonce']);

        return ['access_token' => $token['access_token'], 'claims' => $claims];
    }

    /** @return array{access_token: string, id_token: string} */
    private function exchange(string $code, array $saved): array
    {
        $body = [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $saved['redirect_uri'],
            'client_id' => config('sdi.oidc_client_id'),
            'code_verifier' => $saved['verifier'],
        ];
        $http = $this->http()->asForm();
        if (config('sdi.oidc_client_auth') === 'basic') {
            $http = $http->withBasicAuth(config('sdi.oidc_client_id'), config('sdi.oidc_client_secret'));
        } else {
            $body['client_secret'] = config('sdi.oidc_client_secret');
        }

        try {
            $res = $http->post($this->endpoints()['token_endpoint'], $body);
        } catch (\Throwable $e) {
            throw new OidcException('Layanan login SDI tidak dapat dihubungi.', 'token '.self::connectionDetail($e));
        }
        $json = $res->json();
        if (! $res->successful() || ! is_array($json)) {
            // Jangan mencatat isi body: bisa memuat data sensitif.
            throw new OidcException('Gagal menukar kode login. Silakan ulangi.', 'token HTTP '.$res->status().' '.(is_array($json) ? ($json['error'] ?? '') : ''));
        }
        if (empty($json['access_token']) || empty($json['id_token'])) {
            throw new OidcException('Respons login SDI tidak lengkap.', 'access_token/id_token tidak ada');
        }

        return ['access_token' => (string) $json['access_token'], 'id_token' => (string) $json['id_token']];
    }

    private function validateIdToken(string $idToken, string $nonce): array
    {
        $args = [config('sdi.oidc_issuer'), config('sdi.oidc_client_id'), $nonce];
        try {
            return JwtVerifier::verify($idToken, $this->jwks(), ...$args);
        } catch (OidcException $e) {
            // Kunci SDI mungkin dirotasi: ambil JWKS baru satu kali lalu coba lagi.
            if (str_contains((string) $e->detail, 'kid') || str_contains((string) $e->detail, 'signature')) {
                return JwtVerifier::verify($idToken, $this->jwks(true), ...$args);
            }
            throw $e;
        }
    }

    /** @return array<string, string> */
    private function endpoints(): array
    {
        $issuer = rtrim((string) config('sdi.oidc_issuer'), '/');
        $fallback = [
            'authorization_endpoint' => $issuer.'/authorize',
            'token_endpoint' => $issuer.'/token',
            'jwks_uri' => $issuer.'/jwks',
        ];
        $found = Cache::remember('oidc.discovery', 3600, function () use ($issuer) {
            try {
                $res = $this->http()->get($issuer.'/.well-known/openid-configuration');
                $json = $res->json();

                return $res->successful() && is_array($json) && ($json['issuer'] ?? null) === $issuer ? $json : [];
            } catch (\Throwable) {
                return [];
            }
        });

        return array_merge($fallback, array_filter([
            'authorization_endpoint' => $found['authorization_endpoint'] ?? null,
            'token_endpoint' => $found['token_endpoint'] ?? null,
            'jwks_uri' => $found['jwks_uri'] ?? null,
        ]));
    }

    private function jwks(bool $refresh = false): array
    {
        if ($refresh) {
            Cache::forget('oidc.jwks');
        }

        return Cache::remember('oidc.jwks', 3600, function () {
            try {
                $res = $this->http()->get($this->endpoints()['jwks_uri']);
                $json = $res->json();
            } catch (\Throwable $e) {
                throw new OidcException('Layanan login SDI tidak dapat dihubungi.', 'jwks '.self::connectionDetail($e));
            }
            if (! $res->successful() || empty($json['keys'])) {
                throw new OidcException('Layanan login SDI tidak dapat dihubungi.', 'jwks kosong');
            }

            return $json;
        });
    }

    /** Koneksi ke SDI kadang tersendat sesaat: gagal tersambung dicoba sekali lagi. Jawaban HTTP (mis. 400) tidak diulang. */
    private function http(): PendingRequest
    {
        return Http::acceptJson()->connectTimeout(5)->timeout(10)
            ->retry(2, 300, fn (\Throwable $e) => $e instanceof ConnectionException, throw: false);
    }

    /** Jenis galat + nomor cURL untuk log (28 = waktu habis, 60 = sertifikat); pesan lengkap tidak dicatat. */
    private static function connectionDetail(\Throwable $e): string
    {
        return class_basename($e).(preg_match('/cURL error \d+/', $e->getMessage(), $m) ? ' '.$m[0] : '');
    }

    private static function random(int $bytes): string
    {
        return rtrim(strtr(base64_encode(random_bytes($bytes)), '+/', '-_'), '=');
    }
}
