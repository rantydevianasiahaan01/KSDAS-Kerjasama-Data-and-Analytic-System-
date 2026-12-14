<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const NASIONAL_KODES = [
        '11', '12', '13', '14', '15', '16', '17', '18', '19', '21',
        '31', '32', '33', '34', '35', '36',
        '51', '52', '53',
        '61', '62', '63', '64', '65',
        '71', '72', '73', '74', '75', '76',
        '81', '82',
        '91', '92', '93', '94', '95', '96',
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql' || ! Schema::hasTable('provinsi')) {
            return;
        }

        DB::unprepared(<<<'SQL'
            ALTER TABLE provinsi
                ALTER COLUMN kode TYPE VARCHAR(10),
                ADD COLUMN IF NOT EXISTS lingkup VARCHAR(20) NOT NULL DEFAULT 'nasional';

            ALTER TABLE provinsi DROP CONSTRAINT IF EXISTS chk_provinsi_lingkup;
            ALTER TABLE provinsi ADD CONSTRAINT chk_provinsi_lingkup CHECK (
                lingkup IN ('nasional', 'internasional')
            );
        SQL);

        if (Schema::hasTable('mitra') && Schema::hasColumn('mitra', 'provinsi_kode')) {
            DB::unprepared('ALTER TABLE mitra ALTER COLUMN provinsi_kode TYPE VARCHAR(10);');
        }

        DB::table('provinsi')
            ->whereNotIn('kode', self::NASIONAL_KODES)
            ->update(['lingkup' => 'internasional']);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql' || ! Schema::hasTable('provinsi')) {
            return;
        }

        DB::unprepared(<<<'SQL'
            ALTER TABLE provinsi DROP CONSTRAINT IF EXISTS chk_provinsi_lingkup;
            ALTER TABLE provinsi DROP COLUMN IF EXISTS lingkup;
        SQL);
    }
};
