<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Asal angka capaian AMI (S5-02): dihitung otomatis dari data naskah (KALKULASI)
 * atau diunggah lewat Excel (IMPOR, S4-04). Yang dijalankan terakhir menimpa;
 * kolom ini memperlihatkan asal angkanya. Data lama dianggap IMPOR.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE ami_results
                ADD COLUMN IF NOT EXISTS sumber VARCHAR(20) NOT NULL DEFAULT 'IMPOR'
                    CONSTRAINT chk_ami_sumber CHECK (sumber IN ('IMPOR', 'KALKULASI'));
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('ALTER TABLE ami_results DROP COLUMN IF EXISTS sumber;');
    }
};
