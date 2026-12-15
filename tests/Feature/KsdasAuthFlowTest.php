<?php

namespace Tests\Feature;

use App\Livewire\Auth\LoginLivewire;
use App\Models\HakAksesModel;
use App\Services\OidcService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class KsdasAuthFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_route_redirects_to_blade_auth_login(): void
    {
        $this->get('/login')->assertRedirect(route('auth.login'));
    }

    public function test_auth_login_renders_blade_view_matching_ksdas_design(): void
    {
        config([
            'sdi.oidc_issuer' => 'https://sdi.test/api/openId',
            'sdi.oidc_client_id' => 'client-abc',
            'sdi.oidc_client_secret' => 'secret',
            'ksdas.demo_login' => false,
        ]);

        $response = $this->get('/auth/login');

        $response->assertStatus(200)
            ->assertSee('Kerjasama Data Analytics System')
            ->assertSee('Biro Kerjasama Institut Teknologi Del')
            ->assertSee('Institut Teknologi Del')
            ->assertSee('Masuk menggunakan akun SDI institusi.')
            ->assertSee('Masuk dengan akun SDI')
            ->assertDontSee('Masukkan kata sandi')
            ->assertSee('Disclaimer:')
            ->assertSee('Personal information would be shared with the service if you proceed.')
            ->assertSee('login-livewire-v1.js');
    }

    public function test_demo_accounts_can_login_with_form_only_when_enabled(): void
    {
        config(['ksdas.demo_login' => true]);
        $this->get('/auth/login')->assertOk()->assertSee('Masukkan kata sandi');

        foreach (['admin' => 'admin123', 'user' => 'user123'] as $username => $password) {
            Livewire::test(LoginLivewire::class)
                ->set('username', $username)->set('password', $password)
                ->call('submit')->assertRedirect(route('app.beranda'));
            $this->assertSame($username, session('ksdas_demo_user'));
            session()->flush();
        }

        config(['ksdas.demo_login' => false]);
        Livewire::test(LoginLivewire::class)
            ->set('username', 'admin')->set('password', 'admin123')
            ->call('submit')->assertHasErrors('username')->assertNoRedirect();
    }

    public function test_unauthenticated_requests_to_react_pages_redirect_to_login(): void
    {
        $this->get('/admin/dashboard')->assertRedirect(route('auth.login'));
        $this->get('/dashboard')->assertRedirect(route('auth.login'));
        $this->get('/app/beranda')->assertRedirect(route('auth.login'));
    }

    public function test_authenticated_admin_is_routed_to_admin_react_dashboard_with_auth_props(): void
    {
        Http::fake([
            '*/users/me' => Http::response([
                'status' => 'success',
                'data' => [
                    'user' => [
                        'id' => '00000000-0000-0000-0000-000000000001',
                        'name' => 'Admin Kerjasama',
                        'username' => 'admin.kerjasama',
                        'roles' => ['Admin'],
                        'gender' => 'M',
                    ],
                ],
            ], 200),
        ]);

        $this->withSession(['auth_token' => 'fake-token'])
            ->get('/app/beranda')
            ->assertRedirect(route('admin.dashboard'));

        $response = $this->withSession(['auth_token' => 'fake-token'])
            ->get('/admin/dashboard');

        $response->assertStatus(200)
            ->assertSee('data-react-page="admin/dashboard"', false)
            ->assertSee('Admin Kerjasama');
    }

    public function test_first_time_unenrolled_user_can_only_access_struktur_organisasi_readonly(): void
    {
        Http::fake([
            '*/users/me' => Http::response([
                'status' => 'success',
                'data' => [
                    'user' => [
                        'id' => '00000000-0000-0000-0000-000000000002',
                        'name' => 'Dosen Baru',
                        'username' => 'dosen.baru',
                        'email' => 'dosen.baru@del.ac.id',
                        'roles' => ['Dosen'],
                        'gender' => 'F',
                    ],
                ],
            ], 200),
        ]);

        // Pertama kali login (belum diberi akses oleh admin) -> diarahkan ke Struktur Organisasi (read-only).
        $this->withSession(['auth_token' => 'fake-token'])
            ->get('/app/beranda')
            ->assertRedirect(route('user.struktur-organisasi'));

        // Tidak boleh mengakses beranda penuh, naskah kerjasama (MoU/PKS/IA), maupun halaman admin.
        foreach (['/dashboard', '/mou', '/pks', '/ia', '/analisis', '/admin/dashboard'] as $blocked) {
            $this->withSession(['auth_token' => 'fake-token'])
                ->get($blocked)
                ->assertRedirect(route('user.struktur-organisasi'));
        }

        $this->withSession(['auth_token' => 'fake-token'])
            ->getJson('/api/modul-b/naskah')
            ->assertForbidden();

        // Hanya Struktur Organisasi (read-only) yang dapat diakses.
        $this->withSession(['auth_token' => 'fake-token'])
            ->get('/struktur-organisasi')
            ->assertOk()
            ->assertSee('data-react-page="user/struktur-organisasi"', false)
            ->assertSee('&quot;limitedAccess&quot;:true', false);
    }

    public function test_authenticated_regular_user_is_routed_to_user_dashboard_and_blocked_from_admin(): void
    {
        HakAksesModel::create([
            'id' => '00000000-0000-0000-0000-000000000002',
            'sso_user_id' => '00000000-0000-0000-0000-000000000002',
            'name' => 'Dosen Pengusul',
            'username' => 'dosen.pengusul',
            'email' => 'dosen.pengusul@del.ac.id',
            'peran' => 'pegawai',
            'is_active' => true,
            'status' => 'Enrolled',
        ]);

        Http::fake([
            '*/users/me' => Http::response([
                'status' => 'success',
                'data' => [
                    'user' => [
                        'id' => '00000000-0000-0000-0000-000000000002',
                        'name' => 'Dosen Pengusul',
                        'username' => 'dosen.pengusul',
                        'roles' => ['Dosen'],
                        'gender' => 'F',
                    ],
                ],
            ], 200),
        ]);

        $this->withSession(['auth_token' => 'fake-token'])
            ->get('/app/beranda')
            ->assertRedirect(route('user.dashboard'));

        $this->withSession(['auth_token' => 'fake-token'])
            ->get('/admin/dashboard')
            ->assertRedirect(route('user.dashboard'));

        $response = $this->withSession(['auth_token' => 'fake-token'])
            ->get('/dashboard');

        $response->assertStatus(200)
            ->assertSee('data-react-page="user/dashboard"', false)
            ->assertSee('Dosen Pengusul');
    }

    public function test_deactivated_user_cannot_login_or_access_application(): void
    {
        HakAksesModel::create([
            'id' => '00000000-0000-0000-0000-000000000099',
            'sso_user_id' => '00000000-0000-0000-0000-000000000099',
            'name' => 'Dosen Nonaktif',
            'username' => 'dosen.nonaktif',
            'email' => 'dosen.nonaktif@del.ac.id',
            'peran' => 'pegawai',
            'is_active' => false,
            'status' => 'Unenrolled',
        ]);

        Http::fake([
            '*/users/me' => Http::response([
                'status' => 'success',
                'data' => [
                    'user' => [
                        'id' => '00000000-0000-0000-0000-000000000099',
                        'name' => 'Dosen Nonaktif',
                        'username' => 'dosen.nonaktif',
                        'roles' => ['Dosen'],
                        'gender' => 'M',
                    ],
                ],
            ], 200),
            '*/auth/logout' => Http::response(['status' => 'success'], 200),
        ]);

        // 1) Diblokir saat OIDC callback login.
        $mockOidc = $this->mock(OidcService::class);
        $mockOidc->shouldReceive('complete')->once()->andReturn(['access_token' => 'blocked-token']);

        $this->get('/auth/openid/callback?code=abc&state=xyz')
            ->assertRedirect(route('auth.login'));
        $this->assertSame('', session('auth_token', ''));

        // 2) Sesi yang sudah ada ikut diputus pada semua halaman (termasuk Struktur Organisasi).
        $this->withSession(['auth_token' => 'blocked-token'])
            ->get('/struktur-organisasi')
            ->assertRedirect(route('auth.login'));

        $this->withSession(['auth_token' => 'blocked-token'])
            ->getJson('/api/modul-b/naskah')
            ->assertForbidden();
    }
}
