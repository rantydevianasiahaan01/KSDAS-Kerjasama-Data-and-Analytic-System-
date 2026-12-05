<?php

namespace Tests\Feature;

use App\Livewire\Auth\LoginLivewire;
use Livewire\Livewire;
use Tests\TestCase;

class KsdasDemoLoginTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['ksdas.demo_login' => true]);
    }

    public function test_demo_credentials_log_in_without_sso(): void
    {
        Livewire::test(LoginLivewire::class)
            ->set('username', 'admin')
            ->set('password', 'admin123')
            ->call('submit')
            ->assertRedirect(route('app.beranda'));

        $this->assertSame('admin', session('ksdas_demo_user'));
    }

    public function test_wrong_demo_password_falls_through_to_regular_validation(): void
    {
        Livewire::test(LoginLivewire::class)
            ->set('username', 'admin')
            ->set('password', 'salah')
            ->call('submit')
            ->assertHasErrors(['systemId', 'info']);

        $this->assertNull(session('ksdas_demo_user'));
    }

    public function test_one_click_demo_login_and_login_page_lists_accounts(): void
    {
        $this->get('/auth/login')->assertSee('Akun Demo (data dummy)')->assertSee('admin123');

        Livewire::test(LoginLivewire::class)
            ->call('demoLogin', 'user')
            ->assertRedirect(route('app.beranda'));

        $this->assertSame('user', session('ksdas_demo_user'));
    }

    public function test_demo_admin_reaches_admin_pages(): void
    {
        $session = $this->withSession(['ksdas_demo_user' => 'admin']);

        $session->get('/app/beranda')->assertRedirect(route('admin.dashboard'));
        $session->get('/admin/hak-akses')->assertOk()->assertSee('data-react-page="admin/hak-akses"', false);
        $session->get('/admin/riwayat')->assertOk()->assertSee('data-react-page="admin/riwayat"', false);
        $session->get('/admin/struktur-organisasi')->assertOk()->assertSee('data-react-page="admin/struktur-organisasi"', false);
        $session->get('/admin/panduan-sop')->assertOk()->assertSee('data-react-page="admin/panduan-sop"', false);
        $session->get('/admin/mou')->assertOk()->assertSee('data-react-page="placeholder"', false);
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

        Livewire::test(LoginLivewire::class)->call('demoLogin', 'admin')->assertHasErrors('username');
    }

    public function test_logout_ends_demo_session(): void
    {
        $this->withSession(['ksdas_demo_user' => 'admin'])->get('/auth/logout')->assertOk();

        $this->assertNull(session('ksdas_demo_user'));
    }
}
