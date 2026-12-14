<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Keputusan PM 13/12 (temuan N3): indikator persen tanpa pembanding tampil "–", bukan 0% atau 100%.
 * Berlaku untuk IND-4 (total mitra 0), IND-5 (TS-1 tanpa naskah), dan IND-6 (total MoU 0).
 *
 * ami_results.value boleh NULL (= tidak bisa dihitung), dan hasil lama yang penyebutnya 0 disesuaikan.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE ami_results ALTER COLUMN value DROP DEFAULT;
            ALTER TABLE ami_results ALTER COLUMN value DROP NOT NULL;

            UPDATE ami_results r
               SET value = NULL, is_tercapai = FALSE
              FROM ami_indicators i
             WHERE i.id = r.indicator_id AND i.code IN ('IND-4', 'IND-5', 'IND-6') AND r.denominator = 0;
            SQL);
    }

    /** Aturan lama: 0%, kecuali IND-5 yang tumbuh dari nol = 100% dan tercapai. */
    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            UPDATE ami_results r
               SET value = 100, is_tercapai = TRUE
              FROM ami_indicators i
             WHERE i.id = r.indicator_id AND i.code = 'IND-5' AND r.value IS NULL AND r.numerator > 0;
            UPDATE ami_results SET value = 0 WHERE value IS NULL;

            ALTER TABLE ami_results ALTER COLUMN value SET DEFAULT 0;
            ALTER TABLE ami_results ALTER COLUMN value SET NOT NULL;
            SQL);
    }
};
