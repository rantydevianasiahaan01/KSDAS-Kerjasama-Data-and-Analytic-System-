<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        if (Schema::hasTable('prodi') && ! Schema::hasColumn('prodi', 'source')) {
            Schema::table('prodi', function (Blueprint $table) {
                $table->string('source', 10)->default('API');
            });
        }

        DB::unprepared(<<<'SQL'
            DROP TABLE IF EXISTS
                study_programs,
                documents,
                document_comments,
                comment_replies,
                reminder_logs,
                provinces,
                partnerships,
                m_hak_akses,
                org_structures,
                signatories
            CASCADE;
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        if (Schema::hasTable('prodi') && Schema::hasColumn('prodi', 'source')) {
            Schema::table('prodi', function (Blueprint $table) {
                $table->dropColumn('source');
            });
        }

        if (! Schema::hasTable('study_programs')) {
            Schema::create('study_programs', function (Blueprint $table) {
                $table->id();
                $table->string('sdi_prodi_id', 64)->nullable()->unique();
                $table->uuid('faculty_id')->index();
                $table->string('name', 150);
                $table->string('abbreviation', 20)->default('');
                $table->string('source', 10)->default('API');
            });
        }
        if (! Schema::hasTable('documents')) {
            Schema::create('documents', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('title', 255);
                $table->string('type', 10);
                $table->string('partner_name', 255);
                $table->uuid('faculty_id')->nullable()->index();
                $table->unsignedBigInteger('study_program_id')->nullable()->index();
                $table->date('end_date');
                $table->string('excel_file_url', 500)->nullable();
                $table->string('pdf_file_url', 500)->nullable();
            });
        }
        if (! Schema::hasTable('document_comments')) {
            Schema::create('document_comments', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('document_id')->index();
                $table->uuid('user_id')->index();
                $table->text('message');
                $table->string('status', 10)->default('BELUM');
                $table->timestamp('created_at')->useCurrent();
            });
        }
        if (! Schema::hasTable('comment_replies')) {
            Schema::create('comment_replies', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('comment_id')->index();
                $table->uuid('user_id')->index();
                $table->text('message');
                $table->timestamp('created_at')->useCurrent();
            });
        }
        if (! Schema::hasTable('reminder_logs')) {
            Schema::create('reminder_logs', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('document_id')->index();
                $table->string('reminder_type', 10)->default('H30');
                $table->date('remind_for_date');
                $table->string('status', 10)->default('Sent');
                $table->timestamp('created_at')->useCurrent();
                $table->unique(['document_id', 'reminder_type', 'remind_for_date'], 'reminder_logs_unique_doc_type_date');
            });
        }
        if (! Schema::hasTable('provinces')) {
            Schema::create('provinces', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->decimal('latitude', 10, 7);
                $table->decimal('longitude', 10, 7);
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('partnerships')) {
            Schema::create('partnerships', function (Blueprint $table) {
                $table->id();
                $table->foreignId('province_id')->constrained('provinces')->cascadeOnDelete();
                $table->string('institution_name');
                $table->date('expiry_date')->nullable();
                $table->string('expiry_note')->nullable();
                $table->enum('contract_type', ['mou', 'moa', 'ia', 'pks', 'swakelola'])->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('m_hak_akses')) {
            Schema::create('m_hak_akses', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('user_id')->nullable()->unique();
                $table->text('akses');
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('org_structures')) {
            Schema::create('org_structures', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('title', 100);
                $table->text('image_url');
                $table->timestamp('updated_at')->useCurrent();
            });
        }
        if (! Schema::hasTable('signatories')) {
            Schema::create('signatories', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('name', 100);
                $table->string('position', 100);
                $table->date('period_start')->nullable();
                $table->date('period_end')->nullable();
                $table->boolean('is_active')->default(true);
            });
        }
    }
};
