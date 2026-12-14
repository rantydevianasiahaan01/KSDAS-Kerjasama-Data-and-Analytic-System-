<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('mitra')) {
            Schema::create('mitra', function (Blueprint $table) {
                $table->id('mitra_id');
                $table->string('nama', 255);
                $table->text('alamat')->nullable();
                $table->string('bidang', 100)->nullable();
                $table->string('negara', 100)->nullable();
                $table->boolean('aktif')->default(true);
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->index(['latitude', 'longitude']);
            });
        } else {
            Schema::table('mitra', function (Blueprint $table) {
                if (! Schema::hasColumn('mitra', 'latitude')) {
                    $table->decimal('latitude', 10, 7)->nullable();
                }
                if (! Schema::hasColumn('mitra', 'longitude')) {
                    $table->decimal('longitude', 10, 7)->nullable();
                }
            });
        }

        if (! Schema::hasTable('naskah')) {
            Schema::create('naskah', function (Blueprint $table) {
                $table->id('naskah_id');
                $table->string('jenis', 50);
                $table->string('nomor', 150)->nullable();
                $table->text('judul');
                $table->unsignedBigInteger('mitra_id')->nullable()->index();
                $table->date('tgl_mulai');
                $table->date('tgl_berakhir')->nullable()->index();
                $table->string('keterangan', 255)->nullable();
                $table->boolean('is_naskah_induk')->default(false);
                $table->string('status_validasi', 50)->default('menunggu')->index();
                $table->uuid('dibuat_oleh')->nullable()->index();
                $table->timestamp('waktu_dibuat')->useCurrent();
                $table->uuid('diubah_oleh')->nullable();
                $table->timestamp('waktu_diubah')->useCurrent();
                $table->foreign('mitra_id')->references('mitra_id')->on('mitra')->restrictOnDelete();
                $table->foreign('dibuat_oleh')->references('id')->on('users')->nullOnDelete();
                $table->foreign('diubah_oleh')->references('id')->on('users')->nullOnDelete();
            });
        }

        $naskahPk = Schema::hasColumn('naskah', 'naskah_id') ? 'naskah_id' : 'id';

        $hasNaskahCommentForeignKey = collect(Schema::getForeignKeys('comments'))
            ->contains(fn (array $foreignKey) => in_array('naskah_id', $foreignKey['columns'], true));
        if (! $hasNaskahCommentForeignKey) {
            Schema::table('comments', function (Blueprint $table) use ($naskahPk) {
                $table->foreign('naskah_id')->references($naskahPk)->on('naskah')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('naskah_tridharma')) {
            Schema::create('naskah_tridharma', function (Blueprint $table) use ($naskahPk) {
                $table->unsignedBigInteger('naskah_id')->primary();
                $table->string('tridharma', 50);
                $table->foreign('naskah_id')->references($naskahPk)->on('naskah')->cascadeOnDelete();
            });
        }

        $facultyIdType = Schema::getColumnType('faculties', 'id');
        $facultyIdsAreUuid = $facultyIdType === 'uuid';
        if (! Schema::hasTable('naskah_fakultas')) {
            Schema::create('naskah_fakultas', function (Blueprint $table) use ($facultyIdsAreUuid, $naskahPk) {
                $table->unsignedBigInteger('naskah_id');
                if ($facultyIdsAreUuid) {
                    $table->uuid('fakultas_id');
                } else {
                    $table->unsignedBigInteger('fakultas_id');
                }
                $table->primary(['naskah_id', 'fakultas_id']);
                $table->foreign('naskah_id')->references($naskahPk)->on('naskah')->cascadeOnDelete();
                $table->foreign('fakultas_id')->references('id')->on('faculties')->cascadeOnDelete();
            });
        }

        $programTable = Schema::hasTable('prodi') ? 'prodi' : 'study_programs';
        $programIdType = Schema::getColumnType($programTable, 'id');
        $programIdsAreUuid = $programIdType === 'uuid';
        if (! Schema::hasTable('naskah_prodi')) {
            Schema::create('naskah_prodi', function (Blueprint $table) use ($programTable, $programIdsAreUuid, $naskahPk) {
                $table->unsignedBigInteger('naskah_id');
                if ($programIdsAreUuid) {
                    $table->uuid('prodi_id');
                } else {
                    $table->unsignedBigInteger('prodi_id');
                }
                $table->primary(['naskah_id', 'prodi_id']);
                $table->foreign('naskah_id')->references($naskahPk)->on('naskah')->cascadeOnDelete();
                $table->foreign('prodi_id')->references('id')->on($programTable)->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        // These schema objects may have existed before Laravel recorded this migration.
    }
};
