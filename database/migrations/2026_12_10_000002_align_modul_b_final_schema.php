<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Penyelarasan lanjutan skema Modul B dengan ERD 10 Des 2026:
     * - Tambah kolom opsional jabatan, fakultas_id, prodi_id pada tabel pengguna (tanpa menghapus user_id UUID).
     * - Izinkan nilai 'Lokal' selain 'Lokal/Wilayah' pada mitra.asal_mitra.
     * - Tidak menambahkan naskah.keterangan maupun v_mitra_untuk_modul_c (sudah dihilangkan).
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        if (Schema::hasTable('pengguna')) {
            DB::unprepared(<<<'SQL'
                ALTER TABLE pengguna
                    ADD COLUMN IF NOT EXISTS jabatan VARCHAR(100) NULL,
                    ADD COLUMN IF NOT EXISTS fakultas_id INTEGER NULL REFERENCES fakultas(id) ON DELETE SET NULL,
                    ADD COLUMN IF NOT EXISTS prodi_id INTEGER NULL REFERENCES modul_b_prodi(id) ON DELETE SET NULL;
            SQL);
        }

        if (Schema::hasTable('mitra')) {
            DB::unprepared(<<<'SQL'
                ALTER TABLE mitra DROP CONSTRAINT IF EXISTS chk_mitra_asal;
                ALTER TABLE mitra ADD CONSTRAINT chk_mitra_asal CHECK (
                    asal_mitra IS NULL OR asal_mitra IN ('Internasional', 'Nasional', 'Lokal/Wilayah', 'Lokal')
                );
            SQL);
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        if (Schema::hasTable('mitra')) {
            DB::unprepared(<<<'SQL'
                UPDATE mitra SET asal_mitra = 'Lokal/Wilayah' WHERE asal_mitra = 'Lokal';
                ALTER TABLE mitra DROP CONSTRAINT IF EXISTS chk_mitra_asal;
                ALTER TABLE mitra ADD CONSTRAINT chk_mitra_asal CHECK (
                    asal_mitra IS NULL OR asal_mitra IN ('Internasional', 'Nasional', 'Lokal/Wilayah')
                );
            SQL);
        }

        if (Schema::hasTable('pengguna')) {
            DB::unprepared(<<<'SQL'
                ALTER TABLE pengguna
                    DROP COLUMN IF EXISTS prodi_id,
                    DROP COLUMN IF EXISTS fakultas_id,
                    DROP COLUMN IF EXISTS jabatan;
            SQL);
        }
    }
};
