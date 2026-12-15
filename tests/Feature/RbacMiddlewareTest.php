<?php

namespace Tests\Feature;

use App\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Feature\ModulC\Concerns\FakeCheckAuthMiddleware;
use Tests\Feature\ModulC\Concerns\LoginUji;
use Tests\TestCase;

/**
 * RBAC terpusat: middleware role:<peran,...> (RoleMiddleware) dan pemasangannya di route.
 */
class RbacMiddlewareTest extends TestCase
{
    use LoginUji;
    use RefreshDatabase;

    /** @param  list<string>  $roles */
    private function allows(?object $auth, array $roles): bool
    {
        $request = Request::create('/uji');
        $request->setRouteResolver(fn () => null);
        if ($auth !== null) {
            $request->attributes->set('auth', $auth);
        }

        try {
            return (new RoleMiddleware)->handle($request, fn () => response('ok'), ...$roles)->getStatusCode() === 200;
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());

            return false;
        }
    }

    private function localUser(string $role, bool $active = true): string
    {
        $id = (string) Str::uuid();
        DB::table('users')->insert([
            'id' => $id,
            'email' => "{$id}@uji.test",
            'password_hash' => 'x',
            'role_id' => DB::table('roles')->where('name', $role)->value('id'),
            'is_active' => $active,
        ]);

        return $id;
    }

    public function test_admin_dikenali_dari_role_sdi_akses_lokal_dan_master_admin(): void
    {
        foreach ([
            ['roles' => ['Admin']],
            ['roles' => ['Super.Admin']],
            ['roles' => ['Dosen'], 'akses' => ['Kerjasama.Admin']],
            ['is_master_admin' => true],
        ] as $auth) {
            $this->assertTrue($this->allows((object) $auth, ['admin']), json_encode($auth));
        }
    }

    public function test_bukan_admin_dan_tanpa_login_ditolak(): void
    {
        $this->assertFalse($this->allows(null, ['admin']));
        $this->assertFalse($this->allows((object) [], ['admin', 'kaprodi']));
        $this->assertFalse($this->allows((object) ['roles' => ['Dosen'], 'akses' => [], 'is_master_admin' => false], ['admin']));
        // peran "admin" tanpa roles/akses = akun yang dinonaktifkan: bukan admin.
        $this->assertFalse($this->allows((object) ['id' => $this->localUser('admin', false), 'roles' => [], 'akses' => [], 'peran' => 'admin'], ['admin']));
    }

    public function test_peran_lain_dari_sdi_atau_akun_lokal_yang_aktif(): void
    {
        $this->assertTrue($this->allows((object) ['roles' => ['Kaprodi']], ['admin', 'kaprodi']));
        $this->assertTrue($this->allows((object) ['id' => $this->localUser('kaprodi'), 'roles' => []], ['admin', 'kaprodi']));

        $this->assertFalse($this->allows((object) ['id' => $this->localUser('kaprodi')], ['admin']));
        $this->assertFalse($this->allows((object) ['id' => $this->localUser('kaprodi', false), 'peran' => 'kaprodi'], ['admin', 'kaprodi']));
        $this->assertFalse($this->allows((object) ['id' => $this->localUser('dekan'), 'roles' => ['Dekan']], ['admin', 'kaprodi']));
        // Admin tidak otomatis lolos bila route hanya menyebut peran lain.
        $this->assertFalse($this->allows((object) ['roles' => ['Admin']], ['kaprodi']));
    }

    public function test_role_tanpa_parameter_adalah_salah_konfigurasi(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->allows((object) ['roles' => ['Admin']], []);
    }

    public function test_semua_route_admin_yang_wajib_login_memakai_role_admin(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes())->filter(fn ($route) => str_starts_with((string) $route->getName(), 'admin.'));
        $this->assertNotEmpty($routes);

        foreach ($routes as $route) {
            $middleware = $route->gatherMiddleware();
            $this->assertContains('role:admin', $middleware, $route->uri());
            $this->assertLessThan(array_search('role:admin', $middleware, true), array_search('check.auth', $middleware, true), $route->uri());
        }
    }

    public function test_route_admin_mengalihkan_halaman_dan_menolak_aksi(): void
    {
        $this->loginUserUji();
        $this->get('/admin/dashboard')->assertRedirect(route('user.dashboard'));
        $this->get('/admin/spmi-ami/impor')->assertRedirect(route('user.dashboard'));
        $this->getJson('/admin/dashboard')->assertForbidden();
        $this->post('/admin/panduan-sop/guides', ['title' => 'x', 'content' => 'y'])->assertForbidden();
        $this->postJson('/admin/study-programs', [])
            ->assertForbidden()
            ->assertExactJson(['ok' => false, 'status' => 'error', 'message' => RoleMiddleware::MESSAGE]);

        $this->loginAdminUji();
        $this->postJson('/admin/study-programs', [])->assertStatus(422);

        // Belum login tetap ditangani check.auth, bukan 403.
        $this->loginUji(null);
        $this->get('/admin/dashboard')->assertRedirect(route('auth.login'));
    }

    public function test_route_modul_c_dibatasi_sesuai_peran(): void
    {
        // Capaian AMI: kaprodi boleh mengunduh data prodinya (keputusan PM 14/12); dosen tidak.
        $kaprodi = $this->localUser('kaprodi');
        $faculty = (string) Str::uuid();
        $prodi = (string) Str::uuid();
        DB::table('faculties')->insert(['id' => $faculty, 'name' => 'Fakultas Uji']);
        DB::table('prodi')->insert(['id' => $prodi, 'faculty_id' => $faculty, 'name' => 'Prodi Uji']);
        DB::table('users')->where('id', $kaprodi)->update(['prodi_id' => $prodi]);
        $this->loginUji($this->localUser('dosen'));
        $this->get('/modul-c/ekspor/ami')->assertForbidden();
        $this->loginUji($kaprodi);
        $this->get('/modul-c/ekspor/ami')->assertOk();
        $this->patchJson('/modul-c/komentar/'.Str::uuid().'/tindaklanjuti')->assertForbidden();
        // Lolos RBAC lalu ditolak validasi (parameter kosong).
        $this->get('/modul-c/laporan-dikti')->assertStatus(422);
        $this->get('/modul-c/laporan-dikti/pdf')->assertStatus(422);

        $this->loginUji($this->localUser('dekan'));
        $this->get('/modul-c/laporan-dikti')->assertForbidden();
        $this->get('/modul-c/laporan-dikti/pdf')->assertForbidden();

        $this->loginAdminUji();
        $this->get('/modul-c/laporan-dikti')->assertStatus(422);
        $this->patchJson('/modul-c/komentar/'.Str::uuid().'/tindaklanjuti')->assertNotFound();
    }

    /** Setelah dinonaktifkan, roles & akses kosong tetapi users.role_id masih admin. */
    public function test_admin_yang_dinonaktifkan_kehilangan_akses_modul_c(): void
    {
        $this->loginUji($this->localUser('admin', false));
        FakeCheckAuthMiddleware::$auth->peran = 'admin';

        $this->get('/admin/analisis')->assertRedirect(route('user.dashboard'));
        $this->get('/modul-c/ekspor/ami')->assertForbidden();
        $this->get('/modul-c/laporan-dikti')->assertForbidden();
        $this->patchJson('/modul-c/komentar/'.Str::uuid().'/tindaklanjuti')->assertForbidden();
    }

    public function test_api_sinkronisasi_direktori_menjawab_403_json_bukan_500(): void
    {
        config(['sdi.api_users_url' => 'https://users.test/api/v1']);
        Http::fake(['users.test/*' => Http::response(['status' => 'success', 'data' => ['user' => [
            'id' => (string) Str::uuid(), 'name' => 'Dosen', 'roles' => ['Dosen'],
        ]]])]);

        $this->withToken('token-uji')->post('/api/module-a/directory/sync')
            ->assertForbidden()
            ->assertJson(['status' => 'error', 'message' => RoleMiddleware::MESSAGE]);
    }
}
