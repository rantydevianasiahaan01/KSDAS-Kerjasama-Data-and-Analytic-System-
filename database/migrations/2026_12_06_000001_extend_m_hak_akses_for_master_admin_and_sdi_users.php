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
            $table->uuid('user_id')->nullable()->change();

            if (! Schema::hasColumn('m_hak_akses', 'nim')) {
                $table->string('nim', 32)->nullable()->unique()->after('user_id');
            }
            if (! Schema::hasColumn('m_hak_akses', 'username')) {
                $table->string('username', 100)->nullable()->index()->after('nim');
            }
            if (! Schema::hasColumn('m_hak_akses', 'name')) {
                $table->string('name', 150)->nullable()->after('username');
            }
            if (! Schema::hasColumn('m_hak_akses', 'email')) {
                $table->string('email', 150)->nullable()->after('name');
            }
            if (! Schema::hasColumn('m_hak_akses', 'peran')) {
                $table->string('peran', 50)->default('pegawai')->after('akses');
            }
            if (! Schema::hasColumn('m_hak_akses', 'scope')) {
                $table->string('scope', 100)->nullable()->after('peran');
            }
            if (! Schema::hasColumn('m_hak_akses', 'jabatan')) {
                $table->string('jabatan', 150)->nullable()->after('scope');
            }
            if (! Schema::hasColumn('m_hak_akses', 'cakupan')) {
                $table->string('cakupan', 150)->nullable()->after('jabatan');
            }
            if (! Schema::hasColumn('m_hak_akses', 'status')) {
                $table->string('status', 20)->default('active')->after('cakupan');
            }
            if (! Schema::hasColumn('m_hak_akses', 'is_master_admin')) {
                $table->boolean('is_master_admin')->default(false)->after('status');
            }
        });
    }

    public function down(): void
    {
        // Keep existing access assignments intact when rolling back migrations.
    }
};
