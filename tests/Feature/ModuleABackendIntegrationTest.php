<?php

namespace Tests\Feature;

use App\Services\ModulC\AmiService;
use App\Services\ModuleADashboardService;
use App\Services\ModuleADirectorySyncService;
use App\Services\ExpiringAgreementNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\Feature\ModulC\Concerns\BuatDataNaskah;
use Tests\TestCase;

class ModuleABackendIntegrationTest extends TestCase
{
    use BuatDataNaskah;
    use RefreshDatabase;

    private const ADMIN_ID = '00000000-0000-0000-0000-000000000001';
    private const FACULTY_ID = 'f2b7bfd7-ca99-4fa4-aa65-15413c9fb407';
    private const PRODI_ID = '2aafe6c7-8885-418f-a663-af74e999e398';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'sdi.api_users_url' => 'https://users.test/api/v1',
            'sdi.api_kurikulum_url' => 'https://kurikulum.test/api',
        ]);
    }

    public function test_users_account_columns_are_available_after_fresh_migrations(): void
    {
        $this->assertTrue(Schema::hasTable('users'));
        $this->assertTrue(Schema::hasColumns('users', [
            'id',
            'sso_user_id',
            'akses',
            'is_active',
            'is_master_admin',
            'created_at',
            'updated_at',
        ]));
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

    public function test_directory_sync_maps_api_ids_to_canonical_directory_tables(): void
    {
        $originalConnection = config('database.default');
        $legacyConnection = config('database.connections.sqlite');
        $legacyConnection['database'] = ':memory:';
        config(['database.connections.legacy_directory_test' => $legacyConnection]);
        DB::purge('legacy_directory_test');
        DB::setDefaultConnection('legacy_directory_test');

        try {
            Schema::create('faculties', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('sdi_faculty_id')->nullable()->unique();
                $table->string('name');
            });
            Schema::create('prodi', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('faculty_id');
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
                'id' => self::FACULTY_ID,
                'name' => 'Fakultas Informatika',
            ], 'legacy_directory_test');
            $this->assertDatabaseHas('prodi', [
                'id' => self::PRODI_ID,
                'name' => 'Informatika',
            ], 'legacy_directory_test');
            $this->assertDatabaseHas('prodi', [
                'faculty_id' => self::FACULTY_ID,
            ], 'legacy_directory_test');
        } finally {
            DB::setDefaultConnection($originalConnection);
            DB::purge('legacy_directory_test');
        }
    }

    public function test_module_a_migrations_preserve_preexisting_canonical_tables(): void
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
            Schema::create('prodi', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('faculty_id')->nullable();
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
            $notificationTable = require database_path('migrations/2026_12_04_000003_add_notification_key_to_notifications.php');
            $moduleATables->up();
            $partnerTables->up();
            $notificationTable->up();

            $this->assertSame(1, DB::table('roles')->where('name', 'legacy-role')->count());
            $this->assertTrue(Schema::hasTable('prodi'));
            $this->assertTrue(Schema::hasTable('academic_years'));
            $this->assertTrue(Schema::hasTable('mitra'));
            $this->assertTrue(Schema::hasTable('naskah'));
            $this->assertTrue(Schema::hasColumn('notifications', 'notification_key'));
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

    public function test_partner_map_differentiates_national_and_international_from_provinsi_lingkup(): void
    {
        $this->fakeCurrentUser(['Dosen']);
        $this->seed(\Database\Seeders\ProvinceSeeder::class);

        DB::table('mitra')->insert([
            [
                'nama' => 'Mitra Jakarta',
                'provinsi_kode' => '31',
                'negara' => null,
                'aktif' => true,
            ],
            [
                'nama' => 'Mitra Tokyo',
                'provinsi_kode' => '99',
                'negara' => null,
                'aktif' => true,
            ],
        ]);

        $response = $this->withToken('test-token')
            ->getJson('/api/module-a/map/partners')
            ->assertOk()
            ->assertJsonCount(2, 'data.markers');

        $markers = collect($response->json('data.markers'))->keyBy('name');

        $this->assertSame('indonesia', $markers['Mitra Jakarta']['scope']);
        $this->assertSame('nasional', $markers['Mitra Jakarta']['lingkup']);
        $this->assertSame('Nasional', $markers['Mitra Jakarta']['lingkupLabel']);

        $this->assertSame('international', $markers['Mitra Tokyo']['scope']);
        $this->assertSame('internasional', $markers['Mitra Tokyo']['lingkup']);
        $this->assertSame('Internasional', $markers['Mitra Tokyo']['lingkupLabel']);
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
        ]);

        foreach ([
            ['judul' => 'Aktif', 'tgl_berakhir' => $soon],
            ['judul' => 'Kedaluwarsa', 'tgl_berakhir' => $past],
        ] as $document) {
            // Tabel naskah Modul B: "valid" = terbit (Aktif), pembuat dari tabel pengguna (ASUMSI A2/A3).
            $this->naskahUji([
                'jenis' => 'MoU',
                'judul' => $document['judul'],
                'mitra_id' => $mitraId,
                'tgl_mulai' => now()->subYear()->toDateString(),
                'tgl_berakhir' => $document['tgl_berakhir'],
                'status' => 'Aktif',
                'dibuat_pada' => now()->toDateTimeString(),
            ]);
        }

        $props = app(ModuleADashboardService::class)->props($userId, 'Admin', 'admin', true);

        $this->assertSame(1, $props['stats']['activeAgreements']);
        $this->assertSame(1, $props['stats']['expiredAgreements']);
        $this->assertSame(1, $props['stats']['expiringAgreements']);
        $this->assertSame(2, $props['stats']['totalDocuments']);
        $this->assertSame(2, $props['stats']['uploadedToday']);
        $this->assertSame(0, $props['stats']['pendingValidation']);
        $this->assertSame(2, $props['stats']['validDocuments']);
        $this->assertCount(14, $props['charts']['dailyUploads']);
        $this->assertSame(2, collect($props['charts']['dailyUploads'])->last()['total']);
        $this->assertSame(2, collect($props['charts']['documentsByType'])->firstWhere('code', 'MoU')['count']);
        $this->assertSame(0, collect($props['charts']['documentsByType'])->firstWhere('code', 'PKS')['count']);
        $this->assertCount(6, $props['charts']['monthlyDocuments']);
        $this->assertSame(0.0, $props['spmi']['amiAchievement']);
        $this->assertSame(1, count($props['partnerMap']['markers']));
        $this->assertSame([], $props['partnerRegions']);
    }

    /** Menyimpan hasil AMI: tanpa $override keenam indikator tercapai. */
    private function simpanAmi(?string $prodiId, int $yearId, array $override = []): void
    {
        $ami = app(AmiService::class);
        $raw = ['kerjasama_internasional' => 2, 'kerjasama_nasional' => 6, 'kerjasama_lokal' => 2, 'mitra_mbkm' => 5, 'total_mitra' => 10,
            'kerjasama_ts' => 12, 'kerjasama_ts_lalu' => 10, 'mou_ditindaklanjuti' => 5, 'total_mou' => 10, ...$override];
        $ami->store($prodiId, $yearId, $ami->calculate($raw), AmiService::SOURCE_IMPORT, null);
    }

    private function spmi(): array
    {
        return app(ModuleADashboardService::class)->props('non-uuid-master-admin', 'Master Admin', 'admin', true)['spmi'];
    }

    /** Temuan C2: kartu SPMI hanya menghitung indikator institusi yang memenuhi target pada TS berjalan. */
    public function test_spmi_card_counts_only_achieved_institution_indicators_of_current_year(): void
    {
        DB::table('faculties')->insert(['id' => self::FACULTY_ID, 'name' => 'FITE']);
        DB::table('prodi')->insert(['id' => self::PRODI_ID, 'faculty_id' => self::FACULTY_ID, 'name' => 'Informatika']);
        $this->kosongkanTahunAkademik();
        $start = now()->subMonths(3);
        $previous = DB::table('academic_years')->insertGetId(['name' => 'TS-1', 'start_date' => $start->copy()->subYear()->toDateString(), 'end_date' => $start->copy()->subDay()->toDateString()]);
        $current = DB::table('academic_years')->insertGetId(['name' => 'TS', 'start_date' => $start->toDateString(), 'end_date' => $start->copy()->addYear()->subDay()->toDateString()]);

        // Prodi dan tahun lalu 6/6 tercapai, tetapi bukan capaian institusi TS berjalan.
        $this->simpanAmi(self::PRODI_ID, $current);
        $this->simpanAmi(null, $previous);
        $spmi = $this->spmi();
        $this->assertSame([0.0, 0, 0, 'Belum ada data'], [$spmi['amiAchievement'], $spmi['standardsMet'], $spmi['openFindings'], $spmi['findingSeverity']]);

        // Institusi: semua nilai > 0, tetapi hanya IND-1 dan IND-5 yang memenuhi target.
        $this->simpanAmi(null, $current, ['kerjasama_nasional' => 5, 'kerjasama_lokal' => 1, 'mitra_mbkm' => 1, 'mou_ditindaklanjuti' => 1]);
        $expected = [33.3, 2, 6, 4, 'Perlu Tindak Lanjut'];
        $actual = function (): array {
            $spmi = $this->spmi();

            return [$spmi['amiAchievement'], $spmi['standardsMet'], $spmi['standardsTotal'], $spmi['openFindings'], $spmi['findingSeverity']];
        };
        $this->assertSame($expected, $actual());

        // Flag is_current yang lupa dipindah tidak berpengaruh: tahun berjalan ditentukan dari tanggal (N16).
        DB::table('academic_years')->where('id', $previous)->update(['is_current' => true]);
        $this->assertSame($expected, $actual());

        $this->simpanAmi(null, $current);
        $this->assertSame([100.0, 6, 6, 0, 'Terpenuhi'], $actual());
    }

    public function test_dashboard_returns_zero_metrics_when_database_is_empty(): void
    {
        $props = app(ModuleADashboardService::class)->props('non-uuid-master-admin', 'Master Admin', 'admin', true);

        $this->assertSame(0, $props['stats']['totalDocuments']);
        $this->assertSame(0, $props['stats']['uploadedToday']);
        $this->assertSame(0, $props['stats']['uploadedThisMonth']);
        $this->assertSame(0, $props['stats']['activeAgreements']);
        $this->assertSame(0, $props['stats']['pendingValidation']);
        $this->assertSame(0, $props['stats']['expiringAgreements']);
        $this->assertSame(0, $props['stats']['expiredAgreements']);
        $this->assertSame(0, $props['stats']['totalFiles']);
        $this->assertSame(0.0, $props['spmi']['amiAchievement']);
        $this->assertSame([], $props['reminders']);
        $this->assertCount(14, $props['charts']['dailyUploads']);
        $this->assertSame(0, collect($props['charts']['dailyUploads'])->sum('total'));
        $this->assertCount(3, $props['documentFlow']);
        $this->assertSame(0, $props['documentFlow'][0]['count']);
    }

    public function test_expiring_agreements_create_one_persistent_notification_per_owner_and_expiry(): void
    {
        $userId = self::ADMIN_ID;
        $this->createLocalUser($userId, 'owner@example.test');
        $ownerPenggunaId = DB::table('pengguna')->insertGetId([
            'nama' => 'Owner',
            'peran' => 'Pengguna',
            'user_id' => $userId,
        ]);
        $expiryDate = now()->addDays(10)->toDateString();

        $this->naskahUji([
            'jenis' => 'MoU',
            'judul' => 'Kerja Sama Contoh',
            'tgl_mulai' => now()->subDay()->toDateString(),
            'tgl_berakhir' => $expiryDate,
            'status' => 'Aktif',
            'dibuat_oleh' => $ownerPenggunaId,
        ]);
        $this->naskahUji([
            'jenis' => 'MoU',
            'judul' => 'Sudah Berakhir',
            'tgl_mulai' => now()->subYear()->toDateString(),
            'tgl_berakhir' => now()->subDay()->toDateString(),
            'status' => 'Aktif',
            'dibuat_oleh' => $ownerPenggunaId,
        ]);

        $service = app(ExpiringAgreementNotificationService::class);

        $this->assertSame(1, $service->createUpcomingAgreementNotifications());
        $this->assertSame(0, $service->createUpcomingAgreementNotifications());
        $this->assertDatabaseHas('notifications', [
            'user_id' => $userId,
            'type' => 'agreement_expiring',
            'title' => 'Perjanjian akan segera berakhir',
            'message' => 'MoU Kerja Sama Contoh berakhir pada '.$expiryDate.'.',
            'is_read' => false,
        ]);

        $props = app(ModuleADashboardService::class)->props($userId, 'Owner', 'user', false);
        $this->assertTrue($props['layout']['notifications'][0]['persisted']);
    }

    public function test_notification_read_status_is_persisted_and_scoped_to_the_owner(): void
    {
        $userId = self::ADMIN_ID;
        $otherUserId = (string) Str::uuid();
        $this->createLocalUser($userId, 'owner@example.test');
        $this->createLocalUser($otherUserId, 'other@example.test');
        $ownedNotificationId = (string) Str::uuid();
        $otherNotificationId = (string) Str::uuid();

        DB::table('notifications')->insert([
            [
                'id' => $ownedNotificationId,
                'user_id' => $userId,
                'type' => 'test',
                'title' => 'Notifikasi milik pengguna',
                'message' => 'Isi',
                'is_read' => false,
                'created_at' => now(),
            ],
            [
                'id' => $otherNotificationId,
                'user_id' => $otherUserId,
                'type' => 'test',
                'title' => 'Notifikasi pengguna lain',
                'message' => 'Isi',
                'is_read' => false,
                'created_at' => now(),
            ],
        ]);
        $this->fakeCurrentUser(['Admin']);

        $this->withSession(['auth_token' => 'test-token'])
            ->patchJson("/module-a/notifications/{$ownedNotificationId}/read")
            ->assertOk()
            ->assertJsonPath('data.is_read', true);

        $this->assertDatabaseHas('notifications', [
            'id' => $ownedNotificationId,
            'user_id' => $userId,
            'is_read' => true,
        ]);

        $this->withSession(['auth_token' => 'test-token'])
            ->patchJson("/module-a/notifications/{$otherNotificationId}/read")
            ->assertNotFound();

        $this->assertDatabaseHas('notifications', [
            'id' => $otherNotificationId,
            'user_id' => $otherUserId,
            'is_read' => false,
        ]);
    }

    private function createLocalUser(string $id, string $email): void
    {
        DB::table('users')->insert([
            'id' => $id,
            'email' => $email,
            'password_hash' => 'not-used-by-external-auth',
            'is_active' => true,
        ]);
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
