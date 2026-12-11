<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'nim')) {
                $table->string('nim', 32)->nullable()->unique();
            }
            if (! Schema::hasColumn('users', 'username')) {
                $table->string('username', 100)->nullable()->unique();
            }
            if (! Schema::hasColumn('users', 'akses')) {
                $table->text('akses')->nullable();
            }
            if (! Schema::hasColumn('users', 'peran')) {
                $table->string('peran', 50)->default('pegawai');
            }
            if (! Schema::hasColumn('users', 'scope')) {
                $table->string('scope', 100)->nullable();
            }
            if (! Schema::hasColumn('users', 'cakupan')) {
                $table->string('cakupan', 150)->nullable();
            }
            if (! Schema::hasColumn('users', 'is_master_admin')) {
                $table->boolean('is_master_admin')->default(false);
            }
            if (! Schema::hasColumn('users', 'updated_at')) {
                $table->timestamp('updated_at')->nullable()->useCurrent();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'cakupan')) {
                $table->dropColumn('cakupan');
            }
            if (Schema::hasColumn('users', 'scope')) {
                $table->dropColumn('scope');
            }
            if (Schema::hasColumn('users', 'peran')) {
                $table->dropColumn('peran');
            }
            if (Schema::hasColumn('users', 'akses')) {
                $table->dropColumn('akses');
            }
            if (Schema::hasColumn('users', 'username')) {
                $table->dropColumn('username');
            }
            if (Schema::hasColumn('users', 'nim')) {
                $table->dropColumn('nim');
            }
            if (Schema::hasColumn('users', 'is_master_admin')) {
                $table->dropColumn('is_master_admin');
            }
            if (Schema::hasColumn('users', 'updated_at')) {
                $table->dropColumn('updated_at');
            }
        });
    }
};
