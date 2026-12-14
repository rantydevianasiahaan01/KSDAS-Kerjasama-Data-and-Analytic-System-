<?php

namespace Tests\Feature;

use App\Http\Middleware\RoleMiddleware;
use App\Models\HakAksesModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RbacMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    private const USER_ID = '00000000-0000-0000-0000-000000000009';

    protected function setUp(): void
    {
        parent::setUp();

        config(['sdi.api_users_url' => 'https://users.test/api/v1']);

        Route::middleware(['web', 'check.auth', 'role:admin,kaprodi'])
            ->get('/_rbac/admin-kaprodi', fn () => 'ok');
        Route::middleware(['web', 'role:admin'])
            ->get('/_rbac/tanpa-auth', fn () => 'ok');
    }

    public function test_every_admin_route_requires_the_admin_role(): void
    {
        $adminRoutes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with($route->uri(), 'admin/'));

        $this->assertNotEmpty($adminRoutes);

        foreach ($adminRoutes as $route) {
            $middleware = $route->gatherMiddleware();
            $label = implode('|', $route->methods()).' '.$route->uri();

            $this->assertContains('check.auth', $middleware, $label);
            $this->assertContains('role:admin', $middleware, $label);
            $this->assertLessThan(
                array_search('role:admin', $middleware, true),
                array_search('check.auth', $middleware, true),
                "check.auth harus berjalan sebelum role:admin pada {$label}",
            );
        }
    }

    #[DataProvider('sdiAdminRoles')]
    public function test_sdi_admin_roles_are_allowed(string $role): void
    {
        $this->loginAs([$role]);

        $this->getJson('/_rbac/admin-kaprodi')->assertOk();
    }

    public static function sdiAdminRoles(): array
    {
        return [['Admin'], ['Super.Admin']];
    }

    public function test_local_admin_access_is_allowed_without_an_sdi_admin_role(): void
    {
        $this->loginAs(['Dosen'], ['akses' => 'Kerjasama.Admin', 'peran' => 'pegawai']);

        $this->getJson('/_rbac/admin-kaprodi')->assertOk();
    }

    public function test_non_admin_is_redirected_from_pages_but_gets_403_for_json_and_writes(): void
    {
        $this->loginAs(['Dosen']);

        $this->get('/admin/dashboard')->assertRedirect(route('user.dashboard'));
        $this->getJson('/admin/dashboard')->assertForbidden();
        $this->post('/admin/panduan-sop/guides', ['title' => 'X', 'content' => 'Y'])->assertForbidden();
        $this->deleteJson('/admin/hak-akses/accounts/'.Str::uuid())->assertForbidden();

        $this->assertDatabaseMissing('guides', ['title' => 'X']);
    }

    public function test_peran_admin_label_without_admin_access_does_not_grant_admin(): void
    {
        $this->loginAs(['Dosen'], ['akses' => '', 'peran' => 'admin']);

        $this->getJson('/admin/dashboard')->assertForbidden();
        $this->getJson('/_rbac/admin-kaprodi')->assertForbidden();
    }

    public function test_local_peran_matches_a_named_role_only_where_it_is_listed(): void
    {
        $this->loginAs(['Dosen'], ['akses' => '', 'peran' => 'kaprodi']);

        $this->getJson('/_rbac/admin-kaprodi')->assertOk();
        $this->getJson('/admin/dashboard')->assertForbidden();
    }

    public function test_inactive_local_account_loses_its_local_roles(): void
    {
        $this->loginAs(['Dosen'], [
            'akses' => 'Kerjasama.Admin',
            'peran' => 'kaprodi',
            'status' => 'inactive',
        ]);

        $this->getJson('/_rbac/admin-kaprodi')->assertForbidden();
        $this->getJson('/admin/dashboard')->assertForbidden();
    }

    public function test_demo_user_cannot_manage_access_rights(): void
    {
        config(['ksdas.demo_login' => true]);

        $this->withSession(['ksdas_demo_user' => 'user'])
            ->postJson('/admin/hak-akses/accounts', [
                'name' => 'Penyusup',
                'email' => 'penyusup@example.test',
                'peran' => 'admin',
                'akses' => 'admin',
                'jabatan' => 'X',
                'cakupan' => 'X',
            ])->assertForbidden();

        $this->assertDatabaseMissing('m_hak_akses', ['email' => 'penyusup@example.test']);
    }

    public function test_request_without_auth_is_denied(): void
    {
        $this->get('/_rbac/tanpa-auth')->assertForbidden();
    }

    public function test_role_without_parameter_is_a_configuration_error(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new RoleMiddleware)->handle(Request::create('/uji'), fn () => response('ok'));
    }

    public function test_directory_sync_api_answers_403_json_for_non_admin(): void
    {
        $this->loginAs(['Dosen']);

        $this->withToken('test-token')->post('/api/module-a/directory/sync')
            ->assertForbidden()
            ->assertExactJson(['ok' => false, 'status' => 'error', 'message' => RoleMiddleware::MESSAGE]);
    }

    /**
     * @param  array<int, string>  $sdiRoles
     * @param  array<string, mixed>|null  $localAccess
     */
    private function loginAs(array $sdiRoles, ?array $localAccess = null): void
    {
        Http::fake([
            'users.test/api/v1/users/me' => Http::response([
                'status' => 'success',
                'data' => [
                    'user' => [
                        'id' => self::USER_ID,
                        'name' => 'Pengguna Uji',
                        'username' => 'pengguna.uji',
                        'roles' => $sdiRoles,
                    ],
                ],
            ]),
        ]);

        if ($localAccess !== null) {
            HakAksesModel::create([
                'id' => (string) Str::uuid(),
                'user_id' => self::USER_ID,
                'username' => 'pengguna.uji',
                'name' => 'Pengguna Uji',
                'status' => 'active',
                'is_master_admin' => false,
                ...$localAccess,
            ]);
        }

        $this->withSession(['auth_token' => 'test-token']);
    }
}
