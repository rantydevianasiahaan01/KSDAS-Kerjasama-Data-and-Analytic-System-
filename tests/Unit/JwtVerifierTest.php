<?php

namespace Tests\Unit;

use App\Support\Oidc\JwtVerifier;
use App\Support\Oidc\OidcException;
use PHPUnit\Framework\TestCase;

class JwtVerifierTest extends TestCase
{
    private const ISS = 'https://sdi.del.ac.id/api/openId';

    private const CID = 'client-123';

    private $key;

    private array $jwks;

    protected function setUp(): void
    {
        $this->key = openssl_pkey_get_private(file_get_contents(__DIR__.'/../Fixtures/oidc-test-private.pem'));
        $d = openssl_pkey_get_details($this->key)['rsa'];
        $b = fn ($v) => rtrim(strtr(base64_encode($v), '+/', '-_'), '=');
        $this->jwks = ['keys' => [['kid' => 'login-openid', 'kty' => 'RSA', 'alg' => 'RS256', 'use' => 'sig', 'n' => $b($d['n']), 'e' => $b($d['e'])]]];
    }

    private function jwt(array $claims = [], array $header = [], $key = null): string
    {
        $b = fn ($v) => rtrim(strtr(base64_encode($v), '+/', '-_'), '=');
        $header += ['alg' => 'RS256', 'typ' => 'JWT', 'kid' => 'login-openid'];
        $claims += ['iss' => self::ISS, 'aud' => [self::CID], 'sub' => 'u1', 'exp' => time() + 600, 'nonce' => 'n1'];
        $in = $b(json_encode($header)).'.'.$b(json_encode($claims));
        openssl_sign($in, $sig, $key ?? $this->key, OPENSSL_ALGO_SHA256);

        return $in.'.'.$b($sig);
    }

    private function check(string $jwt, ?string $nonce = 'n1'): array
    {
        return JwtVerifier::verify($jwt, $this->jwks, self::ISS, self::CID, $nonce);
    }

    public function test_valid_token_returns_claims(): void
    {
        $this->assertSame('u1', $this->check($this->jwt())['sub']);
    }

    public function test_rejects_wrong_signature(): void
    {
        $other = openssl_pkey_get_private(file_get_contents(__DIR__.'/../Fixtures/oidc-test-other.pem'));
        $this->expectException(OidcException::class);
        $this->check($this->jwt([], [], $other));
    }

    public function test_rejects_tampered_payload(): void
    {
        [$h, $p, $s] = explode('.', $this->jwt());
        $evil = rtrim(strtr(base64_encode(json_encode(['iss' => self::ISS, 'aud' => [self::CID], 'sub' => 'admin', 'exp' => time() + 600, 'nonce' => 'n1'])), '+/', '-_'), '=');
        $this->expectException(OidcException::class);
        $this->check("$h.$evil.$s");
    }

    public function test_rejects_alg_none_and_hs256(): void
    {
        foreach (['none', 'HS256'] as $alg) {
            try {
                $this->check($this->jwt([], ['alg' => $alg]));
                $this->fail("alg $alg harus ditolak");
            } catch (OidcException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_rejects_wrong_issuer_audience_expired_and_nonce(): void
    {
        $cases = [
            ['iss' => 'https://evil.example'],
            ['aud' => ['lain']],
            ['exp' => time() - 3600],
            ['nonce' => 'beda'],
            ['sub' => ''],
        ];
        foreach ($cases as $c) {
            try {
                $this->check($this->jwt($c));
                $this->fail('harus ditolak: '.json_encode($c));
            } catch (OidcException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_unknown_kid_is_rejected(): void
    {
        $this->expectException(OidcException::class);
        $this->check($this->jwt([], ['kid' => 'tidak-ada']));
    }

    public function test_aud_as_string_is_accepted(): void
    {
        $this->assertSame('u1', $this->check($this->jwt(['aud' => self::CID]))['sub']);
    }
}
