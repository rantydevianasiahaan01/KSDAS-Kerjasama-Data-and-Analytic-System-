<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('notifications', 'notification_key')) {
            Schema::table('notifications', function (Blueprint $table) {
                $table->string('notification_key', 191)->nullable()->unique();
            });
        }
    }

    public function down(): void
    {
        // Keep notification history intact when rolling back on a pre-existing schema.
    }
};
