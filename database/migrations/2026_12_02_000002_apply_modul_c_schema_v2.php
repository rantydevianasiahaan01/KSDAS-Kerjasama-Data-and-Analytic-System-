<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Penyesuaian Modul C di atas skema master, dari database/sql/schema_modul_c_v2.sql.
 * File SQL-nya idempoten, jadi aman di database yang sudah menjalankannya manual.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(file_get_contents(database_path('sql/schema_modul_c_v2.sql')));
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP VIEW IF EXISTS v_ami_status;
            DROP VIEW IF EXISTS v_ami_trend;
            CREATE VIEW v_ami_trend AS
            SELECT r.prodi_id, p.name AS prodi_name, i.code AS indicator_code, i.name AS indicator_name,
                   ay.name AS academic_year, r.value
            FROM ami_results r
            JOIN prodi p ON p.id = r.prodi_id
            JOIN ami_indicators i ON i.id = r.indicator_id
            JOIN academic_years ay ON ay.id = r.academic_year_id
            ORDER BY r.prodi_id, i.sort_order, ay.start_date;

            ALTER TABLE export_logs DROP CONSTRAINT IF EXISTS chk_export_type;
            DROP INDEX IF EXISTS idx_export_logs_user;

            -- Baris tingkat INSTITUSI tidak punya tempat di skema master.
            DELETE FROM ami_results WHERE prodi_id IS NULL;
            ALTER TABLE ami_results DROP CONSTRAINT IF EXISTS uq_ami_results_lingkup;
            ALTER TABLE ami_results DROP CONSTRAINT IF EXISTS chk_ami_lingkup_prodi;
            ALTER TABLE ami_results DROP COLUMN IF EXISTS lingkup_data, DROP COLUMN IF EXISTS is_tercapai;
            ALTER TABLE ami_results ALTER COLUMN prodi_id SET NOT NULL;
            ALTER TABLE ami_results ADD CONSTRAINT ami_results_prodi_id_academic_year_id_indicator_id_key
                UNIQUE (prodi_id, academic_year_id, indicator_id);
            DROP INDEX IF EXISTS idx_ami_results_prodi_tahun;

            ALTER TABLE ami_indicators DROP COLUMN IF EXISTS target_value, DROP COLUMN IF EXISTS target_operator;

            ALTER TABLE evidence_files
                DROP COLUMN IF EXISTS jenis_bukti, DROP COLUMN IF EXISTS is_tautan, DROP COLUMN IF EXISTS ukuran;
            DROP INDEX IF EXISTS idx_evidence_benefit, idx_evidence_kegiatan;

            ALTER TABLE benefits DROP CONSTRAINT IF EXISTS chk_benefits_type;
            ALTER TABLE benefits
                DROP COLUMN IF EXISTS tanggal_manfaat, DROP COLUMN IF EXISTS updated_by, DROP COLUMN IF EXISTS updated_at;
            DROP INDEX IF EXISTS idx_benefits_naskah, idx_benefits_kegiatan;

            ALTER TABLE naskah_prodi DROP COLUMN IF EXISTS peran_prodi, DROP COLUMN IF EXISTS jumlah_partisipan;
            DROP INDEX IF EXISTS idx_naskah_prodi_prodi;

            -- Gagal bila satu naskah sudah punya lebih dari satu tridharma (memang tidak muat di master).
            ALTER TABLE naskah_tridharma DROP CONSTRAINT IF EXISTS naskah_tridharma_pkey;
            ALTER TABLE naskah_tridharma ADD PRIMARY KEY (naskah_id);

            ALTER TABLE naskah DROP CONSTRAINT IF EXISTS chk_naskah_parent;
            ALTER TABLE naskah DROP CONSTRAINT IF EXISTS chk_naskah_jenis;
            ALTER TABLE naskah
                DROP COLUMN IF EXISTS parent_id, DROP COLUMN IF EXISTS is_pembelajaran_luar_kampus,
                DROP COLUMN IF EXISTS is_tanpa_batas_waktu;
            DROP INDEX IF EXISTS idx_naskah_mitra_id, idx_naskah_tgl_mulai, idx_naskah_tgl_berakhir;

            ALTER TABLE mitra
                DROP COLUMN IF EXISTS skala_wilayah, DROP COLUMN IF EXISTS kategori_mitra,
                DROP COLUMN IF EXISTS nama_normalisasi;

            ALTER TABLE prodi DROP COLUMN IF EXISTS kode, DROP COLUMN IF EXISTS jenjang, DROP COLUMN IF EXISTS is_active;
            SQL);
    }
};
