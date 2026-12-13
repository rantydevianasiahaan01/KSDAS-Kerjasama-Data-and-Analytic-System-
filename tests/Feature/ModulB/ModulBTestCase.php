<?php

namespace Tests\Feature\ModulB;

use Database\Seeders\ModulBSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

abstract class ModulBTestCase extends TestCase
{
    protected static bool $migrated = false;

    protected function setUp(): void
    {
        parent::setUp();

        if (! static::$migrated) {
            Artisan::call('migrate:fresh', ['--force' => true]);
            static::$migrated = true;
        }

        // Bersihkan seluruh tabel Modul B tanpa transaksi luar agar deferred trigger benar-benar diuji saat COMMIT
        DB::statement('TRUNCATE TABLE impor_baris, impor_batch, adendum, naskah_tridharma, naskah_unit, naskah, mitra RESTART IDENTITY CASCADE');

        $this->seed(ModulBSeeder::class);
        Storage::fake('local');

        // Commit FE 894427cc: bawaan config = mock; tes integrasi harus memakai data PostgreSQL.
        config(['modul-b.use_api' => true]);

        // Halaman & API Modul B wajib login (audit keamanan). Bawaan tes: login sebagai admin demo.
        config(['ksdas.demo_login' => true]);
        $this->loginSebagai('admin');
    }

    /**
     * Login lewat sesi akun demo (config/ksdas.php): 'admin' (peran admin), 'user' (bukan admin),
     * atau null untuk keluar (tanpa sesi login).
     */
    protected function loginSebagai(?string $akunDemo): static
    {
        $this->flushSession();

        return $akunDemo === null ? $this : $this->withSession(['ksdas_demo_user' => $akunDemo]);
    }

    protected function tearDown(): void
    {
        // Bersihkan juga tabel master/jembatan yang diisi ModulBSeeder agar tidak bocor ke suite tes Modul A & Modul C
        DB::statement('TRUNCATE TABLE impor_baris, impor_batch, adendum, naskah_riwayat, naskah_tridharma, naskah_unit, naskah_prodi, naskah, mitra, audit_logs, pengguna, modul_b_prodi, fakultas, prodi, faculties RESTART IDENTITY CASCADE');

        parent::tearDown();
    }
}
