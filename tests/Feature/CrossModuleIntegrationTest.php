<?php

namespace Tests\Feature;

use App\Livewire\Auth\LoginLivewire;
use App\Models\HakAksesModel;
use App\Services\ModulC\NaskahCommentService;
use App\Services\ModulC\ProdiScope;
use App\Services\ModuleADashboardService;
use Database\Seeders\MasterAdminSeeder;
use Database\Seeders\ModulBSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CrossModuleIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_master_admin_and_kaprodi_sync_seamlessly_across_modules_a_b_and_c(): void
    {
        Storage::fake('local');
        $this->seed(ModulBSeeder::class);
        $this->seed(MasterAdminSeeder::class);

        // 1. Login lokal Master Admin (Modul A) -> tercatat di users, pengguna, dan audit_logs
        Livewire::test(LoginLivewire::class)
            ->set('username', 'ifs24039')
            ->set('password', 'admin123')
            ->call('submit')
            ->assertRedirect(route('app.beranda'));

        $masterRecord = HakAksesModel::where('nim', 'ifs24039')->firstOrFail();
        $masterUserId = (string) $masterRecord->user_id;
        $this->assertNotEmpty($masterUserId);
        $this->assertDatabaseHas('users', ['id' => $masterUserId]);
        $this->assertDatabaseHas('pengguna', ['user_id' => $masterUserId, 'peran' => 'Admin']);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $masterUserId, 'action' => 'LOGIN']);

        // 2. Master Admin mendaftarkan Kaprodi S1-IF lewat /admin/hak-akses/accounts (Modul A)
        //    -> otomatis tersambung ke prodi UUID (Modul C ProdiScope) dan pengguna INT (Modul B)
        $session = $this->withSession(['ksdas_master_admin_id' => $masterRecord->id]);

        $enrollRes = $session->postJson('/admin/hak-akses/accounts', [
            'name' => 'Kaprodi Informatika',
            'email' => 'kaprodi.if@del.ac.id',
            'peran' => 'kaprodi',
            'scope' => 'S1-IF',
            'akses' => 'user',
            'jabatan' => 'Kaprodi S1 Informatika',
            'cakupan' => 'S1 Informatika',
        ])->assertCreated();

        $kaprodiHakId = $enrollRes->json('account.id');
        $kaprodiRecord = HakAksesModel::findOrFail($kaprodiHakId);
        $kaprodiUserId = (string) $kaprodiRecord->user_id;
        $ifProdiUuid = (string) DB::table('prodi')->where('kode', 'S1-IF')->value('id');
        $ifMbProdiId = (int) DB::table('modul_b_prodi')->where('kode', 'S1-IF')->value('id');

        $this->assertDatabaseHas('users', [
            'id' => $kaprodiUserId,
            'prodi_id' => $ifProdiUuid,
        ]);
        $this->assertDatabaseHas('pengguna', [
            'user_id' => $kaprodiUserId,
            'prodi_id' => $ifMbProdiId,
        ]);

        // Modul C ProdiScope langsung mengenali Kaprodi tanpa error "belum terhubung ke prodi"
        $prodiScope = app(ProdiScope::class);
        $this->assertSame([$ifProdiUuid], $prodiScope->allowedProgramIds($kaprodiUserId));
        $this->assertNull($prodiScope->message($kaprodiUserId));

        // 3. Master Admin membuat naskah MoU lewat API Modul B dengan sesi browser aktif
        $mitraId = DB::table('mitra')->insertGetId([
            'nama' => 'PT Integrasi Nusantara',
            'asal_mitra' => 'Nasional',
            'bidang_mitra' => 'Industri',
            'aktif' => true,
        ]);
        $fiteMbId = (int) DB::table('fakultas')->where('kode', 'FITE')->value('id');

        $createRes = $session->post('/api/modul-b/naskah', [
            'jenis' => 'MoU',
            'status' => 'Aktif',
            'mitra_id' => $mitraId,
            'nomor_dokumen' => '001/ITDEL-INT/MOU/2026',
            'judul' => 'MoU Integrasi Lintas Modul',
            'tgl_mulai' => now()->subMonth()->toDateString(),
            'tgl_berakhir' => now()->addDays(15)->toDateString(),
            'tingkat' => 'Unit',
            'units' => [
                ['fakultas_id' => $fiteMbId, 'prodi_id' => $ifMbProdiId],
            ],
            'tridharma' => ['Pendidikan'],
            'berkas_pdf' => UploadedFile::fake()->create('mou-integrasi.pdf', 120, 'application/pdf'),
        ])->assertCreated();

        $naskahId = (int) $createRes->json('data.id');
        $kodeDokumen = (string) $createRes->json('data.kode_dokumen');
        $masterPenggunaId = (int) DB::table('pengguna')->where('user_id', $masterUserId)->value('id');

        $this->assertDatabaseHas('naskah', [
            'id' => $naskahId,
            'dibuat_oleh' => $masterPenggunaId,
        ]);
        // Trigger otomatis menyinkronkan naskah_unit (Modul B) -> naskah_prodi (Modul C)
        $this->assertDatabaseHas('naskah_prodi', [
            'naskah_id' => $naskahId,
            'prodi_id' => $ifProdiUuid,
        ]);

        // Halaman Modul B (/admin/mou) tanpa middleware check.auth tetap mengenali Master Admin & notifikasinya
        $session->get('/admin/mou')
            ->assertOk()
            ->assertSee('Master Admin (ifs24039)');

        // 4. Kaprodi mengirim komentar ketidaksesuaian (Modul C) -> Master Admin menerima notifikasi & tampil di Beranda Modul A
        $comment = app(NaskahCommentService::class)->create(
            $naskahId,
            $kaprodiUserId,
            'Mohon cek kembali nomor dokumen mitra.',
            'Lainnya',
            'Judul naskah',
        );

        $this->assertDatabaseHas('notifications', [
            'user_id' => $masterUserId,
            'comment_id' => $comment->id,
            'naskah_id' => $naskahId,
            'type' => NaskahCommentService::NOTIFY_NEW,
        ]);

        $dashboardProps = app(ModuleADashboardService::class)->props($masterUserId, 'Master Admin', 'admin', true);
        $this->assertNotEmpty($dashboardProps['pendingComments']);
        $this->assertSame($comment->id, $dashboardProps['pendingComments'][0]['id']);
        $this->assertSame(1, $dashboardProps['stats']['totalFiles']);

        // 5. Unduh dokumen naskah Modul B lewat endpoint Modul A (/documents/{kode}/download/pdf) juga berhasil & tercatat di audit_logs
        $session->get("/documents/{$kodeDokumen}/download/pdf")->assertOk();
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'DOWNLOAD_NASKAH',
            'entity_id' => (string) $naskahId,
        ]);
    }
}
