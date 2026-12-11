<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Riwayat Edit (koreksi data) naskah Aktif / Akan berakhir (Figma 594:46734 "Data diedit: …").
     * Satu baris per penyimpanan Edit; `perubahan` berisi daftar kolom yang diubah (label, lama, baru).
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            CREATE TABLE IF NOT EXISTS naskah_riwayat (
                id BIGSERIAL PRIMARY KEY,
                naskah_id BIGINT NOT NULL REFERENCES naskah(id) ON DELETE CASCADE,
                aksi VARCHAR(20) NOT NULL DEFAULT 'Edit',
                ringkasan TEXT NOT NULL,
                perubahan JSONB NOT NULL DEFAULT '[]'::jsonb,
                dibuat_oleh BIGINT NULL REFERENCES pengguna(id) ON DELETE SET NULL,
                dibuat_pada TIMESTAMP(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT chk_naskah_riwayat_aksi CHECK (aksi IN ('Edit'))
            );

            CREATE INDEX IF NOT EXISTS idx_naskah_riwayat_naskah_id ON naskah_riwayat (naskah_id, dibuat_pada DESC);
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared('DROP TABLE IF EXISTS naskah_riwayat');
    }
};
