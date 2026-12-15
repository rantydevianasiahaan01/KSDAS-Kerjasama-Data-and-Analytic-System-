<?php

namespace App\Support\Oidc;

/**
 * Validasi ID Token OIDC (RS256) tanpa dependensi eksternal.
 * Memeriksa: algoritma, signature (JWKS), iss, aud, exp/nbf/iat, nonce, sub.
 */
final class JwtVerifier
{
    /**
     * @param  array{keys?: array<int, array<string, mixed>>}  $jwks
     * @return array<string, mixed> klaim yang sudah tervalidasi
     */
    public static function verify(
        string $jwt,
        array $jwks,
        string $issuer,
        string $clientId,
        ?string $nonce,
        ?int $now = null,
        int $leeway = 60,
    ): array {
        $now ??= time();
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            throw new OidcException('Token identitas tidak valid.', 'format JWT salah');
        }
        [$h64, $p64, $s64] = $parts;
        $header = json_decode(self::b64urlDecode($h64), true);
        $claims = json_decode(self::b64urlDecode($p64), true);
        $signature = self::b64urlDecode($s64);
        if (! is_array($header) || ! is_array($claims)) {
            throw new OidcException('Token identitas tidak valid.', 'header/payload bukan JSON');
        }

        // Hanya RS256. Menolak "none" dan HS256 (serangan algorithm confusion).
        if (($header['alg'] ?? null) !== 'RS256') {
            throw new OidcException('Token identitas tidak valid.', 'alg tidak didukung: '.($header['alg'] ?? '-'));
        }

        $jwk = self::selectKey($jwks['keys'] ?? [], $header['kid'] ?? null);
        $pem = self::jwkToPem($jwk);
        $ok = openssl_verify($h64.'.'.$p64, $signature, $pem, OPENSSL_ALGO_SHA256);
        if ($ok !== 1) {
            throw new OidcException('Token identitas tidak valid.', 'signature tidak cocok');
        }

        if (($claims['iss'] ?? null) !== $issuer) {
            throw new OidcException('Token identitas tidak valid.', 'iss tidak sesuai');
        }
        $aud = $claims['aud'] ?? null;
        $audList = is_array($aud) ? $aud : [$aud];
        if (! in_array($clientId, $audList, true)) {
            throw new OidcException('Token identitas tidak valid.', 'aud tidak memuat client_id');
        }
        if (count($audList) > 1 && ($claims['azp'] ?? null) !== $clientId) {
            throw new OidcException('Token identitas tidak valid.', 'azp tidak sesuai');
        }
        if (! isset($claims['exp']) || ! is_numeric($claims['exp']) || $claims['exp'] + $leeway < $now) {
            throw new OidcException('Sesi login kedaluwarsa. Silakan coba lagi.', 'id_token kedaluwarsa');
        }
        if (isset($claims['nbf']) && $claims['nbf'] - $leeway > $now) {
            throw new OidcException('Token identitas tidak valid.', 'nbf belum tercapai');
        }
        if (isset($claims['iat']) && $claims['iat'] - $leeway > $now) {
            throw new OidcException('Token identitas tidak valid.', 'iat di masa depan');
        }
        if ($nonce !== null && array_key_exists('nonce', $claims)) {
            if (! is_string($claims['nonce']) || ! hash_equals($nonce, $claims['nonce'])) {
                throw new OidcException('Token identitas tidak valid.', 'nonce tidak cocok');
            }
        }
        if (empty($claims['sub'])) {
            throw new OidcException('Token identitas tidak valid.', 'sub kosong');
        }

        return $claims;
    }

    /** @param array<int, array<string, mixed>> $keys */
    public static function selectKey(array $keys, ?string $kid): array
    {
        $rsa = array_values(array_filter($keys, fn ($k) => ($k['kty'] ?? null) === 'RSA' && (($k['use'] ?? 'sig') === 'sig')));
        if ($kid !== null) {
            foreach ($rsa as $k) {
                if (($k['kid'] ?? null) === $kid) {
                    return $k;
                }
            }
            throw new OidcException('Token identitas tidak valid.', "kid {$kid} tidak ada di JWKS");
        }
        if (count($rsa) === 1) {
            return $rsa[0];
        }
        throw new OidcException('Token identitas tidak valid.', 'kid tidak ada dan JWKS ambigu');
    }

    /** Ubah JWK RSA (n,e) menjadi PEM SubjectPublicKeyInfo. */
    public static function jwkToPem(array $jwk): string
    {
        if (empty($jwk['n']) || empty($jwk['e'])) {
            throw new OidcException('Token identitas tidak valid.', 'JWK tidak lengkap');
        }
        $n = self::derInteger(self::b64urlDecode($jwk['n']));
        $e = self::derInteger(self::b64urlDecode($jwk['e']));
        $rsaPublicKey = self::derSequence($n.$e);
        $algorithm = self::derSequence("\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00");
        $bitString = "\x03".self::derLength(strlen($rsaPublicKey) + 1)."\x00".$rsaPublicKey;
        $spki = self::derSequence($algorithm.$bitString);

        return "-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($spki), 64, "\n")."-----END PUBLIC KEY-----\n";
    }

    public static function b64urlDecode(string $s): string
    {
        $r = strlen($s) % 4;
        if ($r) {
            $s .= str_repeat('=', 4 - $r);
        }

        return (string) base64_decode(strtr($s, '-_', '+/'), true);
    }

    private static function derLength(int $len): string
    {
        if ($len < 128) {
            return chr($len);
        }
        $bytes = ltrim(pack('N', $len), "\x00");

        return chr(0x80 | strlen($bytes)).$bytes;
    }

    private static function derInteger(string $bytes): string
    {
        $bytes = ltrim($bytes, "\x00");
        if ($bytes === '' || (ord($bytes[0]) & 0x80)) {
            $bytes = "\x00".$bytes;
        }

        return "\x02".self::derLength(strlen($bytes)).$bytes;
    }

    private static function derSequence(string $content): string
    {
        return "\x30".self::derLength(strlen($content)).$content;
    }
}
