<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Tabel KSDAS yang bergantung pada naskah/mitra, dari database/sql/ksdas_naskah_dependents.sql.
 *
 * Harus berjalan SETELAH Modul B membuat naskah/mitra (2026_12_02_000002_create_modul_b_core_tables
 * dan 2026_12_02_000003_create_modul_b_triggers_functions_views). Kunci naskah & mitra Modul B
 * bernama id. File SQL idempoten (IF NOT EXISTS), jadi aman di database yang sudah menjalankannya.
 */
return new class extends Migration
{
    private const TABLES = [
        'document_year_carryovers', 'ami_result_documents', 'publikasi', 'evidence_files', 'benefits',
        'bukti', 'kegiatan', 'pusat_ekstraksi', 'riwayat_validasi', 'masalah_import', 'import_baris',
        'berkas', 'comments', 'naskah_prodi', 'naskah_fakultas',
    ];

    public function up(): void
    {
        DB::unprepared(file_get_contents(database_path('sql/ksdas_naskah_dependents.sql')));
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS '.implode(', ', self::TABLES).' CASCADE;');
        DB::unprepared('ALTER TABLE mitra DROP COLUMN IF EXISTS alamat, DROP COLUMN IF EXISTS negara, DROP COLUMN IF EXISTS aktif;');
    }
};
