<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Tema mengikuti pilihan pengguna sejak halaman login, bukan bawaan laptop/browser. */
class ThemePreferenceTest extends TestCase
{
    use RefreshDatabase;

    private const DEMO_USER_ID = '00000000-0000-0000-0000-00000000d002';

    protected function setUp(): void
    {
        parent::setUp();

        config(['ksdas.demo_login' => true]);
    }

    public function test_login_page_offers_theme_toggle_and_ignores_system_preference(): void
    {
        $this->get('/auth/login')
            ->assertOk()
            ->assertSee('aria-label="Tema tampilan"', false)
            ->assertSee("ksdasTheme.choose('dark')", false)
            ->assertDontSee('matchMedia', false);
    }

    public function test_every_page_after_login_receives_the_account_theme(): void
    {
        $session = $this->withSession(['ksdas_demo_user' => 'user']);
        $session->get('/dashboard')->assertOk()->assertSee('})(\'light\');', false);

        $session->patchJson('/module-a/theme', ['theme' => 'dark'])->assertOk();

        foreach (['/dashboard', '/panduan-sop'] as $url) {
            $session->get($url)
                ->assertOk()
                ->assertSee('})(\'dark\');', false)
                ->assertDontSee('matchMedia', false);
        }
    }

    public function test_account_theme_wins_over_stale_session_and_session_is_cleared_on_logout(): void
    {
        $session = $this->withSession(['ksdas_demo_user' => 'user', 'ksdas_theme_pref' => 'light']);
        $session->get('/dashboard')->assertOk();
        DB::table('users')->where('id', self::DEMO_USER_ID)->update(['theme_pref' => 'dark']);

        $session->get('/dashboard')->assertOk()->assertSee('})(\'dark\');', false);
        $session->get('/auth/logout')->assertOk()->assertSessionMissing('ksdas_theme_pref');
    }
}
