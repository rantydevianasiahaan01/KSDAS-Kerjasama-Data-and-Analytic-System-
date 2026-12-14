<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Komentar ketidaksesuaian: nilai yang seharusnya menurut pelapor (H9, US-5.4), mis. "CV Contoh" atau "1 Maret 2027".
 * Nullable karena komentar lama tidak memilikinya.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('comments') || Schema::hasColumn('comments', 'nilai_seharusnya')) {
            return;
        }

        Schema::table('comments', function (Blueprint $table) {
            $table->string('nilai_seharusnya', 500)->nullable();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('comments') || ! Schema::hasColumn('comments', 'nilai_seharusnya')) {
            return;
        }

        Schema::table('comments', function (Blueprint $table) {
            $table->dropColumn('nilai_seharusnya');
        });
    }
};
