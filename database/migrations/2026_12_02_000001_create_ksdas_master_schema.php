<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel dasar KSDAS (Modul A, B, C) dari database/sql/ksdas_base.sql.
 *
 * Sejak penyelarasan skema 09/12/2026, migrasi ini TIDAK lagi membuat mitra, naskah,
 * dan naskah_tridharma: ketiganya milik Modul B (2026_12_02_000002_create_modul_b_core_tables).
 * Tabel yang bergantung pada naskah/mitra dibuat 2026_12_02_000005_create_ksdas_naskah_dependents.
 * File ERD lengkap tim (schema_all_modules.sql) disimpan sebagai arsip, tidak dijalankan.
 *
 * Ubah skema lewat migration BARU setelah file ini masuk hotfix/develop.
 */
return new class extends Migration
{
    private const TYPES = [
        'status_import_enum', 'aksi_import_enum', 'kondisi_import_enum', 'status_unggah_enum',
        'status_validasi_enum', 'tridharma_enum', 'status_publikasi_enum', 'tipe_kegiatan_enum',
    ];

    private const TABLES = [
        'accreditation_reports', 'export_logs', 'ami_results', 'ami_indicators', 'import_batch',
        'unggah_batch', 'signatories', 'org_structures', 'notifications', 'audit_logs',
        'refresh_tokens', 'users', 'academic_years', 'prodi', 'faculties', 'roles',
    ];

    public function up(): void
    {
        // Database yang skemanya sudah dibuat manual lewat psql/pgAdmin cukup dicatat.
        // ami_indicators hanya dibuat file ini (Modul A tidak membuatnya), jadi aman sebagai penanda.
        if (Schema::hasTable('ami_indicators')) {
            return;
        }

        // migrate:fresh menghapus tabel tetapi tidak menghapus TYPE, sedangkan
        // file SQL memakai CREATE TYPE tanpa IF NOT EXISTS.
        DB::unprepared('DROP TYPE IF EXISTS '.implode(', ', self::TYPES).' CASCADE;');
        DB::unprepared(file_get_contents(database_path('sql/ksdas_base.sql')));
    }

    public function down(): void
    {
        DB::unprepared('DROP VIEW IF EXISTS v_ami_status, v_ami_trend CASCADE;');
        DB::unprepared('DROP TABLE IF EXISTS '.implode(', ', self::TABLES).' CASCADE;');
        DB::unprepared('DROP TYPE IF EXISTS '.implode(', ', self::TYPES).' CASCADE;');
    }
};
