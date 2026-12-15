<?php

namespace Tests\Feature;

use App\Livewire\Auth\LoginLivewire;
use App\Http\Middleware\CheckAuthMiddleware;
use App\Http\Middleware\ApiCheckTokenMiddleware;
use App\Models\HakAksesModel;
use App\Services\ModulC\NaskahCommentService;
use App\Services\ModulC\ProdiScope;
use App\Services\ModuleADashboardService;
use App\Services\OidcService;
use Database\Seeders\MasterAdminSeeder;
use Database\Seeders\ModulBSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CrossModuleIntegrationTest extends TestCase
{
    use RefreshDatabase;

    /** Login lewat callback SDI sebagai $nim; $this berikutnya membawa sesi token tersebut. */
    private function loginSdi(string $nim): HakAksesModel
    {
        config(['sdi.api_users_url' => 'https://users.test/api/v1']);
        Http::fake(['users.test/api/v1/users/me' => Http::response([
            'status' => 'success',
            'data' => ['user' => [
                'id' => 'b8e087c7-f205-42d8-9227-27e2f8a5b600',
                'username' => $nim,
                'name' => "Master Admin ({$nim})",
                'email' => "{$nim}@del.ac.id",
                'roles' => ['Mahasiswa'],
            ]],
        ])]);
        $this->mock(OidcService::class)->shouldReceive('complete')->once()
            ->andReturn(['access_token' => 'token-sdi', 'claims' => []]);

        $this->get('/auth/openid/callback?code=x&state=y')->assertRedirect(route('app.beranda'));
        $this->assertSame('token-sdi', session('auth_token'));

        return HakAksesModel::where('nim', $nim)->firstOrFail();
    }

    public function test_master_admin_enters_admin_pages_via_sdi(): void
    {
        $this->seed(MasterAdminSeeder::class);
        $master = $this->loginSdi('ifs24039');

        $this->assertTrue($master->is_master_admin);
        $this->assertSame('Enrolled', $master->status);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $master->id, 'action' => 'LOGIN']);
        $this->withSession(['auth_token' => 'token-sdi'])->get('/admin/dashboard')->assertOk();
    }

    public function test_local_password_login_is_rejected_for_all_master_admins(): void
    {
        $this->seed(MasterAdminSeeder::class);
        HakAksesModel::query()->update(['password_hash' => Hash::make('sandi-lokal')]);

        foreach (MasterAdminSeeder::MASTER_ADMIN_NIMS as $nim) {
            foreach (['admin123', 'sandi-lokal'] as $password) {
                Livewire::test(LoginLivewire::class)
                    ->set('username', $nim)
                    ->set('password', $password)
                    ->call('submit')
                    ->assertHasErrors('username')
                    ->assertNoRedirect();
            }
        }
    }

    public function test_old_local_master_session_is_not_accepted(): void
    {
        $this->seed(MasterAdminSeeder::class);
        $id = HakAksesModel::where('nim', 'ifs24039')->value('id');

        $this->withSession(['ksdas_master_admin_id' => $id])
            ->get('/admin/dashboard')->assertRedirect(route('auth.login'));
    }

    public function test_sso_auth_uses_users_id_as_canonical_identity(): void
    {
        config(['sdi.api_users_url' => 'https://users.test/api/v1']);
        Http::fake([
            'users.test/api/v1/users/me' => Http::response([
                'status' => 'success',
                'data' => [
                    'user' => [
                        'id' => 'b8e087c7-f205-42d8-9227-27e2f8a5b621',
                        'nim' => 'ifs24099',
                        'username' => 'ifs24099',
                        'name' => 'Pengguna SDI',
                        'email' => 'ifs24099@del.ac.id',
                        'roles' => ['Admin'],
                    ],
                ],
            ]),
        ]);

        $this->withSession(['auth_token' => 'test-token']);
        $auth = app(CheckAuthMiddleware::class)->resolveSessionAuth();

        $this->assertNotNull($auth);
        $this->assertSame('b8e087c7-f205-42d8-9227-27e2f8a5b621', $auth->id);
        $this->assertDatabaseHas('users', [
            'id' => 'b8e087c7-f205-42d8-9227-27e2f8a5b621',
            'sso_user_id' => 'b8e087c7-f205-42d8-9227-27e2f8a5b621',
            'nim' => 'ifs24099',
        ]);
    }

    public function test_api_token_auth_matches_session_auth_identity(): void
    {
        config(['sdi.api_users_url' => 'https://users.test/api/v1']);
        Http::fake([
            'users.test/api/v1/users/me' => Http::response([
                'status' => 'success',
                'data' => [
                    'user' => [
                        'id' => '5edb7e3d-aef8-4d55-9461-c664f1659cf2',
                        'nim' => 'ifs24100',
                        'username' => 'ifs24100',
                        'name' => 'Pengguna API',
                        'email' => 'ifs24100@del.ac.id',
                        'roles' => ['Admin'],
                    ],
                ],
            ]),
        ]);

        $request = Request::create('/api/test', 'GET', [], [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer test-token',
        ]);
        $captured = null;

        app(ApiCheckTokenMiddleware::class)->handle($request, function ($incoming) use (&$captured) {
            $captured = $incoming->attributes->get('auth');

            return response()->json(['status' => 'success']);
        });

        $this->assertNotNull($captured);
        $this->assertSame('5edb7e3d-aef8-4d55-9461-c664f1659cf2', $captured->id);
        $this->assertSame(['Kerjasama.Admin'], $captured->akses);
        $this->assertFalse($captured->is_master_admin);
        $this->assertContains('Admin', $captured->roles);
    }

    public function test_api_token_auth_does_not_restore_inactive_account_roles(): void
    {
        config(['sdi.api_users_url' => 'https://users.test/api/v1']);
        $userId = '82fac938-1f63-4178-9f25-c55d9f2e6f61';
        HakAksesModel::create([
            'id' => $userId,
            'sso_user_id' => $userId,
            'nim' => 'ifs24101',
            'username' => 'ifs24101',
            'name' => 'Pengguna Nonaktif',
            'email' => 'ifs24101@del.ac.id',
            'password_hash' => '',
            'is_active' => false,
            'status' => 'Unenrolled',
            'akses' => '',
            'peran' => 'pegawai',
            'is_master_admin' => false,
        ]);

        Http::fake([
            'users.test/api/v1/users/me' => Http::response([
                'status' => 'success',
                'data' => [
                    'user' => [
                        'id' => $userId,
                        'nim' => 'ifs24101',
                        'username' => 'ifs24101',
                        'name' => 'Pengguna Nonaktif',
                        'email' => 'ifs24101@del.ac.id',
                        'roles' => ['Admin'],
                    ],
                ],
            ]),
        ]);

        $request = Request::create('/api/test', 'GET', [], [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer test-token',
        ]);
        $captured = null;

        app(ApiCheckTokenMiddleware::class)->handle($request, function ($incoming) use (&$captured) {
            $captured = $incoming->attributes->get('auth');

            return response()->json(['status' => 'success']);
        });

        $this->assertNotNull($captured);
        $this->assertSame([], $captured->roles);
        $this->assertSame([], $captured->akses);
        $this->assertFalse($captured->is_master_admin);
    }

    public function test_account_controller_uses_users_id_and_active_flag(): void
    {
        $this->seed(MasterAdminSeeder::class);

        $this->loginSdi('ifs24039');
        $session = $this->withSession(['auth_token' => 'token-sdi']);

        $response = $session->postJson('/admin/hak-akses/accounts', [
            'name' => 'Pengguna Test',
            'email' => 'pengguna.test@del.ac.id',
            'peran' => 'pegawai',
            'scope' => null,
            'akses' => 'user',
            'jabatan' => 'Pengguna',
            'cakupan' => 'Sesuai unit kerja',
        ])->assertCreated();

        $accountId = $response->json('account.id');
        $this->assertDatabaseHas('users', [
            'id' => $accountId,
            'is_active' => true,
            'status' => 'Enrolled',
        ]);

        $session->patchJson("/admin/hak-akses/accounts/{$accountId}/status")
            ->assertOk();

        $this->assertDatabaseHas('users', [
            'id' => $accountId,
            'is_active' => false,
            'status' => 'Unenrolled',
        ]);

        $session->deleteJson("/admin/hak-akses/accounts/{$accountId}")
            ->assertOk();

        $this->assertDatabaseMissing('users', ['id' => $accountId]);
    }

    public function test_master_admin_and_kaprodi_sync_seamlessly_across_modules_a_b_and_c(): void
    {
        Storage::fake('local');
        $this->seed(ModulBSeeder::class);
        $this->seed(MasterAdminSeeder::class);

        // 1. Login SDI Master Admin (Modul A) -> tercatat di users, pengguna, dan audit_logs
        $masterRecord = $this->loginSdi('ifs24039');
        $masterUserId = (string) $masterRecord->id;
        $this->assertNotEmpty($masterUserId);
        $this->assertDatabaseHas('users', ['id' => $masterUserId]);
        $this->assertDatabaseHas('pengguna', ['user_id' => $masterUserId, 'peran' => 'Admin']);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $masterUserId, 'action' => 'LOGIN']);

        // 2. Master Admin mendaftarkan Kaprodi S1-IF lewat /admin/hak-akses/accounts (Modul A)
        //    -> otomatis tersambung ke prodi UUID (Modul C ProdiScope) dan pengguna INT (Modul B)
        $session = $this->withSession(['auth_token' => 'token-sdi']);

        $enrollRes = $session->postJson('/admin/hak-akses/accounts', [
            'name' => 'Kaprodi Informatika',
            'email' => 'kaprodi.if@del.ac.id',
            'peran' => 'kaprodi',
            'scope' => 'S1-IF',
            'akses' => 'user',
            'jabatan' => 'Kaprodi S1 Informatika',
            'cakupan' => 'S1 Informatika',
        ])->assertCreated();

        $kaprodiHakId = $enrollRes->json('account.id');
        $kaprodiRecord = HakAksesModel::findOrFail($kaprodiHakId);
        $kaprodiUserId = (string) $kaprodiRecord->id;
        $ifProdiUuid = (string) DB::table('prodi')->where('kode', 'S1-IF')->value('id');
        $ifMbProdiId = (int) DB::table('modul_b_prodi')->where('kode', 'S1-IF')->value('id');

        $this->assertDatabaseHas('users', [
            'id' => $kaprodiUserId,
            'prodi_id' => $ifProdiUuid,
        ]);
        $this->assertDatabaseHas('pengguna', [
            'user_id' => $kaprodiUserId,
            'prodi_id' => $ifMbProdiId,
        ]);

        // Modul C ProdiScope langsung mengenali Kaprodi tanpa error "belum terhubung ke prodi"
        $prodiScope = app(ProdiScope::class);
        $this->assertSame([$ifProdiUuid], $prodiScope->allowedProgramIds($kaprodiUserId));
        $this->assertNull($prodiScope->message($kaprodiUserId));

        // 3. Master Admin membuat naskah MoU lewat API Modul B dengan sesi browser aktif
        $mitraId = DB::table('mitra')->insertGetId([
            'nama' => 'PT Integrasi Nusantara',
            'asal_mitra' => 'Nasional',
            'bidang_mitra' => 'Industri',
            'aktif' => true,
        ]);
        $fiteMbId = (int) DB::table('fakultas')->where('kode', 'FITE')->value('id');

        $createRes = $session->post('/api/modul-b/naskah', [
            'jenis' => 'MoU',
            'status' => 'Aktif',
            'mitra_id' => $mitraId,
            'nomor_dokumen' => '001/ITDEL-INT/MOU/2026',
            'judul' => 'MoU Integrasi Lintas Modul',
            'tgl_mulai' => now()->subMonth()->toDateString(),
            'tgl_berakhir' => now()->addDays(15)->toDateString(),
            'tingkat' => 'Unit',
            'units' => [
                ['fakultas_id' => $fiteMbId, 'prodi_id' => $ifMbProdiId],
            ],
            'tridharma' => ['Pendidikan'],
            'berkas_pdf' => UploadedFile::fake()->create('mou-integrasi.pdf', 120, 'application/pdf'),
        ])->assertCreated();

        $naskahId = (int) $createRes->json('data.id');
        $kodeDokumen = (string) $createRes->json('data.kode_dokumen');
        $masterPenggunaId = (int) DB::table('pengguna')->where('user_id', $masterUserId)->value('id');

        $this->assertDatabaseHas('naskah', [
            'id' => $naskahId,
            'dibuat_oleh' => $masterPenggunaId,
        ]);
        // Trigger otomatis menyinkronkan naskah_unit (Modul B) -> naskah_prodi (Modul C)
        $this->assertDatabaseHas('naskah_prodi', [
            'naskah_id' => $naskahId,
            'prodi_id' => $ifProdiUuid,
        ]);

        // Halaman Modul B (/admin/mou) tanpa middleware check.auth tetap mengenali Master Admin & notifikasinya
        $session->get('/admin/mou')
            ->assertOk()
            ->assertSee('Master Admin (ifs24039)');

        // 4. Kaprodi mengirim komentar ketidaksesuaian (Modul C) -> Master Admin menerima notifikasi & tampil di Beranda Modul A
        $comment = app(NaskahCommentService::class)->create(
            $naskahId,
            $kaprodiUserId,
            'Mohon cek kembali nomor dokumen mitra.',
            'Lainnya',
            'Judul naskah',
        );

        $this->assertDatabaseHas('notifications', [
            'user_id' => $masterUserId,
            'comment_id' => $comment->id,
            'naskah_id' => $naskahId,
            'type' => NaskahCommentService::NOTIFY_NEW,
        ]);

        $dashboardProps = app(ModuleADashboardService::class)->props($masterUserId, 'Master Admin', 'admin', true);
        $this->assertNotEmpty($dashboardProps['pendingComments']);
        $this->assertSame($comment->id, $dashboardProps['pendingComments'][0]['id']);
        $this->assertSame(1, $dashboardProps['stats']['totalFiles']);

        // 5. Unduh dokumen naskah Modul B lewat endpoint Modul A (/documents/{kode}/download/pdf) juga berhasil & tercatat di audit_logs
        $session->get("/documents/{$kodeDokumen}/download/pdf")->assertOk();
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'DOWNLOAD',
            'entity_id' => (string) $naskahId,
        ]);
    }
}
