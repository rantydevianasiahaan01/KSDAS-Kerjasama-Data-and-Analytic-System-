<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * notifications.comment_id untuk lonceng notifikasi komentar ketidaksesuaian (US-5.4):
 * admin menekan centang pada notifikasi KOMENTAR_BARU -> komentar itu ditindaklanjuti.
 *
 * Kolom yang sama juga dibuat migrasi Modul A (2026_12_08_000001_align_module_a_with_pdm,
 * branch hotfix/develop) dengan bentuk identik: UUID nullable + index
 * notifications_comment_id_index. Keduanya idempoten, jadi aman dijalankan dalam
 * urutan apa pun setelah branch digabung.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE notifications ADD COLUMN IF NOT EXISTS comment_id UUID;
            CREATE INDEX IF NOT EXISTS notifications_comment_id_index ON notifications (comment_id);
            SQL);
    }

    /**
     * Sengaja tidak menghapus kolom: kolom ini juga milik Modul A, dan menghapusnya
     * akan merusak notifikasi komentar Modul A setelah branch digabung.
     */
    public function down(): void {}
};
