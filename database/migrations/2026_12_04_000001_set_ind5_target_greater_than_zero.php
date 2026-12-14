<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * SRS 3.2.16: target Indikator 5 (tren kerja sama aktif) adalah "> 0%", bukan "≥ 0%".
 * Tren 0% (tidak tumbuh) berarti BELUM tercapai. Ditemukan SQA (bug04).
 *
 * Operator > dan < diizinkan, IND-5 diubah, lalu status tercapai IND-5 yang
 * sudah tersimpan dihitung ulang dengan aturan baru.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE ami_indicators DROP CONSTRAINT IF EXISTS chk_ami_target_operator;
            ALTER TABLE ami_indicators ADD CONSTRAINT chk_ami_target_operator
                CHECK (target_operator IN ('>=', '<=', '>', '<'));

            UPDATE ami_indicators
               SET target_operator = '>', target_value = 0
             WHERE code = 'IND-5';

            UPDATE ami_results r
               SET is_tercapai = (r.value > 0)
              FROM ami_indicators i
             WHERE i.id = r.indicator_id AND i.code = 'IND-5';
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            UPDATE ami_indicators SET target_operator = '>=' WHERE code = 'IND-5';

            UPDATE ami_results r
               SET is_tercapai = (r.value >= 0)
              FROM ami_indicators i
             WHERE i.id = r.indicator_id AND i.code = 'IND-5';

            UPDATE ami_indicators SET target_operator = '>=' WHERE target_operator IN ('>', '<');
            ALTER TABLE ami_indicators DROP CONSTRAINT IF EXISTS chk_ami_target_operator;
            ALTER TABLE ami_indicators ADD CONSTRAINT chk_ami_target_operator
                CHECK (target_operator IN ('>=', '<='));
            SQL);
    }
};
