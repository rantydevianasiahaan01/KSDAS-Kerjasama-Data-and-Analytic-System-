<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Panduan & SOP (desain 12/2026): sasaran pengguna & ringkasan per panduan, ukuran & tanggal unggah lampiran.
 */
return new class extends Migration
{
    /** Judul dua panduan bawaan versi lama (GuideService::ensureSeeded sebelum migrasi ini). */
    private const OLD_DEFAULTS = [
        'Prosedur Pengajuan & Penandatanganan MoU',
        'Prosedur Perjanjian Kerja Sama (PKS) & Implementation Agreement (IA)',
    ];

    public function up(): void
    {
        if (Schema::hasTable('guides')) {
            Schema::table('guides', function (Blueprint $table) {
                if (! Schema::hasColumn('guides', 'audience')) {
                    $table->string('audience', 20)->default('umum')->index();
                }
                if (! Schema::hasColumn('guides', 'summary')) {
                    $table->string('summary', 255)->default('');
                }
            });
        }

        if (Schema::hasTable('guide_attachments')) {
            Schema::table('guide_attachments', function (Blueprint $table) {
                if (! Schema::hasColumn('guide_attachments', 'file_size')) {
                    $table->unsignedBigInteger('file_size')->nullable();
                }
                if (! Schema::hasColumn('guide_attachments', 'uploaded_at')) {
                    $table->timestamp('uploaded_at')->nullable();
                }
            });
        }

        $this->removeUntouchedDefaults();

        // Panduan yang sudah ada: ringkasan diambil dari langkah pertamanya.
        if (Schema::hasTable('guides')) {
            foreach (DB::table('guides')->where('summary', '')->get(['id', 'content']) as $guide) {
                $first = preg_replace('/^\s*\d+[.)]\s*/', '', strtok((string) $guide->content, "\r\n") ?: '');
                DB::table('guides')->where('id', $guide->id)->update(['summary' => Str::limit(trim((string) $first), 200)]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('guides')) {
            Schema::table('guides', function (Blueprint $table) {
                $table->dropIndex(['audience']);
                $table->dropColumn(['audience', 'summary']);
            });
        }
        if (Schema::hasTable('guide_attachments')) {
            Schema::table('guide_attachments', fn (Blueprint $table) => $table->dropColumn(['file_size', 'uploaded_at']));
        }
    }

    /**
     * Bila isi tabel HANYA panduan bawaan lama yang belum pernah disentuh admin (tanpa lampiran & tanpa
     * catatan audit), kosongkan agar diganti panduan bawaan baru. Selain itu data tidak diubah.
     */
    private function removeUntouchedDefaults(): void
    {
        if (! Schema::hasTable('guides') || ! DB::table('guides')->exists()) {
            return;
        }

        $touched = DB::table('guides')->whereNotIn('title', self::OLD_DEFAULTS)->exists()
            || (Schema::hasTable('guide_attachments') && DB::table('guide_attachments')->exists())
            || (Schema::hasTable('audit_logs') && DB::table('audit_logs')->whereIn('action', ['GUIDE_CREATE', 'GUIDE_UPDATE', 'GUIDE_ARCHIVE', 'GUIDE_DELETE'])->exists());

        if (! $touched) {
            DB::table('guides')->delete();
        }
    }
};
