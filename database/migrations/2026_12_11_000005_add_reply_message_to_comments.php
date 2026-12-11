<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('comments') || Schema::hasColumn('comments', 'reply_message')) {
            return;
        }

        Schema::table('comments', function (Blueprint $table) {
            $table->text('reply_message')->nullable();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('comments') || ! Schema::hasColumn('comments', 'reply_message')) {
            return;
        }

        Schema::table('comments', function (Blueprint $table) {
            $table->dropColumn('reply_message');
        });
    }
};
