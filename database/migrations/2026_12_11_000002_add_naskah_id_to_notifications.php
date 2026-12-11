<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql' || ! Schema::hasTable('notifications') || ! Schema::hasTable('naskah')) {
            return;
        }

        DB::unprepared(<<<'SQL'
            ALTER TABLE notifications
                ADD COLUMN IF NOT EXISTS naskah_id BIGINT NULL REFERENCES naskah(id) ON DELETE CASCADE;

            CREATE INDEX IF NOT EXISTS idx_notifications_naskah_id
                ON notifications (naskah_id)
                WHERE naskah_id IS NOT NULL;
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql' || ! Schema::hasTable('notifications')) {
            return;
        }

        DB::unprepared(<<<'SQL'
            DROP INDEX IF EXISTS idx_notifications_naskah_id;
            ALTER TABLE notifications DROP COLUMN IF EXISTS naskah_id;
        SQL);
    }
};
