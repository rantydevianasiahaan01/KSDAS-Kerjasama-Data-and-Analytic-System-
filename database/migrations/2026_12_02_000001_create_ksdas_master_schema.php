<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Skema master KSDAS (Modul A, B, C) dari database/sql/schema_all_modules.sql.
 *
 * File SQL tetap menjadi sumber kebenaran supaya mudah dibandingkan dengan
 * dokumen tim. Ubah skema lewat migration BARU, jangan mengedit file ini
 * atau file SQL-nya setelah di-merge.
 */
return new class extends Migration
{
    private const TYPES = [
        'status_import_enum', 'aksi_import_enum', 'kondisi_import_enum', 'status_unggah_enum',
        'status_validasi_enum', 'tridharma_enum', 'status_publikasi_enum', 'tipe_kegiatan_enum',
    ];

    private const TABLES = [
        'accreditation_reports', 'export_logs', 'document_year_carryovers', 'ami_result_documents',
        'ami_results', 'ami_indicators', 'publikasi', 'evidence_files', 'benefits', 'bukti', 'kegiatan',
        'pusat_ekstraksi', 'riwayat_validasi', 'masalah_import', 'import_baris', 'import_batch', 'berkas',
        'unggah_batch', 'signatories', 'org_structures', 'comments', 'notifications', 'audit_logs',
        'naskah_prodi', 'naskah_fakultas', 'naskah_tridharma', 'naskah', 'mitra', 'refresh_tokens',
        'users', 'academic_years', 'prodi', 'faculties', 'roles',
    ];

    public function up(): void
    {
        // Database yang skemanya sudah dibuat manual lewat psql/pgAdmin cukup dicatat.
        if (Schema::hasTable('naskah')) {
            return;
        }

        // migrate:fresh menghapus tabel tetapi tidak menghapus TYPE, sedangkan
        // file master memakai CREATE TYPE tanpa IF NOT EXISTS.
        DB::unprepared('DROP TYPE IF EXISTS '.implode(', ', self::TYPES).' CASCADE;');
        DB::unprepared(file_get_contents(database_path('sql/schema_all_modules.sql')));
    }

    public function down(): void
    {
        DB::unprepared('DROP VIEW IF EXISTS v_ami_status, v_ami_trend, v_prodi_document_summary CASCADE;');
        DB::unprepared('DROP TABLE IF EXISTS '.implode(', ', self::TABLES).' CASCADE;');
        DB::unprepared('DROP TYPE IF EXISTS '.implode(', ', self::TYPES).' CASCADE;');
    }
};
