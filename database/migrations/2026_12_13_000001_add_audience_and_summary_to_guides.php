<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guides', function (Blueprint $table) {
            // Nilai: lihat GuideService::AUDIENCES.
            $table->string('audience', 20)->default('umum')->index();
            $table->string('summary', 255)->default('');
        });

        Schema::table('guide_attachments', function (Blueprint $table) {
            $table->unsignedBigInteger('file_size')->nullable();
            $table->timestamp('uploaded_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('guides', function (Blueprint $table) {
            $table->dropIndex(['audience']);
            $table->dropColumn(['audience', 'summary']);
        });

        Schema::table('guide_attachments', function (Blueprint $table) {
            $table->dropColumn(['file_size', 'uploaded_at']);
        });
    }
};
