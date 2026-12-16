<?php

namespace Tests\Feature;

use App\Services\AuditLogService;
use App\Services\ExpiringAgreementNotificationService;
use App\Services\OrgStructureService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ModuleAPdmFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private string $adminId;
    private string $kaprodiId;
    private string|int $facultyId;
    private string|int $otherFacultyId;
    private int $prodiId = 1;
    private int $otherProdiId = 2;
    private string $prodiUuid;
    private string $otherProdiUuid;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRoleId = DB::table('roles')->insertGetId(['name' => 'Admin']);
        $viewRoleId = DB::table('roles')->insertGetId(['name' => 'View Only']);

        $isUuidFaculty = DB::getDriverName() === 'sqlite';
        if ($isUuidFaculty) {
            $this->facultyId = (string) Str::uuid();
            $this->otherFacultyId = (string) Str::uuid();
            DB::table('faculties')->insert([
                [
                    'id' => $this->facultyId,
                    'sdi_faculty_id' => 'fite-1',
                    'name' => 'Fakultas Informatika dan Teknik Elektro',
                    'abbreviation' => 'FITE',
                ],
                [
                    'id' => $this->otherFacultyId,
                    'sdi_faculty_id' => 'fti-2',
                    'name' => 'Fakultas Teknologi Industri',
                    'abbreviation' => 'FTI',
                ],
            ]);
        } else {
            $this->facultyId = DB::table('faculties')->insertGetId([
                'sdi_faculty_id' => 'fite-1',
                'name' => 'Fakultas Informatika dan Teknik Elektro',
                'abbreviation' => 'FITE',
            ]);
            $this->otherFacultyId = DB::table('faculties')->insertGetId([
                'sdi_faculty_id' => 'fti-2',
                'name' => 'Fakultas Teknologi Industri',
                'abbreviation' => 'FTI',
            ]);
        }

        $this->prodiUuid = (string) Str::uuid();
        $this->otherProdiUuid = (string) Str::uuid();
        DB::table('prodi')->insert([
            [
                'id' => $this->prodiUuid,
                'faculty_id' => $this->facultyId,
                'name' => 'S1 Informatika',
            ],
            [
                'id' => $this->otherProdiUuid,
                'faculty_id' => $this->otherFacultyId,
                'name' => 'S1 Manajemen Rekayasa',
            ],
        ]);

        $this->adminId = (string) Str::uuid();
        DB::table('users')->insert([
            'id' => $this->adminId,
            'sso_user_id' => 'sso-admin',
            'name' => 'Admin Kerja Sama',
            'email' => 'admin@del.ac.id',
            'position' => 'Kabiro Kerja Sama',
            'role_id' => $adminRoleId,
            'term_start' => now()->toDateString(),
            'status' => 'Enrolled',
            'cis_active' => true,
            'theme_pref' => 'light',
            'created_at' => now(),
            'password_hash' => '',
        ]);

        $this->kaprodiId = (string) Str::uuid();
        DB::table('users')->insert([
            'id' => $this->kaprodiId,
            'sso_user_id' => 'sso-kaprodi',
            'name' => 'Kaprodi IF',
            'is_active' => true,
            'email' => 'kaprodi.if@del.ac.id',
            'position' => 'Kaprodi',
            'role_id' => $viewRoleId,
            'faculty_id' => $this->facultyId,
            'prodi_id' => $this->prodiUuid,
            'study_program_id' => $this->prodiId,
            'term_start' => now()->toDateString(),
            'status' => 'Enrolled',
            'cis_active' => true,
            'theme_pref' => 'light',
            'created_at' => now(),
            'password_hash' => '',
        ]);
    }

    public function test_all_pdm_tables_and_columns_exist(): void
    {
        foreach ([
            'roles', 'faculties', 'prodi', 'users', 'naskah',
            'guides', 'guide_attachments', 'audit_logs', 'notifications',
            'org_units', 'org_positions', 'signatory_history',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing table {$table}");
        }

        $this->assertTrue(Schema::hasColumns('audit_logs', ['seq', 'integrity_hash', 'entity_affected', 'old_value', 'new_value']));
        $this->assertTrue(Schema::hasColumns('users', ['sso_user_id', 'term_start', 'term_end', 'status', 'cis_active', 'theme_pref']));
        $this->assertTrue(Schema::hasColumns('prodi', ['kode', 'source']));
    }

    public function test_audit_log_chain_verifies_and_detects_tampering(): void
    {
        $audit = app(AuditLogService::class);
        $id1 = $audit->record($this->adminId, 'LOGIN', 'users', $this->adminId, null, ['ok' => true], '127.0.0.1');
        $audit->record($this->adminId, 'ENROLL', 'users', $this->kaprodiId, null, ['role' => 'View Only'], '127.0.0.1');

        $entries = $audit->entries();
        $this->assertCount(2, $entries);
        $this->assertSame('valid', $entries[0]['integrityStatus']);
        $this->assertSame('valid', $entries[1]['integrityStatus']);

        // Tamper with first entry
        DB::table('audit_logs')->where('id', $id1)->update(['action' => 'TAMPERED']);
        $entriesAfter = $audit->entries();
        $this->assertSame('invalid', $entriesAfter[1]['integrityStatus']);
    }

    public function test_theme_preference_persists_to_users_table(): void
    {
        $this->actingAsAuth($this->kaprodiId, [], []);

        $this->patchJson('/module-a/theme', ['theme' => 'dark'])
            ->assertOk()
            ->assertJsonPath('theme', 'dark');

        $this->assertDatabaseHas('users', [
            'id' => $this->kaprodiId,
            'theme_pref' => 'dark',
        ]);
    }

    public function test_admin_can_create_manual_study_program(): void
    {
        $this->actingAsAuth($this->adminId, ['Admin'], ['Kerjasama.Admin']);

        $response = $this->postJson('/admin/study-programs', [
            'faculty_id' => $this->facultyId,
            'name' => 'S1 Sistem Informasi',
            'abbreviation' => 'SI',
        ])->assertCreated()
            ->assertJsonPath('data.source', 'MANUAL');

        $prodiId = $response->json('data.id');
        $this->assertDatabaseHas('prodi', [
            'id' => $prodiId,
            'name' => 'S1 Sistem Informasi',
        ]);
        $this->assertDatabaseHas('prodi', [
            'name' => 'S1 Sistem Informasi',
            'kode' => 'SI',
            'source' => 'MANUAL',
        ]);
    }

    public function test_admin_can_manage_org_structure_and_signatory_history(): void
    {
        $this->actingAsAuth($this->adminId, ['Admin'], ['Kerjasama.Admin']);

        $org = app(OrgStructureService::class)->getFrontendData();
        $unitId = $org['periods'][0]['levels']['rektor'][0]['dbId'];
        $posId = $org['positions'][0]['id'];

        $this->putJson("/admin/struktur-organisasi/units/{$unitId}", [
            'officer_name' => 'Prof. Baru',
            'subtitle' => 'Rektor IT Del',
        ])->assertOk();

        $this->postJson('/admin/struktur-organisasi/signatories', [
            'position_id' => $posId,
            'officer_name' => 'Dr. Pejabat Lama',
            'start_date' => '2019-01-01',
            'end_date' => '2022-12-31',
        ])->assertCreated();

        $this->assertDatabaseHas('signatory_history', [
            'position_id' => $posId,
            'officer_name' => 'Dr. Pejabat Lama',
        ]);
    }

    public function test_admin_can_crud_guides_and_attachments(): void
    {
        Storage::fake('local');
        $this->actingAsAuth($this->adminId, ['Admin'], ['Kerjasama.Admin']);

        $res = $this->postJson('/admin/panduan-sop/guides', [
            'title' => 'Panduan Baru',
            'audience' => 'umum',
            'summary' => 'Alur pengajuan.',
            'file' => UploadedFile::fake()->create('sop.pdf', 10, 'application/pdf'),
            'content' => 'Langkah-langkah pengajuan kerja sama.',
        ])->assertCreated();

        $guideId = $res->json('guides.0.id');

        $this->putJson("/admin/panduan-sop/guides/{$guideId}", [
            'title' => 'Panduan Diperbarui',
            'audience' => 'kaprodi',
            'summary' => 'Alur pengajuan terbaru.',
            'content' => 'Konten diperbarui.',
        ])->assertOk();

        $this->patchJson("/admin/panduan-sop/guides/{$guideId}/status")
            ->assertOk();

        $this->assertDatabaseHas('guides', [
            'id' => $guideId,
            'title' => 'Panduan Diperbarui',
            'audience' => 'kaprodi',
            'status' => 'Archived',
        ]);

        $attId = $res->json('guides.0.attachments.0.id');
        $this->get("/panduan-sop/attachments/{$attId}/download")->assertOk();
    }

    public function test_protected_document_downloads_enforce_role_and_scope(): void
    {
        $penggunaId = DB::table('pengguna')->insertGetId([
            'nama' => 'Pengguna Uji',
            'peran' => 'Admin',
        ]);

        $mouId = DB::table('naskah')->insertGetId([
            'jenis' => 'MoU',
            'judul' => 'MoU Umum',
            'tgl_berakhir' => now()->addDays(60)->toDateString(),
            'status' => 'Draft',
            'dibuat_oleh' => $penggunaId,
        ]);
        $ownPksId = DB::table('naskah')->insertGetId([
            'jenis' => 'PKS',
            'judul' => 'PKS Prodi IF',
            'tgl_berakhir' => now()->addDays(60)->toDateString(),
            'status' => 'Draft',
            'dibuat_oleh' => $penggunaId,
        ]);
        $otherPksId = DB::table('naskah')->insertGetId([
            'jenis' => 'PKS',
            'judul' => 'PKS Prodi MR',
            'tgl_berakhir' => now()->addDays(60)->toDateString(),
            'status' => 'Draft',
            'dibuat_oleh' => $penggunaId,
        ]);

        DB::table('naskah_prodi')->insert([
            ['naskah_id' => $ownPksId, 'prodi_id' => $this->prodiUuid],
            ['naskah_id' => $otherPksId, 'prodi_id' => $this->otherProdiUuid],
        ]);

        // Draft hanya untuk admin.
        $this->actingAsAuth($this->kaprodiId, [], []);
        $this->get("/documents/{$ownPksId}/download/pdf")->assertForbidden();
        $this->get("/documents/{$ownPksId}/download/excel")->assertForbidden();

        $mitraId = DB::table('mitra')->insertGetId(['nama' => 'PT Mitra Unduh', 'asal_mitra' => 'Nasional']);
        foreach ([$mouId, $ownPksId, $otherPksId] as $id) {
            DB::table('naskah')->where('id', $id)->update([
                'status' => 'Aktif', 'mitra_id' => $mitraId, 'nomor_dokumen' => "UNDUH/{$id}", 'tingkat' => 'Unit',
                'tgl_mulai' => now()->subDay()->toDateString(), 'berkas_pdf_path' => "uji/unduh-{$id}.pdf",
            ]);
        }

        // Kaprodi IF: MoU bebas, PKS/IA hanya milik prodinya.
        $this->actingAsAuth($this->kaprodiId, [], []);
        $this->get("/documents/{$mouId}/download/pdf")->assertOk();
        // Data terbuka untuk semua pengguna login, termasuk naskah prodi lain.
        $this->get("/documents/{$otherPksId}/download/excel")->assertOk();
        $this->get("/documents/{$otherPksId}/download/pdf")->assertForbidden();
        $this->get("/documents/{$ownPksId}/download/pdf")->assertOk();

        $this->assertDatabaseHas('audit_logs', ['action' => 'DOWNLOAD_BLOCKED', 'entity_id' => $otherPksId]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'DOWNLOAD', 'entity_id' => $ownPksId]);

        // Admin
        $this->actingAsAuth($this->adminId, ['Admin'], ['Kerjasama.Admin']);
        $this->get("/documents/{$mouId}/download/excel")->assertOk();
        $this->get("/documents/{$otherPksId}/download/pdf")->assertOk();
    }

    public function test_comments_replies_and_h30_reminders_create_notifications(): void
    {
        $penggunaId = DB::table('pengguna')->insertGetId([
            'nama' => 'Admin PDM',
            'peran' => 'Admin',
            'user_id' => $this->adminId,
        ]);
        $docId = DB::table('naskah')->insertGetId([
            'jenis' => 'PKS',
            'judul' => 'PKS Riset H30',
            'tgl_mulai' => now()->subDay()->toDateString(),
            'tgl_berakhir' => now()->addDays(30)->toDateString(),
            'status' => 'Aktif',
            'dibuat_oleh' => $penggunaId,
            'mitra_id' => DB::table('mitra')->insertGetId([
                'nama' => 'PT Mitra H30',
                'asal_mitra' => 'Nasional',
            ]),
            'nomor_dokumen' => 'H30/PKS/2026',
            'tingkat' => 'Institusi',
            'berkas_pdf_path' => 'uji/pks-h30.pdf',
        ]);

        // Kaprodi posts comment
        $this->actingAsAuth($this->kaprodiId, [], []);
        $res = $this->postJson("/documents/{$docId}/comments", [
            'message' => 'Mohon perpanjangan PKS ini.',
        ])->assertCreated();

        $commentId = $res->json('data.id');
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->adminId,
            'type' => 'KOMENTAR_BARU',
            'comment_id' => $commentId,
        ]);

        // Admin follows up with ACCEPT + reply
        $this->actingAsAuth($this->adminId, ['Admin'], ['Kerjasama.Admin']);
        $this->patchJson("/admin/comments/{$commentId}/decision", [
            'status' => 'ACCEPT',
            'reply' => 'Disetujui, akan kami proses.',
        ])->assertOk();

        $this->assertDatabaseHas('comments', [
            'id' => $commentId,
            'status' => 'DITINDAKLANJUTI',
            'reply_message' => 'Disetujui, akan kami proses.',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->kaprodiId,
            'type' => 'KOMENTAR_DITINDAKLANJUTI',
            'comment_id' => $commentId,
        ]);

        // Audit M6: jalur ini memakai NaskahCommentService::followUp, jadi tindak lanjut kedua ditolak (409)
        // dan pelapor hanya menerima satu notifikasi. Keputusan dan balasan tercatat di audit log.
        $this->patchJson("/admin/comments/{$commentId}/decision", ['status' => 'REJECT', 'reply' => 'Ditolak.'])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Komentar ini sudah ditindaklanjuti.');
        $this->assertDatabaseHas('comments', ['id' => $commentId, 'reply_message' => 'Disetujui, akan kami proses.']);
        $this->assertSame(1, DB::table('notifications')->where('comment_id', $commentId)->where('type', 'KOMENTAR_DITINDAKLANJUTI')->count());
        $this->assertSame(0, DB::table('notifications')->where('comment_id', $commentId)->where('type', 'KOMENTAR_BARU')->where('is_read', false)->count());
        $audit = json_decode(DB::table('audit_logs')->where('entity_id', $commentId)->where('action', 'COMMENT_FOLLOW_UP')->value('new_value'), true);
        $this->assertSame(['ACCEPT', 'Disetujui, akan kami proses.'], [$audit['decision'], $audit['reply']]);
        $this->patchJson('/admin/comments/bukan-uuid/decision', ['status' => 'ACCEPT'])->assertNotFound();

        // H-30 reminder job runs twice -> only 1 notification per admin
        $reminderService = app(ExpiringAgreementNotificationService::class);
        $this->assertSame(1, $reminderService->createUpcomingAgreementNotifications());
        $this->assertSame(0, $reminderService->createUpcomingAgreementNotifications());

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->adminId,
            'naskah_id' => $docId,
            'type' => 'agreement_expiring',
        ]);
    }

    /**
     * @param  array<int, string>  $roles
     * @param  array<int, string>  $akses
     */
    private function actingAsAuth(string $userId, array $roles, array $akses): void
    {
        $this->withoutMiddleware([
            \App\Http\Middleware\CheckAuthMiddleware::class,
        ]);

        $this->app['router']->matched(function (\Illuminate\Routing\Events\RouteMatched $event) use ($userId, $roles, $akses) {
            $event->request->attributes->set('auth', (object) [
                'id' => $userId,
                'name' => 'Test User',
                'username' => 'testuser',
                'roles' => $roles,
                'akses' => $akses,
                'is_master_admin' => in_array('Admin', $roles, true),
            ]);
        });
    }
}
