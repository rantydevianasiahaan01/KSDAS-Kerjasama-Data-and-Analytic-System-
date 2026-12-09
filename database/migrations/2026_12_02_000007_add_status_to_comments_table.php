<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Komentar ketidaksesuaian di Detail Naskah (Fitur #7 Modul C, US-5.4, S4-03).
 *
 * Aturan:
 *   - Semua peran selain admin boleh berkomentar.
 *   - Pemilik boleh mengubah/menghapus komentarnya selama status masih BARU.
 *   - Admin tidak menghapus; admin hanya menandai DIBACA (= sudah ditindaklanjuti).
 *     Setelah DIBACA komentar terkunci.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE comments
                ADD COLUMN IF NOT EXISTS updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                ADD COLUMN IF NOT EXISTS status      VARCHAR(20) NOT NULL DEFAULT 'BARU'
                    CONSTRAINT chk_comments_status CHECK (status IN ('BARU', 'DIBACA')),
                ADD COLUMN IF NOT EXISTS dibaca_oleh UUID REFERENCES users (id) ON DELETE SET NULL,
                ADD COLUMN IF NOT EXISTS dibaca_pada TIMESTAMP;

            CREATE INDEX IF NOT EXISTS idx_comments_naskah ON comments (naskah_id, created_at);
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP INDEX IF EXISTS idx_comments_naskah;
            ALTER TABLE comments
                DROP COLUMN IF EXISTS dibaca_pada,
                DROP COLUMN IF EXISTS dibaca_oleh,
                DROP COLUMN IF EXISTS status,
                DROP COLUMN IF EXISTS updated_at;
            SQL);
    }
};
