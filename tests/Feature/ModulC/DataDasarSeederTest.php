<?php

namespace Tests\Feature\ModulC;

use App\Services\ModulC\NaskahAnalyticsService;
use Database\Seeders\DataDasarSeeder;
use Database\Seeders\MasterAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * N40: data dasar diisi otomatis oleh docker/entrypoint.sh setiap container mulai
 * (php artisan db:seed --class=DataDasarSeeder --force). Karena jalan di setiap start, seeder ini harus aman diulang
 * dan tidak boleh membatalkan perubahan yang dibuat admin.
 */
class DataDasarSeederTest extends TestCase
{
    use RefreshDatabase;

    private const KODE_PRODI = [
        'D3-TK', 'D3-TI', 'S-TRPL', 'S1-IF', 'S1-SI', 'S1-TE', 'S1-MR', 'S1-TM', 'S1-TB', 'S1-BT',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->app['env'] = 'production';
    }

    public function test_server_baru_terisi_lengkap_dan_aman_dijalankan_berulang(): void
    {
        $this->jalankanSepertiEntrypoint();
        $panduan = DB::table('guides')->count();
        $this->jalankanSepertiEntrypoint();

        $this->assertEqualsCanonicalizing(self::KODE_PRODI, DB::table('prodi')->pluck('kode')->all());
        $this->assertSame(4, DB::table('fakultas')->count());
        $this->assertSame(10, DB::table('modul_b_prodi')->count());
        $this->assertGreaterThan(0, DB::table('provinsi')->count());
        $this->assertSame(0, DB::table('provinsi')->selectRaw('kode')->groupBy('kode')->havingRaw('COUNT(*) > 1')->count());
        foreach (DataDasarSeeder::ROLES as $peran) {
            $this->assertSame(1, DB::table('roles')->where('name', $peran)->count(), "peran {$peran}");
        }

        // Halaman Analisis membaca prodi aktif dari layanan ini; inilah yang tadinya kosong di server.
        $this->assertCount(10, app(NaskahAnalyticsService::class)->programs());

        $jumlahAdmin = count(MasterAdminSeeder::MASTER_ADMIN_NIMS);
        $this->assertSame($jumlahAdmin, DB::table('users')->where('is_master_admin', true)->where('is_active', true)->count());
        $this->assertGreaterThan(0, $panduan);
        $this->assertSame($panduan, DB::table('guides')->count());

        // Panduan dibuat atas nama Master Admin, bukan akun "System Admin" buatan GuideService.
        $this->assertSame(0, DB::table('users')->where('email', 'admin@del.ac.id')->count());
        // Data contoh ModulBSeeder tidak boleh masuk server.
        $this->assertSame(0, DB::table('mitra')->count());
    }

    public function test_admin_yang_dinonaktifkan_tetap_nonaktif_setelah_container_mulai_ulang(): void
    {
        $this->jalankanSepertiEntrypoint();
        $nim = MasterAdminSeeder::MASTER_ADMIN_NIMS[0];
        DB::table('users')->whereRaw('LOWER(nim) = ?', [$nim])->update(['is_active' => false]);

        $this->jalankanSepertiEntrypoint();
        $this->jalankanSepertiEntrypoint();

        $this->assertFalse((bool) DB::table('users')->whereRaw('LOWER(nim) = ?', [$nim])->value('is_active'));
        $this->assertSame(
            count(MasterAdminSeeder::MASTER_ADMIN_NIMS) - 1,
            DB::table('users')->where('is_master_admin', true)->where('is_active', true)->count()
        );
    }

    public function test_panduan_bawaan_yang_dihapus_tidak_muncul_lagi(): void
    {
        $this->jalankanSepertiEntrypoint();
        $judul = DB::table('guides')->orderBy('id')->value('title');
        $id = DB::table('guides')->where('title', $judul)->value('id');
        DB::table('guide_attachments')->where('guide_id', $id)->delete();
        DB::table('guides')->where('id', $id)->delete();

        $this->jalankanSepertiEntrypoint();

        $this->assertSame(0, DB::table('guides')->where('title', $judul)->count());
    }

    private function jalankanSepertiEntrypoint(): void
    {
        $this->assertSame(0, Artisan::call('db:seed', ['--class' => DataDasarSeeder::class, '--force' => true]));
    }
}
