<?php

namespace Tests\Feature;

use App\Models\HakAksesModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HakAksesSdiDirectoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['ksdas.demo_login' => true]);
    }

    public function test_hak_akses_page_passes_sdi_search_url_and_no_hardcoded_mock_directory(): void
    {
        $response = $this->withSession(['ksdas_demo_user' => 'admin'])
            ->get('/admin/hak-akses')
            ->assertOk();

        $response->assertSee('directorySearchUrl', false);
        $response->assertSee('\/admin\/hak-akses\/sdi-users', false);
        $response->assertDontSee('sdi-01', false);
    }

    public function test_demo_admin_searches_local_database_users_when_no_sdi_token(): void
    {
        HakAksesModel::create([
            'name' => 'Budi Santoso',
            'email' => 'budi.santoso@del.ac.id',
            'username' => 'budi.santoso',
            'peran' => 'pegawai',
            'position' => 'Staf Akademik',
            'cakupan' => 'Sesuai unit kerja',
        ]);

        $response = $this->withSession(['ksdas_demo_user' => 'admin'])
            ->getJson('/admin/hak-akses/sdi-users?q=budi')
            ->assertOk()
            ->assertJsonPath('source', 'local')
            ->assertJsonCount(1, 'users')
            ->assertJsonPath('users.0.name', 'Budi Santoso')
            ->assertJsonPath('users.0.email', 'budi.santoso@del.ac.id');

        $this->assertNotEmpty($response->json('warning'));
    }

    public function test_sdi_authenticated_admin_fetches_users_from_sdi_api(): void
    {
        config(['ksdas.demo_login' => false]);
        config(['sdi.api_users_url' => 'https://sdi-users.example.test']);

        HakAksesModel::create([
            'id' => '11111111-1111-1111-1111-111111111111',
            'sso_user_id' => '11111111-1111-1111-1111-111111111111',
            'username' => 'admin.sdi',
            'email' => 'admin.sdi@del.ac.id',
            'name' => 'Admin SDI',
            'akses' => 'Kerjasama.Admin',
            'peran' => 'admin',
            'is_master_admin' => true,
            'is_active' => true,
        ]);

        Http::fake([
            'https://sdi-users.example.test/users/me*' => Http::response([
                'status' => 'success',
                'data' => [
                    'user' => [
                        'id' => '11111111-1111-1111-1111-111111111111',
                        'name' => 'Admin SDI',
                        'username' => 'admin.sdi',
                        'email' => 'admin.sdi@del.ac.id',
                        'gender' => 'M',
                        'akses' => ['Kerjasama.Admin'],
                    ],
                ],
            ], 200),
            'https://sdi-users.example.test/users*' => Http::response([
                'status' => 'success',
                'data' => [
                    'users' => [
                        [
                            'id' => '22222222-2222-2222-2222-222222222222',
                            'name' => 'Dr. Tono Situmorang',
                            'username' => 'tono.situmorang',
                            'email' => 'tono.situmorang@del.ac.id',
                            'alias' => 'Dosen',
                            'nim' => '',
                        ],
                    ],
                ],
            ], 200),
        ]);

        $this->withSession(['auth_token' => 'fake-sdi-token'])
            ->getJson('/admin/hak-akses/sdi-users?q=tono')
            ->assertOk()
            ->assertJsonPath('source', 'sdi')
            ->assertJsonCount(1, 'users')
            ->assertJsonPath('users.0.sso_user_id', '22222222-2222-2222-2222-222222222222')
            ->assertJsonPath('users.0.name', 'Dr. Tono Situmorang')
            ->assertJsonPath('users.0.username', 'tono.situmorang')
            ->assertJsonPath('users.0.alias', 'Dosen');
    }

    public function test_store_saves_sdi_identity_fields_and_blocks_non_admin_search(): void
    {
        $this->withSession(['ksdas_demo_user' => 'user'])
            ->getJson('/admin/hak-akses/sdi-users?q=a')
            ->assertForbidden();

        $this->withSession(['ksdas_demo_user' => 'admin'])
            ->postJson('/admin/hak-akses/accounts', [
                'name' => 'Dr. Tono Situmorang',
                'email' => 'tono.situmorang@del.ac.id',
                'sso_user_id' => '22222222-2222-2222-2222-222222222222',
                'username' => 'tono.situmorang',
                'peran' => 'dekan',
                'scope' => 'fite',
                'akses' => 'user',
                'jabatan' => 'Dekan FITE',
                'cakupan' => 'Fakultas FITE',
                'term_start' => '2026-12-15',
            ])
            ->assertCreated();

        $this->assertDatabaseHas('users', [
            'email' => 'tono.situmorang@del.ac.id',
            'sso_user_id' => '22222222-2222-2222-2222-222222222222',
            'username' => 'tono.situmorang',
        ]);
    }
}
