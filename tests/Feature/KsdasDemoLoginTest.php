<?php

namespace Tests\Feature;

use App\Livewire\Auth\LoginLivewire;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class KsdasDemoLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ksdas.demo_login' => true]);
    }

    public function test_demo_login_authenticates_via_form_and_helper_action(): void
    {
        $this->get('/auth/login')
            ->assertOk()
            ->assertSee('Kerjasama Data Analytics System');

        Livewire::test(LoginLivewire::class)
            ->set('username', 'user')
            ->set('password', 'user123')
            ->call('submit')
            ->assertRedirect(route('app.beranda'));

        $this->assertSame('user', session('ksdas_demo_user'));

        Livewire::test(LoginLivewire::class)
            ->call('demoLogin', 'admin')
            ->assertRedirect(route('app.beranda'));

        $this->assertSame('admin', session('ksdas_demo_user'));
    }

    public function test_demo_admin_reaches_admin_pages(): void
    {
        $session = $this->withSession(['ksdas_demo_user' => 'admin']);

        $session->get('/app/beranda')->assertRedirect(route('admin.dashboard'));
        $session->get('/admin/hak-akses')->assertOk()->assertSee('data-react-page="admin/hak-akses"', false);
        $session->get('/admin/riwayat')->assertOk()->assertSee('data-react-page="admin/riwayat"', false);
        $session->get('/admin/struktur-organisasi')->assertOk()->assertSee('data-react-page="admin/struktur-organisasi"', false);
        $session->get('/admin/panduan-sop')->assertOk()->assertSee('data-react-page="admin/panduan-sop"', false);
        $session->get('/admin/mou')->assertOk()->assertSee('data-react-page="modul-b/admin/mou"', false);
    }

    public function test_demo_user_gets_user_pages_and_is_kept_out_of_admin(): void
    {
        $session = $this->withSession(['ksdas_demo_user' => 'user']);

        $session->get('/app/beranda')->assertRedirect(route('user.dashboard'));
        $session->get('/admin/hak-akses')->assertRedirect(route('user.dashboard'));
        $session->get('/admin/struktur-organisasi')->assertRedirect(route('user.dashboard'));
        $session->get('/struktur-organisasi')->assertOk()->assertSee('data-react-page="user/struktur-organisasi"', false);
        $session->get('/panduan-sop')->assertOk()->assertSee('data-react-page="user/panduan-sop"', false);
    }

    public function test_demo_login_is_ignored_when_disabled(): void
    {
        config(['ksdas.demo_login' => false]);

        $this->withSession(['ksdas_demo_user' => 'admin'])->get('/admin/hak-akses')->assertRedirect(route('auth.login'));
        $this->get('/auth/login')->assertDontSee('Akun Demo (data dummy)');

        Livewire::test(LoginLivewire::class)->call('demoLogin', 'admin')->assertHasErrors('demo');
    }

    public function test_logout_ends_demo_session(): void
    {
        $this->withSession(['ksdas_demo_user' => 'admin'])->get('/auth/logout')->assertOk();

        $this->assertNull(session('ksdas_demo_user'));
    }
}
