<?php

namespace Tests\Feature;

use App\Services\ModuleADashboardService;
use App\Services\ModuleADirectorySyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class ModuleABackendIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private const ADMIN_ID = '00000000-0000-0000-0000-000000000001';
    private const FACULTY_ID = 'f2b7bfd7-ca99-4fa4-aa65-15413c9fb407';
    private const PRODI_ID = '2aafe6c7-8885-418f-a663-af74e999e398';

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

        config([
            'sdi.api_users_url' => 'https://users.test/api/v1',
            'sdi.api_kurikulum_url' => 'https://kurikulum.test/api',
        ]);
    }

    public function test_admin_can_sync_faculties_and_programs_from_kurikulum_api(): void
    {
        $this->fakeCurrentUser(['Admin']);
        Http::fake([
            'kurikulum.test/api/informasi-umum/fakultas*' => Http::response([
                'status' => 'success',
                'data' => [
                    'daftar_fakultas' => [
                        ['id' => self::FACULTY_ID, 'nama' => 'Fakultas Informatika'],
                    ],
                ],
            ]),
            'kurikulum.test/api/informasi-umum/prodi*' => Http::response([
                'status' => 'success',
                'data' => [
                    'daftar_prodi' => [
                        [
                            'id' => self::PRODI_ID,
                            'fakultas_id' => self::FACULTY_ID,
                            'nama' => 'Informatika',
                        ],
                    ],
                ],
            ]),
        ]);

        $this->withToken('test-token')
            ->postJson('/api/module-a/directory/sync')
            ->assertOk()
            ->assertJsonPath('data.faculties', 1)
            ->assertJsonPath('data.prodi', 1);

        $this->assertDatabaseHas('faculties', [
            'id' => self::FACULTY_ID,
            'name' => 'Fakultas Informatika',
        ]);
        $this->assertDatabaseHas('prodi', [
            'id' => self::PRODI_ID,
            'faculty_id' => self::FACULTY_ID,
            'name' => 'Informatika',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'directory.synced',
            'entity_name' => 'faculties,prodi',
        ]);
    }

    public function test_directory_sync_maps_api_ids_to_existing_legacy_directory_tables(): void
    {
        $originalConnection = config('database.default');
        $legacyConnection = config('database.connections.sqlite');
        $legacyConnection['database'] = ':memory:';
        config(['database.connections.legacy_directory_test' => $legacyConnection]);
        DB::purge('legacy_directory_test');
        DB::setDefaultConnection('legacy_directory_test');

        try {
            Schema::create('faculties', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('sdi_faculty_id')->unique();
                $table->string('name');
            });
            Schema::create('study_programs', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('sdi_prodi_id')->unique();
                $table->unsignedBigInteger('faculty_id');
                $table->string('name');
            });

            Http::fake([
                'kurikulum.test/api/informasi-umum/fakultas*' => Http::response([
                    'status' => 'success',
                    'data' => [
                        'daftar_fakultas' => [
                            ['id' => self::FACULTY_ID, 'nama' => 'Fakultas Informatika'],
                        ],
                    ],
                ]),
                'kurikulum.test/api/informasi-umum/prodi*' => Http::response([
                    'status' => 'success',
                    'data' => [
                        'daftar_prodi' => [
                            [
                                'id' => self::PRODI_ID,
                                'fakultas' => ['id' => self::FACULTY_ID],
                                'nama' => 'Informatika',
                            ],
                        ],
                    ],
                ]),
            ]);

            $counts = app(ModuleADirectorySyncService::class)->sync('test-token');

            $this->assertSame(['faculties' => 1, 'prodi' => 1], $counts);
            $this->assertDatabaseHas('faculties', [
                'sdi_faculty_id' => self::FACULTY_ID,
                'name' => 'Fakultas Informatika',
            ], 'legacy_directory_test');
            $this->assertDatabaseHas('study_programs', [
                'sdi_prodi_id' => self::PRODI_ID,
                'name' => 'Informatika',
            ], 'legacy_directory_test');
            $this->assertDatabaseHas('study_programs', [
                'faculty_id' => DB::table('faculties')->where('sdi_faculty_id', self::FACULTY_ID)->value('id'),
            ], 'legacy_directory_test');
        } finally {
            DB::setDefaultConnection($originalConnection);
            DB::purge('legacy_directory_test');
        }
    }

    public function test_module_a_migrations_preserve_preexisting_legacy_tables(): void
    {
        $originalConnection = config('database.default');
        $legacyConnection = config('database.connections.sqlite');
        $legacyConnection['database'] = ':memory:';
        config(['database.connections.legacy_migration_test' => $legacyConnection]);
        DB::purge('legacy_migration_test');
        DB::setDefaultConnection('legacy_migration_test');

        try {
            Schema::create('roles', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('name');
                $table->timestamp('created_at')->nullable();
            });
            DB::table('roles')->insert(['name' => 'legacy-role']);

            Schema::create('faculties', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('sdi_faculty_id')->nullable();
                $table->string('name');
            });
            Schema::create('study_programs', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('sdi_prodi_id')->nullable();
                $table->unsignedBigInteger('faculty_id')->nullable();
                $table->string('name');
            });
            Schema::create('users', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('email');
            });
            Schema::create('audit_logs', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->uuid('user_id')->nullable();
                $table->string('action');
                $table->string('entity_affected')->nullable();
                $table->text('old_value')->nullable();
                $table->text('new_value')->nullable();
                $table->string('ip_address')->nullable();
                $table->timestamp('created_at')->nullable();
            });
            Schema::create('notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('user_id')->nullable();
                $table->string('title');
                $table->text('message');
                $table->string('type');
                $table->boolean('is_read')->default(false);
                $table->timestamp('created_at')->nullable();
            });

            $moduleATables = require database_path('migrations/2026_12_04_000001_create_module_a_tables.php');
            $partnerTables = require database_path('migrations/2026_12_04_000002_create_partner_map_tables.php');
            $moduleATables->up();
            $partnerTables->up();

            $this->assertSame(1, DB::table('roles')->where('name', 'legacy-role')->count());
            $this->assertFalse(Schema::hasTable('prodi'));
            $this->assertTrue(Schema::hasTable('academic_years'));
            $this->assertTrue(Schema::hasTable('mitra'));
            $this->assertTrue(Schema::hasTable('naskah'));
        } finally {
            DB::setDefaultConnection($originalConnection);
            DB::purge('legacy_migration_test');
        }
    }

    public function test_non_admin_cannot_sync_the_academic_directory(): void
    {
        $this->fakeCurrentUser(['Dosen']);

        $this->withToken('test-token')
            ->postJson('/api/module-a/directory/sync')
            ->assertForbidden()
            ->assertJsonPath('status', 'error');
    }

    public function test_directory_sync_returns_an_error_when_kurikulum_is_unavailable(): void
    {
        $this->fakeCurrentUser(['Admin']);
        Http::fake([
            'kurikulum.test/api/informasi-umum/fakultas*' => Http::response([
                'status' => 'error',
                'message' => 'Service unavailable',
            ], 503),
            'kurikulum.test/api/informasi-umum/prodi*' => Http::response([
                'status' => 'success',
                'data' => ['daftar_prodi' => []],
            ]),
        ]);

        $this->withToken('test-token')
            ->postJson('/api/module-a/directory/sync')
            ->assertStatus(502)
            ->assertJsonPath('status', 'error');

        $this->assertDatabaseCount('faculties', 0);
    }

    public function test_partner_map_returns_only_database_locations_with_openstreetmap_config(): void
    {
        $this->fakeCurrentUser(['Dosen']);

        DB::table('mitra')->insert([
            'nama' => 'Mitra Del',
            'alamat' => 'Laguboti',
            'negara' => 'Indonesia',
            'aktif' => true,
            'latitude' => 2.385,
            'longitude' => 99.148,
        ]);
        DB::table('mitra')->insert([
            'nama' => 'Tanpa Lokasi',
            'aktif' => true,
        ]);

        $this->withToken('test-token')
            ->getJson('/api/module-a/map/partners')
            ->assertOk()
            ->assertJsonPath('data.tileUrl', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png')
            ->assertJsonPath('data.attribution', '&copy; OpenStreetMap contributors')
            ->assertJsonCount(1, 'data.markers')
            ->assertJsonPath('data.markers.0.name', 'Mitra Del')
            ->assertJsonPath('data.markers.0.latitude', 2.385)
            ->assertJsonPath('data.markers.0.longitude', 99.148);
    }

    public function test_dashboard_uses_database_agreements_and_partner_coordinates(): void
    {
        $userId = (string) Str::uuid();
        $soon = now()->addDays(10)->toDateString();
        $past = now()->subDay()->toDateString();

        DB::table('users')->insert([
            'id' => $userId,
            'email' => 'admin@example.test',
            'password_hash' => 'not-used-by-external-auth',
            'is_active' => true,
        ]);

        $mitraId = DB::table('mitra')->insertGetId([
            'nama' => 'Mitra Del',
            'aktif' => true,
            'latitude' => 2.385,
            'longitude' => 99.148,
        ], 'mitra_id');

        foreach ([
            ['judul' => 'Aktif', 'tgl_berakhir' => $soon],
            ['judul' => 'Kedaluwarsa', 'tgl_berakhir' => $past],
        ] as $document) {
            DB::table('naskah')->insert([
                'jenis' => 'MoU',
                'judul' => $document['judul'],
                'mitra_id' => $mitraId,
                'tgl_mulai' => now()->subYear()->toDateString(),
                'tgl_berakhir' => $document['tgl_berakhir'],
                'status_validasi' => 'valid',
                'dibuat_oleh' => $userId,
            ]);
        }

        $props = app(ModuleADashboardService::class)->props($userId, 'Admin', 'admin', true);

        $this->assertSame(1, $props['stats']['activeAgreements']);
        $this->assertSame(1, $props['stats']['expiredAgreements']);
        $this->assertSame(1, $props['stats']['expiringAgreements']);
        $this->assertSame(1, count($props['partnerMap']['markers']));
        $this->assertSame([], $props['partnerRegions']);
    }

    private function fakeCurrentUser(array $roles): void
    {
        Http::fake([
            'users.test/api/v1/users/me' => Http::response([
                'status' => 'success',
                'data' => [
                    'user' => [
                        'id' => self::ADMIN_ID,
                        'name' => 'Test User',
                        'roles' => $roles,
                    ],
                ],
            ]),
        ]);
    }
}
