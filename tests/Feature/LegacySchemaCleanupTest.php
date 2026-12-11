<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LegacySchemaCleanupTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_tables_are_removed_by_fresh_migrations(): void
    {
        $legacyTables = [
            'import_batch',
            'import_baris',
            'masalah_import',
            'berkas',
            'pusat_ekstraksi',
            'riwayat_validasi',
            'unggah_batch',
            'kegiatan',
            'bukti',
            'publikasi',
            'naskah_fakultas',
            'refresh_tokens',
            'personal_access_tokens',
            'study_programs',
            'documents',
            'document_comments',
            'comment_replies',
            'reminder_logs',
            'provinces',
            'partnerships',
            'm_hak_akses',
            'org_structures',
            'signatories',
        ];

        foreach ($legacyTables as $table) {
            $this->assertFalse(Schema::hasTable($table), "Legacy table {$table} must be removed.");
        }
    }

    public function test_active_tables_remain_available_after_cleanup(): void
    {
        foreach ([
            'users',
            'naskah',
            'impor_batch',
            'impor_baris',
            'benefits',
            'evidence_files',
            'comments',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Active table {$table} must remain.");
        }
    }

    public function test_cleanup_migration_can_be_reversed(): void
    {
        $migration = require database_path('migrations/2026_12_11_000003_drop_legacy_tables.php');

        $migration->down();

        $this->assertTrue(Schema::hasTable('import_batch'));
        $this->assertTrue(Schema::hasTable('kegiatan'));
        $this->assertTrue(Schema::hasTable('personal_access_tokens'));

        $migration->up();

        $this->assertFalse(Schema::hasTable('import_batch'));
        $this->assertFalse(Schema::hasTable('kegiatan'));
        $this->assertFalse(Schema::hasTable('personal_access_tokens'));
    }

    public function test_duplicate_cleanup_migration_can_be_reversed(): void
    {
        $migration = require database_path('migrations/2026_12_11_000006_drop_unused_duplicate_tables.php');

        $migration->down();

        foreach ([
            'study_programs',
            'documents',
            'document_comments',
            'comment_replies',
            'reminder_logs',
            'provinces',
            'partnerships',
            'm_hak_akses',
            'org_structures',
            'signatories',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Rollback table {$table} must be restored.");
        }

        $migration->up();

        foreach ([
            'study_programs',
            'documents',
            'document_comments',
            'comment_replies',
            'reminder_logs',
            'provinces',
            'partnerships',
            'm_hak_akses',
            'org_structures',
            'signatories',
        ] as $table) {
            $this->assertFalse(Schema::hasTable($table), "Cleanup table {$table} must be removed.");
        }
    }
}
