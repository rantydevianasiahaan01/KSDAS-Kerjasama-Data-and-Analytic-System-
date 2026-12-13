<?php

namespace Tests\Feature\ModulB;

use App\Models\ModulB\Mitra;
use App\Models\ModulB\Naskah;
use App\Models\ModulB\Pengguna;
use Illuminate\Support\Facades\Route;

/**
 * Audit keamanan Modul B (prioritas 1): halaman & API wajib login, aksi tulis hanya admin.
 * Login memakai sesi akun demo (lihat ModulBTestCase::loginSebagai).
 */
class ModulBHakAksesTest extends ModulBTestCase
{
    public function test_tamu_tanpa_login_dialihkan_dari_halaman_modul_b(): void
    {
        $this->loginSebagai(null);

        foreach (['/admin/mou', '/admin/pks/catat', '/admin/ia/impor', '/mou', '/pks', '/ia'] as $url) {
            $this->get($url)->assertRedirect(route('auth.login'));
        }
    }

    public function test_tamu_tanpa_login_ditolak_api_dengan_401_dan_data_tidak_berubah(): void
    {
        $this->loginSebagai(null);
        $jumlahMitra = Mitra::count();
        $mitra = Mitra::firstOrFail();

        $this->getJson('/api/modul-b/naskah')
            ->assertStatus(401)
            ->assertJsonPath('success', false);
        $this->getJson('/api/modul-b/mitra')->assertStatus(401);
        $this->postJson('/api/modul-b/mitra', ['nama' => 'Mitra Tanpa Login'])->assertStatus(401);
        $this->deleteJson("/api/modul-b/mitra/{$mitra->id}")->assertStatus(401);
        $this->postJson('/api/modul-b/impor/pratinjau', [])->assertStatus(401);

        $this->assertSame($jumlahMitra, Mitra::count());
        $this->assertDatabaseMissing('mitra', ['nama' => 'Mitra Tanpa Login']);
    }

    public function test_user_bukan_admin_hanya_bisa_membaca(): void
    {
        $this->loginSebagai('user');
        $mitra = Mitra::firstOrFail();
        $draft = Naskah::create([
            'jenis' => 'MoU',
            'judul' => 'Draft milik admin',
            'status' => 'Draft',
            'dibuat_oleh' => Pengguna::firstOrFail()->id,
        ]);

        // Halaman: user boleh membuka daftar user, tidak boleh halaman admin.
        $this->get('/mou')->assertOk();
        $this->get('/admin/mou')->assertForbidden();
        $this->get('/admin/mou/catat')->assertForbidden();

        // API baca: boleh.
        $this->getJson('/api/modul-b/naskah')->assertOk();
        $this->getJson("/api/modul-b/naskah/{$draft->id}")->assertOk();
        $this->getJson('/api/modul-b/mitra')->assertOk();

        // API tulis & impor: ditolak 403, data tidak berubah.
        $this->postJson('/api/modul-b/mitra', ['nama' => 'Mitra Dari User'])->assertForbidden();
        $this->putJson("/api/modul-b/mitra/{$mitra->id}", ['nama' => 'Diubah User'])->assertForbidden();
        $this->deleteJson("/api/modul-b/mitra/{$mitra->id}")->assertForbidden();
        $this->postJson('/api/modul-b/naskah', ['jenis' => 'MoU', 'judul' => 'Dari User'])->assertForbidden();
        $this->putJson("/api/modul-b/naskah/{$draft->id}", ['judul' => 'Diubah User'])->assertForbidden();
        $this->deleteJson("/api/modul-b/naskah/{$draft->id}")->assertForbidden();
        $this->postJson('/api/modul-b/impor/pratinjau', [])->assertForbidden();
        $this->getJson('/api/modul-b/impor')->assertForbidden();
        $this->postJson('/api/modul-b/cron/perbarui-status')->assertForbidden();

        $this->assertDatabaseHas('mitra', ['id' => $mitra->id, 'nama' => $mitra->nama]);
        $this->assertDatabaseMissing('mitra', ['nama' => 'Mitra Dari User']);
        $this->assertDatabaseHas('naskah', ['id' => $draft->id, 'judul' => 'Draft milik admin']);
    }

    public function test_admin_boleh_membuka_halaman_admin_dan_mengubah_data(): void
    {
        $this->loginSebagai('admin');

        $this->get('/admin/mou')->assertOk();
        $this->get('/mou')->assertOk();
        $this->postJson('/api/modul-b/mitra', ['nama' => 'Mitra Dari Admin'])->assertCreated();
        $this->assertDatabaseHas('mitra', ['nama' => 'Mitra Dari Admin']);
    }

    /**
     * Penjaga regresi: setiap route API Modul B wajib login, dan setiap route yang bukan GET
     * (serta seluruh alur impor) wajib admin. Route baru yang lupa dijaga membuat tes ini gagal.
     */
    public function test_semua_route_api_modul_b_terjaga(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with($route->uri(), 'api/modul-b/'));

        $this->assertNotEmpty($routes);

        foreach ($routes as $route) {
            $middleware = $route->gatherMiddleware();
            $label = implode('|', $route->methods()).' '.$route->uri();

            $this->assertContains('api.session.auth', $middleware, "{$label} belum wajib login.");

            $mengubahData = array_diff($route->methods(), ['GET', 'HEAD']) !== [];
            if ($mengubahData || str_starts_with($route->uri(), 'api/modul-b/impor')) {
                $this->assertContains('role:admin', $middleware, "{$label} belum dibatasi untuk admin.");
            }
        }
    }
}
