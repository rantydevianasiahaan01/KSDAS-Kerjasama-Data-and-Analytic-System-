<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $postgres = DB::getDriverName() === 'pgsql';
        if ($postgres) {
            DB::statement('CREATE EXTENSION IF NOT EXISTS "pgcrypto"');
        }

        if (! Schema::hasTable('roles')) {
            Schema::create('roles', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name', 50)->unique();
            });
        }

        if (! Schema::hasTable('faculties')) {
            Schema::create('faculties', function (Blueprint $table) use ($postgres) {
                $id = $table->uuid('id')->primary();
                if ($postgres) {
                    $id->default(DB::raw('gen_random_uuid()'));
                }
                $table->string('name', 100)->unique();
            });
        }

        if (! Schema::hasTable('prodi') && ! Schema::hasTable('study_programs')) {
            Schema::create('prodi', function (Blueprint $table) use ($postgres) {
                $id = $table->uuid('id')->primary();
                if ($postgres) {
                    $id->default(DB::raw('gen_random_uuid()'));
                }
                $table->uuid('faculty_id')->nullable()->index();
                $table->string('name', 100);
                $table->foreign('faculty_id')->references('id')->on('faculties')->cascadeOnDelete();
            });
        }

        $createdAcademicYears = ! Schema::hasTable('academic_years');
        if ($createdAcademicYears) {
            Schema::create('academic_years', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name', 20)->unique();
                $table->date('start_date');
                $table->date('end_date');
                $table->boolean('is_current')->default(false);
            });
        }
        if ($postgres && $createdAcademicYears) {
            DB::statement('ALTER TABLE academic_years ADD CONSTRAINT academic_year_dates_valid CHECK (end_date > start_date)');
        }

        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) use ($postgres) {
                $id = $table->uuid('id')->primary();
                if ($postgres) {
                    $id->default(DB::raw('gen_random_uuid()'));
                }
                $table->string('email', 100)->unique();
                $table->string('password_hash');
                $table->unsignedInteger('role_id')->nullable()->index();
                $table->uuid('faculty_id')->nullable()->index();
                $table->uuid('prodi_id')->nullable()->index();
                $table->boolean('is_active')->default(false);
                $table->timestamp('created_at')->useCurrent();
                $table->foreign('role_id')->references('id')->on('roles')->nullOnDelete();
                $table->foreign('faculty_id')->references('id')->on('faculties')->nullOnDelete();
                $table->foreign('prodi_id')->references('id')->on('prodi')->nullOnDelete();
            });
        }

        if (! Schema::hasTable('refresh_tokens')) {
            Schema::create('refresh_tokens', function (Blueprint $table) use ($postgres) {
                $id = $table->uuid('id')->primary();
                if ($postgres) {
                    $id->default(DB::raw('gen_random_uuid()'));
                }
                $table->uuid('user_id')->nullable()->index();
                $table->text('token');
                $table->timestamp('expires_at');
                $table->timestamp('created_at')->useCurrent();
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function (Blueprint $table) use ($postgres) {
                $id = $table->uuid('id')->primary();
                if ($postgres) {
                    $id->default(DB::raw('gen_random_uuid()'));
                }
                $table->uuid('user_id')->nullable()->index();
                $table->string('action', 255);
                $table->string('entity_name', 100)->nullable();
                $table->string('entity_id', 100)->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            });
        }

        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) use ($postgres) {
                $id = $table->uuid('id')->primary();
                if ($postgres) {
                    $id->default(DB::raw('gen_random_uuid()'));
                }
                $table->uuid('user_id')->nullable()->index();
                $table->string('title', 100);
                $table->text('message');
                $table->string('type', 50);
                $table->boolean('is_read')->default(false);
                $table->timestamp('created_at')->useCurrent();
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('comments')) {
            Schema::create('comments', function (Blueprint $table) use ($postgres) {
                $id = $table->uuid('id')->primary();
                if ($postgres) {
                    $id->default(DB::raw('gen_random_uuid()'));
                }
                $table->uuid('user_id')->nullable()->index();
                $table->unsignedBigInteger('naskah_id')->nullable()->index();
                $table->text('content');
                $table->timestamp('created_at')->useCurrent();
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('org_structures')) {
            Schema::create('org_structures', function (Blueprint $table) use ($postgres) {
                $id = $table->uuid('id')->primary();
                if ($postgres) {
                    $id->default(DB::raw('gen_random_uuid()'));
                }
                $table->string('title', 100);
                $table->text('image_url');
                $table->timestamp('updated_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('signatories')) {
            Schema::create('signatories', function (Blueprint $table) use ($postgres) {
                $id = $table->uuid('id')->primary();
                if ($postgres) {
                    $id->default(DB::raw('gen_random_uuid()'));
                }
                $table->string('name', 100);
                $table->string('position', 100);
                $table->date('period_start')->nullable();
                $table->date('period_end')->nullable();
                $table->boolean('is_active')->default(true);
            });
        }
    }

    public function down(): void
    {
        // These schema objects may have existed before Laravel recorded this migration.
    }
};
