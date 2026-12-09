<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $isPgsql = DB::getDriverName() === 'pgsql';

        // 1. roles
        if (Schema::hasTable('roles') && ! Schema::hasColumn('roles', 'created_at')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->timestamp('created_at')->useCurrent();
            });
        }

        // 2. faculties
        if (Schema::hasTable('faculties')) {
            Schema::table('faculties', function (Blueprint $table) {
                if (! Schema::hasColumn('faculties', 'sdi_faculty_id')) {
                    $table->string('sdi_faculty_id', 64)->nullable()->unique();
                }
                if (! Schema::hasColumn('faculties', 'abbreviation')) {
                    $table->string('abbreviation', 20)->default('');
                }
            });
        }

        // 3. study_programs
        if (! Schema::hasTable('study_programs')) {
            Schema::create('study_programs', function (Blueprint $table) {
                $table->id();
                $table->string('sdi_prodi_id', 64)->nullable()->unique();
                $table->unsignedBigInteger('faculty_id')->index();
                $table->string('name', 150);
                $table->string('abbreviation', 20)->default('');
                $table->string('source', 10)->default('API');
            });
        } else {
            Schema::table('study_programs', function (Blueprint $table) {
                if (! Schema::hasColumn('study_programs', 'abbreviation')) {
                    $table->string('abbreviation', 20)->default('');
                }
                if (! Schema::hasColumn('study_programs', 'source')) {
                    $table->string('source', 10)->default('API');
                }
            });
            if ($isPgsql) {
                DB::statement('ALTER TABLE study_programs ALTER COLUMN sdi_prodi_id DROP NOT NULL');
            }
        }

        // 4. users
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (! Schema::hasColumn('users', 'sso_user_id')) {
                    $table->string('sso_user_id', 64)->nullable()->unique();
                }
                if (! Schema::hasColumn('users', 'name')) {
                    $table->string('name', 150)->default('');
                }
                if (! Schema::hasColumn('users', 'position')) {
                    $table->string('position', 100)->default('');
                }
                if (! Schema::hasColumn('users', 'study_program_id')) {
                    $table->unsignedBigInteger('study_program_id')->nullable();
                }
                if (! Schema::hasColumn('users', 'term_start')) {
                    $table->date('term_start')->nullable();
                }
                if (! Schema::hasColumn('users', 'term_end')) {
                    $table->date('term_end')->nullable();
                }
                if (! Schema::hasColumn('users', 'status')) {
                    $table->string('status', 10)->default('Enrolled');
                }
                if (! Schema::hasColumn('users', 'cis_active')) {
                    $table->boolean('cis_active')->default(true);
                }
                if (! Schema::hasColumn('users', 'theme_pref')) {
                    $table->string('theme_pref', 5)->default('light');
                }
            });

            if ($isPgsql && Schema::hasColumn('users', 'sdi_user_id')) {
                DB::statement('UPDATE users SET sso_user_id = sdi_user_id WHERE sso_user_id IS NULL AND sdi_user_id IS NOT NULL');
            }
        }

        // 5. documents (Modul B table referenced by Modul A)
        if (! Schema::hasTable('documents')) {
            Schema::create('documents', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('title', 255);
                $table->string('type', 10); // MoU, PKS, IA
                $table->string('partner_name', 255);
                $table->unsignedBigInteger('faculty_id')->nullable()->index();
                $table->unsignedBigInteger('study_program_id')->nullable()->index();
                $table->date('end_date');
                $table->string('excel_file_url', 500)->nullable();
                $table->string('pdf_file_url', 500)->nullable();
            });
        }

        // 6. guides
        if (! Schema::hasTable('guides')) {
            Schema::create('guides', function (Blueprint $table) {
                $table->id();
                $table->string('title', 200);
                $table->text('content');
                $table->string('status', 10)->default('Active');
                $table->uuid('created_by')->nullable();
                $table->timestamp('updated_at')->useCurrent();
            });
        }

        // 7. guide_attachments
        if (! Schema::hasTable('guide_attachments')) {
            Schema::create('guide_attachments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('guide_id')->index();
                $table->string('file_name', 255);
                $table->string('file_url', 500);
            });
        }

        // 8. audit_logs
        if (Schema::hasTable('audit_logs')) {
            Schema::table('audit_logs', function (Blueprint $table) use ($isPgsql) {
                if (! Schema::hasColumn('audit_logs', 'seq')) {
                    if ($isPgsql) {
                        $table->bigInteger('seq')->nullable();
                    } else {
                        $table->unsignedBigInteger('seq')->nullable();
                    }
                }
                if (! Schema::hasColumn('audit_logs', 'entity_affected')) {
                    $table->string('entity_affected', 100)->default('');
                }
                if (! Schema::hasColumn('audit_logs', 'old_value')) {
                    $table->json('old_value')->nullable();
                }
                if (! Schema::hasColumn('audit_logs', 'new_value')) {
                    $table->json('new_value')->nullable();
                }
                if (! Schema::hasColumn('audit_logs', 'integrity_hash')) {
                    $table->string('integrity_hash', 64)->default('');
                }
            });

            if ($isPgsql) {
                DB::statement('CREATE SEQUENCE IF NOT EXISTS audit_logs_seq_seq');
                DB::statement("ALTER TABLE audit_logs ALTER COLUMN seq SET DEFAULT nextval('audit_logs_seq_seq')");
                DB::statement("UPDATE audit_logs SET seq = nextval('audit_logs_seq_seq') WHERE seq IS NULL");
            }
        }

        // 9. document_comments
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

        // 10. comment_replies
        if (! Schema::hasTable('comment_replies')) {
            Schema::create('comment_replies', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('comment_id')->index();
                $table->uuid('user_id')->index();
                $table->text('message');
                $table->timestamp('created_at')->useCurrent();
            });
        }

        // 11. notifications
        if (Schema::hasTable('notifications')) {
            Schema::table('notifications', function (Blueprint $table) {
                if (! Schema::hasColumn('notifications', 'document_id')) {
                    $table->uuid('document_id')->nullable()->index();
                }
                if (! Schema::hasColumn('notifications', 'comment_id')) {
                    $table->uuid('comment_id')->nullable()->index();
                }
            });
        }

        // 12. reminder_logs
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

        // 13. org_units
        if (! Schema::hasTable('org_units')) {
            Schema::create('org_units', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('parent_id')->nullable()->index();
                $table->string('name', 150);
                $table->string('subtitle', 200)->nullable();
                $table->text('description')->nullable();
                $table->integer('level')->default(1);
                $table->timestamp('created_at')->useCurrent();
            });
        } else {
            Schema::table('org_units', function (Blueprint $table) {
                if (! Schema::hasColumn('org_units', 'subtitle')) {
                    $table->string('subtitle', 200)->nullable();
                }
                if (! Schema::hasColumn('org_units', 'description')) {
                    $table->text('description')->nullable();
                }
                if (! Schema::hasColumn('org_units', 'level')) {
                    $table->integer('level')->default(1);
                }
            });
        }

        // 14. org_positions
        if (! Schema::hasTable('org_positions')) {
            Schema::create('org_positions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('unit_id')->index();
                $table->string('name', 150);
            });
        }

        // 15. signatory_history
        if (! Schema::hasTable('signatory_history')) {
            Schema::create('signatory_history', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('position_id')->index();
                $table->string('officer_name', 150);
                $table->date('start_date');
                $table->date('end_date')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Keep Modul A PDM schema intact on rollback.
    }
};
