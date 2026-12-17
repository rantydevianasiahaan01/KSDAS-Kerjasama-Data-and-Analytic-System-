<?php

namespace Tests\Feature\ModulC;

use App\Helper\SodiumHelper;
use App\Helper\ToolsHelper;
use App\Models\BenefitModel;
use App\Services\AuditLogService;
use App\Services\ModulC\AmiCalculationService;
use App\Services\ModulC\BenefitEvidenceService;
use App\Services\ModulC\DiktiReportGenerator;
use App\Support\Oidc\JwtVerifier;
use App\Support\Oidc\OidcException;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\EncryptedStore;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Feature\ModulC\Concerns\BuatDataNaskah;
use Tests\Feature\ModulC\Concerns\LoginUji;
use Tests\TestCase;

/**
 * Verifikasi & pembuktian keamanan Kriptografi Sprint 7 (S7-01: NFR-SEC, US-3.5, SRS-NFR-06).
 *
 *   SEC-01 : Komunikasi HTTPS/TLS, HSTS, dan HTTP Security Headers
 *   SEC-02 : Token sesi CIS terenkripsi (AES-256-CBC EncryptedStore) & OIDC PKCE S256 + JWT RS256
 *   SEC-03 : Proteksi endpoint RBAC HTTP 403 (lintas peran, lintas prodi, akun nonaktif) & audit log penolakan
 *   SEC-04 : Enkripsi data sensitif (Libsodium Curve25519/XSalsa20-Poly1305, Ed25519, AES-256-CBC, Bcrypt)
 *   SEC-05 : Hash integritas SHA-256 seluruh laporan ekspor Modul C (Excel, PDF Dikti, PDF Bukti) & tamper detection
 *   SEC-06 : Rantai hash HMAC-SHA256 immutable pada AuditLogService & deteksi manipulasi database
 */
class QaSprint7CryptographySecurityTest extends TestCase
{
    use BuatDataNaskah;
    use LoginUji;
    use RefreshDatabase;

    private const PDF_BYTES = "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n";

    private string $fite;

    private string $fti;

    private string $if;

    private string $si;

    private string $mr;

    private int $tahun;

    private int $ia;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-06-15');
        $this->kosongkanTahunAkademik();
        Storage::fake(BenefitEvidenceService::DISK);

        $this->fite = $this->faculty('FITE');
        $this->fti = $this->faculty('FTI');
        $this->if = $this->prodi('S1-IF', 'S1 Informatika', $this->fite);
        $this->si = $this->prodi('S1-SI', 'S1 Sistem Informasi', $this->fite);
        $this->mr = $this->prodi('S1-MR', 'S1 Manajemen Rekayasa', $this->fti);

        DB::table('academic_years')->insert(['name' => '2023/2024', 'start_date' => '2023-08-01', 'end_date' => '2024-07-31']);
        $this->tahun = DB::table('academic_years')->insertGetId([
            'name' => '2025/2026',
            'start_date' => '2025-08-01',
            'end_date' => '2026-07-31',
        ]);

        $mitra = $this->mitraUji('PT Mitra Kriptografi', 'Nasional');
        $mou = $this->naskahUji([
            'jenis' => 'MoU',
            'judul' => 'MoU Keamanan Informasi',
            'mitra_id' => $mitra,
            'tgl_mulai' => '2025-09-01',
            'tgl_berakhir' => '2027-09-01',
            'nomor_dokumen' => '001/MOU/SEC/2025',
            'tridharma' => ['Pendidikan'],
        ]);
        $pks = $this->naskahUji([
            'jenis' => 'PKS',
            'judul' => 'PKS Keamanan Informasi',
            'mitra_id' => $mitra,
            'tgl_mulai' => '2025-09-15',
            'tgl_berakhir' => '2026-09-15',
            'induk_id' => $mou,
            'tridharma' => ['Pendidikan'],
        ]);
        $this->ia = $this->naskahUji([
            'jenis' => 'IA',
            'judul' => 'IA Audit Keamanan',
            'mitra_id' => $mitra,
            'tgl_mulai' => '2025-10-01',
            'tgl_berakhir' => '2026-10-01',
            'induk_id' => $pks,
            'nomor_dokumen' => '002/IA/SEC/2025',
            'tridharma' => ['Pendidikan'],
        ]);

