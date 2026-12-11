<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Tindak lanjut komentar ketidaksesuaian (lanjutan S4-03, Modul C #7, arahan PM 08/12/2026).
 *
 *   - Status: MENUNGGU (Menunggu Konfirmasi) -> DIBACA -> DITINDAKLANJUTI (Sudah Ditindaklanjuti).
 *     Admin hanya punya dua tombol: "Tandai dibaca" dan "Ditindaklanjuti".
 *     Pemilik boleh ubah/hapus selama belum DITINDAKLANJUTI.
 *   - Data lama: BARU -> MENUNGGU; DIBACA lama (artinya sudah ditindaklanjuti) -> DITINDAKLANJUTI.
 *   - jenis_ketidaksesuaian & bagian_naskah: opsional, diisi pengguna (desain Figma).
 *   - ditindaklanjuti_oleh/_pada: siapa & kapan menindaklanjuti (dibaca_oleh/_pada tetap).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE comments
                ADD COLUMN IF NOT EXISTS jenis_ketidaksesuaian VARCHAR(60),
                ADD COLUMN IF NOT EXISTS bagian_naskah         VARCHAR(60),
                ADD COLUMN IF NOT EXISTS ditindaklanjuti_oleh  UUID REFERENCES users (id) ON DELETE SET NULL,
                ADD COLUMN IF NOT EXISTS ditindaklanjuti_pada  TIMESTAMP;

            ALTER TABLE comments DROP CONSTRAINT IF EXISTS chk_comments_status;

            UPDATE comments
               SET status = 'DITINDAKLANJUTI',
                   ditindaklanjuti_oleh = dibaca_oleh,
                   ditindaklanjuti_pada = dibaca_pada
             WHERE status = 'DIBACA';
            UPDATE comments SET status = 'MENUNGGU' WHERE status = 'BARU';

            ALTER TABLE comments
                ALTER COLUMN status SET DEFAULT 'MENUNGGU',
                ADD CONSTRAINT chk_comments_status
                    CHECK (status IN ('MENUNGGU', 'DIBACA', 'DITINDAKLANJUTI'));
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE comments DROP CONSTRAINT IF EXISTS chk_comments_status;

            UPDATE comments
               SET dibaca_oleh = COALESCE(ditindaklanjuti_oleh, dibaca_oleh),
                   dibaca_pada = COALESCE(ditindaklanjuti_pada, dibaca_pada)
             WHERE status = 'DITINDAKLANJUTI';
            -- Skema lama tidak punya "dibaca tapi belum ditindaklanjuti"; anggap masih BARU.
            UPDATE comments SET status = 'BARU', dibaca_oleh = NULL, dibaca_pada = NULL WHERE status = 'DIBACA';
            UPDATE comments SET status = 'BARU'   WHERE status = 'MENUNGGU';
            UPDATE comments SET status = 'DIBACA' WHERE status = 'DITINDAKLANJUTI';

            ALTER TABLE comments
                ALTER COLUMN status SET DEFAULT 'BARU',
                ADD CONSTRAINT chk_comments_status CHECK (status IN ('BARU', 'DIBACA')),
                DROP COLUMN IF EXISTS ditindaklanjuti_pada,
                DROP COLUMN IF EXISTS ditindaklanjuti_oleh,
                DROP COLUMN IF EXISTS bagian_naskah,
                DROP COLUMN IF EXISTS jenis_ketidaksesuaian;
            SQL);
    }
};
