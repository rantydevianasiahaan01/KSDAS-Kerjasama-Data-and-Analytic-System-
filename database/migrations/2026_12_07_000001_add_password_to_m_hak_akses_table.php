<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('m_hak_akses')) {
            return;
        }

        Schema::table('m_hak_akses', function (Blueprint $table) {
            if (! Schema::hasColumn('m_hak_akses', 'password')) {
                $table->string('password')->nullable()->after('email');
            }
        });
    }

    public function down(): void
    {
        // Keep existing passwords intact when rolling back.
    }
};