        DB::table('naskah_prodi')->insert([
            ['naskah_id' => $mou, 'prodi_id' => $this->if],
            ['naskah_id' => $this->ia, 'prodi_id' => $this->if],
        ]);
    }

    private function faculty(string $name): string
    {
        $id = (string) Str::uuid();
        DB::table('faculties')->insert(['id' => $id, 'name' => $name]);

        return $id;
    }

    private function prodi(string $kode, string $name, string $faculty): string
    {
        $id = (string) Str::uuid();
        DB::table('prodi')->insert(['id' => $id, 'faculty_id' => $faculty, 'name' => $name, 'kode' => $kode, 'jenjang' => 'S1']);

        return $id;
    }

    private function user(string $role, ?string $prodi = null, ?string $faculty = null, bool $active = true): string
    {
        $id = (string) Str::uuid();
        DB::table('users')->insert([
            'id' => $id,
            'email' => "{$role}-{$id}@uji.test",
            'password_hash' => Hash::make('RahasiaKsdas2026!'),
            'role_id' => DB::table('roles')->where('name', $role)->value('id'),
            'prodi_id' => $prodi,
            'faculty_id' => $faculty,
            'is_active' => $active,
        ]);

        return $id;
    }

    // ================================================================ SEC-01: HTTPS/TLS & Security Headers

    public function test_sec01_https_security_headers_dan_hsts_aktif_pada_permintaan_aman(): void
    {
        // Permintaan HTTP biasa: header keamanan dasar wajib ada, HSTS tidak dikirim lewat HTTP.
        $httpRes = $this->get('/auth/login')->assertOk();
        $httpRes->assertHeader('X-Content-Type-Options', 'nosniff');
        $httpRes->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $httpRes->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $httpRes->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $httpRes->assertHeader('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');
        $this->assertStringContainsString("default-src 'self'", (string) $httpRes->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString("frame-ancestors 'self'", (string) $httpRes->headers->get('Content-Security-Policy'));
        $this->assertNull($httpRes->headers->get('Strict-Transport-Security'));

        // Permintaan HTTPS (TLS di reverse proxy SDI): HSTS aktif 1 tahun + includeSubDomains.
        $httpsRes = $this->get('https://kerjasama.del.ac.id/auth/login')->assertOk();
        $httpsRes->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        $httpsRes->assertHeader('X-Content-Type-Options', 'nosniff');

        // Verifikasi konfigurasi sesi & template produksi TLS.
        $this->assertTrue((bool) config('session.http_only'));
        $this->assertSame('lax', config('session.same_site'));

        $envProd = file_get_contents(base_path('.env.production.example'));
        $this->assertStringContainsString('FORCE_HTTPS=true', $envProd);
        $this->assertStringContainsString('SESSION_SECURE_COOKIE=true', $envProd);
        $this->assertStringContainsString('SESSION_ENCRYPT=true', $envProd);
        $this->assertStringContainsString('KSDAS_DEMO_LOGIN=false', $envProd);

        $nginxConf = file_get_contents(base_path('.docs/nginx-ksdas.conf'));
        $this->assertStringContainsString('listen 443 ssl http2;', $nginxConf);
        $this->assertStringContainsString('Strict-Transport-Security', $nginxConf);
        $this->assertStringContainsString('server_tokens off;', $nginxConf);
    }

    // ================================================================ SEC-02: Token Sesi CIS Terenkripsi & OIDC

    public function test_sec02_token_sesi_cis_terenkripsi_aes256_di_storage_dan_oidc_pkce_rs256(): void
    {
        $secretCisToken = 'CIS-BEARER-TOKEN-SENSITIF-9f8e7d6c5b4a';
        $handler = new ArraySessionHandler(120);
        $encrypter = app('encrypter');

        // Simulasikan EncryptedStore (aktif ketika SESSION_ENCRYPT=true di production).
        $store = new EncryptedStore('ksdas_session', $handler, $encrypter);
        $store->start();
        $store->put('auth_token', $secretCisToken);
        $store->save();

        // Payload mentah yang disimpan ke backend storage (tabel `sessions`) wajib terenkripsi, bukan plaintext.
        $rawStoredPayload = $handler->read($store->getId());
        $this->assertNotEmpty($rawStoredPayload);
        $this->assertStringNotContainsString($secretCisToken, $rawStoredPayload);
        $this->assertStringNotContainsString('auth_token', $rawStoredPayload);

        // Payload terenkripsi hanya dapat dibaca kembali dengan kunci enkripsi AES-256-CBC aplikasi.
        $decrypted = unserialize($encrypter->decrypt($rawStoredPayload));
        $this->assertSame($secretCisToken, $decrypted['auth_token']);

        // Pastikan helper token sesi menyimpan dan mengambil nilai dengan benar.
        ToolsHelper::setAuthToken($secretCisToken);
        $this->assertSame($secretCisToken, ToolsHelper::getAuthToken());

        // Verifikasi OIDC PKCE S256 & penolakan algoritma JWT lemah (algorithm confusion: none / HS256).
        $privateKey = openssl_pkey_get_private(file_get_contents(base_path('tests/Fixtures/oidc-test-private.pem')));
        $details = openssl_pkey_get_details($privateKey)['rsa'];
        $b64url = fn (string $v): string => rtrim(strtr(base64_encode($v), '+/', '-_'), '=');
        $jwks = ['keys' => [[
            'kid' => 'login-openid', 'kty' => 'RSA', 'alg' => 'RS256', 'use' => 'sig',
            'n' => $b64url($details['n']), 'e' => $b64url($details['e']),
        ]]];
        $claims = ['iss' => 'https://sdi.del.ac.id/api/openId', 'aud' => ['ksdas-client'], 'sub' => 'u-1', 'exp' => time() + 300, 'nonce' => 'nonce-s7'];

        // RS256 sah diterima.
        $validInput = $b64url(json_encode(['alg' => 'RS256', 'typ' => 'JWT', 'kid' => 'login-openid'])).'.'.$b64url(json_encode($claims));
        openssl_sign($validInput, $sig, $privateKey, OPENSSL_ALGO_SHA256);
        $verified = JwtVerifier::verify($validInput.'.'.$b64url($sig), $jwks, 'https://sdi.del.ac.id/api/openId', 'ksdas-client', 'nonce-s7');
        $this->assertSame('u-1', $verified['sub']);

        // alg=none & alg=HS256 wajib ditolak.
        foreach (['none', 'HS256'] as $weakAlg) {
            $forged = $b64url(json_encode(['alg' => $weakAlg, 'typ' => 'JWT', 'kid' => 'login-openid'])).'.'.$b64url(json_encode($claims)).'.'.$b64url('forged');
            try {
                JwtVerifier::verify($forged, $jwks, 'https://sdi.del.ac.id/api/openId', 'ksdas-client', 'nonce-s7');
                $this->fail("JWT dengan algoritma {$weakAlg} seharusnya ditolak.");
            } catch (OidcException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    // ================================================================ SEC-03: Proteksi Endpoint RBAC HTTP 403

    public function test_sec03_proteksi_endpoint_rbac_http_403_dan_audit_log_penolakan(): void
    {
        $benefit = BenefitModel::create([
            'naskah_id' => $this->ia,
            'benefit_type' => 'MAGANG',
            'description' => 'Magang Audit Keamanan',
            'tanggal_manfaat' => '2026-02-01',
        ]);
        Storage::disk(BenefitEvidenceService::DISK)->put('modul-c/laporan-tindak-lanjut/sec-test.pdf', self::PDF_BYTES);
        $report = $benefit->evidenceFiles()->create([
            'file_name' => 'sec-test.pdf',
            'file_url' => 'modul-c/laporan-tindak-lanjut/sec-test.pdf',
            'jenis_bukti' => 'LAPORAN_TINDAK_LANJUT',
            'is_tautan' => false,
            'mime_type' => 'application/pdf',
        ]);

        $adminId = $this->user('admin');
        $dosenId = $this->user('dosen', prodi: $this->if);
        $dekanFtiId = $this->user('dekan', faculty: $this->fti);
        $kaprodiSiId = $this->user('kaprodi', prodi: $this->si);
        $inactiveAdminId = $this->user('admin', active: false);
        $diktiQuery = '?prodi='.$this->if.'&tahun_akademik='.$this->tahun;

        // 1. Dosen tidak boleh akses ekspor AMI, Laporan Dikti, unduh bukti, atau menyamar via ?sebagai=admin.
        $this->loginUji($dosenId);
        $this->get('/modul-c/ekspor/ami')->assertForbidden();
        $this->get('/modul-c/ekspor/ami?sebagai='.$adminId)->assertForbidden();
        $this->get('/modul-c/laporan-dikti'.$diktiQuery)->assertForbidden();
        $this->get('/modul-c/laporan-dikti/pdf'.$diktiQuery)->assertForbidden();
        $this->get(route('modul-c.laporan.unduh', $report->id))->assertForbidden();

        // 2. Dekan FTI tidak boleh membuat Laporan Dikti atau mengunduh bukti milik FITE (lintas fakultas).
        $this->loginUji($dekanFtiId);
        $this->get('/modul-c/laporan-dikti'.$diktiQuery)->assertForbidden();
        $this->get(route('modul-c.laporan.unduh', $report->id))->assertForbidden();

        // 3. Kaprodi SI tidak boleh mengakses Laporan Dikti atau bukti milik Prodi IF, atau menindaklanjuti komentar admin.
        $this->loginUji($kaprodiSiId);
        $this->get('/modul-c/laporan-dikti'.$diktiQuery)->assertForbidden();
        $this->get(route('modul-c.laporan.unduh', $report->id))->assertForbidden();
        $this->patchJson('/modul-c/komentar/'.Str::uuid().'/tindaklanjuti')->assertForbidden();

        // 4. Admin yang dinonaktifkan kehilangan seluruh akses ekspor & unduhan (HTTP 403).
        $this->loginUji($inactiveAdminId);
        $this->get('/modul-c/ekspor/naskah')->assertForbidden();
        $this->get('/modul-c/ekspor/ami')->assertForbidden();
        $this->get('/modul-c/laporan-dikti'.$diktiQuery)->assertForbidden();
        $this->get(route('modul-c.laporan.unduh', $report->id))->assertForbidden();

        // 5. API terproteksi RBAC mengembalikan JSON 403 untuk non-admin.
        config(['sdi.api_users_url' => 'https://users.test/api/v1']);
        Http::fake(['users.test/*' => Http::response([
            'status' => 'success',
            'data' => ['user' => ['id' => $dosenId, 'name' => 'Dosen Uji', 'roles' => ['Dosen']]],
        ])]);
        $this->withToken('token-dosen-s7')
            ->postJson('/api/module-a/directory/sync')
            ->assertForbidden()
            ->assertJsonPath('status', 'error');

        // 6. Setiap percobaan ditolak pada Modul C tercatat di audit_logs dengan rantai integritas HMAC-SHA256 valid.
        $deniedLogs = DB::table('audit_logs')->where('action', 'ACCESS_DENIED')->get();
        $this->assertGreaterThanOrEqual(8, $deniedLogs->count());

        $verifiedEntries = app(AuditLogService::class)->entries();
        foreach ($verifiedEntries as $entry) {
            $this->assertSame('valid', $entry['integrityStatus']);
            $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $entry['hash']);
        }
    }

    // ================================================================ SEC-04: Enkripsi Data Sensitif & Payload

    public function test_sec04_enkripsi_data_sensitif_sodium_aes256_dan_bcrypt(): void
    {
        // 1. Laravel Encrypter (AES-256-CBC + HMAC-SHA256 MAC)
        $this->assertSame('AES-256-CBC', config('app.cipher'));
        $sensitive = json_encode(['user_id' => 'u-123', 'token' => 'CIS-SECRET-PAYLOAD', 'prodi' => 'S1-IF']);
        $encrypted1 = Crypt::encryptString($sensitive);
        $encrypted2 = Crypt::encryptString($sensitive);

        $this->assertNotSame($sensitive, $encrypted1);
        $this->assertStringNotContainsString('CIS-SECRET-PAYLOAD', $encrypted1);
        $this->assertNotSame($encrypted1, $encrypted2, 'IV acak harus menghasilkan ciphertext berbeda untuk plaintext sama.');
        $this->assertSame($sensitive, Crypt::decryptString($encrypted1));

        // Modifikasi ciphertext harus ditolak oleh verifikasi MAC.
        $tampered = substr($encrypted1, 0, -4).'AAAA';
        try {
            Crypt::decryptString($tampered);
            $this->fail('Ciphertext AES-256-CBC yang dimodifikasi seharusnya gagal dekripsi.');
        } catch (DecryptException) {
            $this->addToAssertionCount(1);
        }

        // 2. Libsodium Public-Key Authenticated Encryption (Curve25519 + XSalsa20-Poly1305) & Ed25519 Signature
        $senderKeys = SodiumHelper::generateKey();
        $receiverKeys = SodiumHelper::generateKey();

        $cipherA = SodiumHelper::encrypt($receiverKeys->publicKey, $senderKeys->privateKey, $sensitive);
        $cipherB = SodiumHelper::encrypt($receiverKeys->publicKey, $senderKeys->privateKey, $sensitive);
        $this->assertNotSame($cipherA, $cipherB, 'Nonce Libsodium acak harus menghasilkan ciphertext unik.');
        $this->assertStringNotContainsString('CIS-SECRET-PAYLOAD', $cipherA);
        $this->assertSame($sensitive, SodiumHelper::decrypt($senderKeys->publicKey, $receiverKeys->privateKey, $cipherA));

        // Tamper detection pada ciphertext Libsodium.
        $rawCipher = base64_decode($cipherA);
        $rawCipher[strlen($rawCipher) - 1] = chr(ord($rawCipher[strlen($rawCipher) - 1]) ^ 0xFF);
        $tamperedSodium = base64_encode($rawCipher);
        try {
            $opened = SodiumHelper::decrypt($senderKeys->publicKey, $receiverKeys->privateKey, $tamperedSodium);
            $this->assertNotSame($sensitive, $opened);
        } catch (\Throwable) {
            $this->addToAssertionCount(1);
        }

        // Digital signature Ed25519 (sign & verify).
        $payloadB64 = base64_encode($sensitive);
        $signature = SodiumHelper::sign($senderKeys->signPrivateKey, $payloadB64);
        $this->assertTrue(SodiumHelper::verify($senderKeys->signPublicKey, $payloadB64, $signature));
        $this->assertFalse(SodiumHelper::verify($senderKeys->signPublicKey, base64_encode($sensitive.'!'), $signature));

        // 3. Hashing kata sandi menggunakan Bcrypt (bukan plaintext).
        $hashed = Hash::make('PasswordRahasia#2026');
        $this->assertStringStartsWith('$2y$', $hashed);
        $this->assertTrue(Hash::check('PasswordRahasia#2026', $hashed));
        $this->assertFalse(Hash::check('PasswordSalah', $hashed));
    }

    // ================================================================ SEC-05: Hash Integritas Laporan Ekspor

    public function test_sec05_hash_integritas_sha256_semua_laporan_ekspor_dan_deteksi_tamper(): void
    {
        app(AmiCalculationService::class)->calculate($this->tahun);

        $benefit = BenefitModel::create([
            'naskah_id' => $this->ia,
            'benefit_type' => 'MAGANG',
            'description' => 'Magang Verifikasi Integritas',
            'tanggal_manfaat' => '2026-03-01',
        ]);
        Storage::disk(BenefitEvidenceService::DISK)->put('modul-c/laporan-tindak-lanjut/integritas.pdf', self::PDF_BYTES);
        $evidence = $benefit->evidenceFiles()->create([
            'file_name' => 'integritas.pdf',
            'file_url' => 'modul-c/laporan-tindak-lanjut/integritas.pdf',
            'jenis_bukti' => 'LAPORAN_TINDAK_LANJUT',
            'is_tautan' => false,
            'mime_type' => 'application/pdf',
        ]);

        $this->loginAdminUji();
        $diktiQuery = '?prodi='.$this->if.'&tahun_akademik='.$this->tahun;

        // 1. Ekspor Excel Naskah
        $resNaskah = $this->get('/modul-c/ekspor/naskah')->assertOk();
        $this->assertValidSha256Response($resNaskah->headers->get('X-Content-SHA256'), $resNaskah->headers->get('X-Integrity-Algorithm'), $resNaskah->streamedContent(), 'Excel Naskah');

        // 2. Ekspor Excel Capaian AMI
        $resAmi = $this->get('/modul-c/ekspor/ami')->assertOk();
        $this->assertValidSha256Response($resAmi->headers->get('X-Content-SHA256'), $resAmi->headers->get('X-Integrity-Algorithm'), $resAmi->streamedContent(), 'Excel AMI');

        // 3. Ekspor Excel Laporan Dikti
        $resDiktiXlsx = $this->get('/modul-c/laporan-dikti'.$diktiQuery)->assertOk();
        $this->assertValidSha256Response($resDiktiXlsx->headers->get('X-Content-SHA256'), $resDiktiXlsx->headers->get('X-Integrity-Algorithm'), $resDiktiXlsx->streamedContent(), 'Excel Laporan Dikti');

        // 4. Ekspor PDF Laporan Dikti (+ sidik jari integritas di tampilan PDF)
        $resDiktiPdf = $this->get('/modul-c/laporan-dikti/pdf'.$diktiQuery)->assertOk();
        $this->assertValidSha256Response($resDiktiPdf->headers->get('X-Content-SHA256'), $resDiktiPdf->headers->get('X-Integrity-Algorithm'), $resDiktiPdf->getContent(), 'PDF Laporan Dikti');

        $reportData = app(DiktiReportGenerator::class)->build($this->if, $this->tahun);
        $expectedDataDigest = hash('sha256', (string) json_encode($reportData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $renderedHtml = view('modul-c.laporan-dikti-pdf', ['report' => $reportData])->render();
        $this->assertStringContainsString('Integritas Data (SHA-256): '.$expectedDataDigest, $renderedHtml);

        // 5. Unduh PDF Bukti Manfaat dari disk privat
        $resBukti = $this->get(route('modul-c.laporan.unduh', $evidence->id))->assertOk();
        $this->assertValidSha256Response($resBukti->headers->get('X-Content-SHA256'), $resBukti->headers->get('X-Integrity-Algorithm'), $resBukti->streamedContent(), 'PDF Bukti Manfaat');
    }

    private function assertValidSha256Response(?string $headerHash, ?string $algorithm, string $bytes, string $label): void
    {
        $this->assertSame('SHA-256', $algorithm, "{$label}: header X-Integrity-Algorithm harus SHA-256");
        $this->assertNotNull($headerHash, "{$label}: header X-Content-SHA256 tidak boleh kosong");
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $headerHash, "{$label}: format SHA-256 harus 64 hex");

        $actualHash = hash('sha256', $bytes);
        $this->assertTrue(hash_equals($headerHash, $actualHash), "{$label}: SHA-256 isi dokumen harus sama dengan header");

        // Simulasi modifikasi 1 byte pada dokumen yang diunduh -> hash wajib berubah (tamper detection).
        $tamperedBytes = $bytes.'X';
        $this->assertFalse(hash_equals($headerHash, hash('sha256', $tamperedBytes)), "{$label}: modifikasi 1 byte harus terdeteksi");
    }

    // ================================================================ SEC-06: Rantai Hash HMAC-SHA256 Audit Log

    public function test_sec06_rantai_hash_hmac_sha256_audit_log_mendeteksi_manipulasi(): void
    {
        $audit = app(AuditLogService::class);
        $adminId = $this->user('admin');

        $id1 = $audit->record($adminId, 'EXPORT_VERIFY', 'accreditation_reports', (string) Str::uuid(), null, ['format' => 'pdf', 'status' => 'ok'], '127.0.0.1');
        $id2 = $audit->record($adminId, 'ACCESS_DENIED', 'ami_results', 'INSTITUSI', null, ['action' => 'ekspor', 'status' => 403], '127.0.0.1');

        $entriesBefore = collect($audit->entries())->keyBy('id');
        $this->assertSame('valid', $entriesBefore[$id1]['integrityStatus']);
        $this->assertSame('valid', $entriesBefore[$id2]['integrityStatus']);
        $this->assertNotSame($entriesBefore[$id1]['hash'], $entriesBefore[$id2]['hash']);

        // Manipulasi langsung baris pertama di database tanpa melalui aplikasi.
        DB::table('audit_logs')->where('id', $id1)->update(['new_value' => json_encode(['format' => 'pdf', 'status' => 'manipulated'])]);

        $entriesAfter = collect($audit->entries())->keyBy('id');
        $this->assertSame('invalid', $entriesAfter[$id1]['integrityStatus'], 'Entri yang dimanipulasi harus terdeteksi invalid.');
    }
}
