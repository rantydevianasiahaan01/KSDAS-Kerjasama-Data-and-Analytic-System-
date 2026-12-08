<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class KsdasAuthFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('m_hak_akses')) {
            Schema::create('m_hak_akses', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('user_id')->unique();
                $table->text('akses');
                $table->timestamps();
            });
        }
    }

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
        ]);

        $response = $this->get('/auth/login');

        $response->assertStatus(200)
            ->assertSee('Kerjasama Data Analytics System')
            ->assertSee('Biro Kerjasama Institut Teknologi Del')
            ->assertSee('Institut Teknologi Del')
            ->assertSee('Masuk menggunakan akun SDI institusi atau akun Master Admin.')
            ->assertSee('Masuk dengan akun SDI')
            ->assertSee('Masukkan NIM (mis. 11S24039)')
            ->assertSee('Masukkan kata sandi')
            ->assertSee('Disclaimer:')
            ->assertSee('Personal information would be shared with the service if you proceed.')
            ->assertSee('login-livewire-v1.js');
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

    public function test_authenticated_regular_user_is_routed_to_user_dashboard_and_blocked_from_admin(): void
    {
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
}
