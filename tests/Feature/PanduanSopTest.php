<?php

namespace Tests\Feature;

use App\Livewire\Ksdas\PanduanSopLivewire;
use App\Services\DefaultGuides;
use App\Services\GuideService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\Feature\ModulC\Concerns\LoginUji;
use Tests\TestCase;

/**
 * Panduan & SOP (PanduanSOP_Admin&User.pdf): kelola oleh admin, baca & unduh oleh user.
 */
class PanduanSopTest extends TestCase
{
    use LoginUji;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    /** @return array<int, array<string, mixed>> */
    private function pageGuides(string $url): array
    {
        $html = $this->get($url)->assertOk()->getContent();

        return json_decode(html_entity_decode(Str::betweenFirst($html, 'data-props="', '"')), true)['guides'];
    }

    private function input(array $override = []): array
    {
        return [
            'title' => 'Panduan Uji',
            'audience' => 'umum',
            'summary' => 'Ringkasan uji.',
            'content' => "1. Satu\n2. Dua",
            ...$override,
        ];
    }

    private function pdf(string $name = 'panduan.pdf', int $kb = 20): UploadedFile
    {
        return UploadedFile::fake()->create($name, $kb, 'application/pdf');
    }

    /** Buat panduan sebagai admin dan kembalikan datanya. */
    private function createGuide(array $override = []): array
    {
        $this->loginAdminUji();

        return $this->post('/admin/panduan-sop/guides', $this->input($override), ['Accept' => 'application/json'])->assertCreated()->json('guides.0');
    }

    public function test_panduan_bawaan_tampil_sesuai_peran(): void
    {
        $this->loginAdminUji();
        $admin = $this->pageGuides('/admin/panduan-sop');
        $this->assertSame(array_column(DefaultGuides::all(), 'title'), array_column($admin, 'title'));

        $this->loginUserUji();
        $user = $this->pageGuides('/panduan-sop');
        $this->assertCount(6, $user);
        $this->assertNotContains('admin', array_column($user, 'audience'));
    }

    public function test_panduan_bawaan_tidak_muncul_lagi_setelah_semua_dihapus(): void
    {
        $this->loginAdminUji();
        foreach ($this->pageGuides('/admin/panduan-sop') as $guide) {
            $this->deleteJson("/admin/panduan-sop/guides/{$guide['id']}")->assertOk();
        }

        $this->assertSame([], $this->pageGuides('/admin/panduan-sop'));
    }

    public function test_tambah_panduan_beserta_lampiran_dalam_satu_permintaan(): void
    {
        $guide = $this->createGuide(['audience' => 'dekan_kaprodi', 'file' => $this->pdf()]);

        $this->assertSame('dekan_kaprodi', $guide['audience']);
        $this->assertSame('Ringkasan uji.', $guide['summary']);
        $this->assertSame('panduan.pdf', $guide['attachments'][0]['fileName']);
        $this->assertSame(20 * 1024, $guide['attachments'][0]['size']);
        $this->assertNotNull($guide['attachments'][0]['uploadedAt']);
        $this->get($guide['attachments'][0]['downloadUrl'])->assertOk()->assertDownload('panduan.pdf');
    }

    public function test_isian_wajib_dan_jenis_berkas_divalidasi(): void
    {
        $this->loginAdminUji();
        $this->postJson('/admin/panduan-sop/guides', [])->assertStatus(422)->assertJsonValidationErrors(['title', 'audience', 'summary', 'content']);
        $this->postJson('/admin/panduan-sop/guides', $this->input(['audience' => 'lain']))->assertJsonValidationErrors(['audience']);

        foreach ([UploadedFile::fake()->create('a.docx', 10, 'application/msword'), $this->pdf('besar.pdf', 10241)] as $file) {
            $this->post('/admin/panduan-sop/guides', $this->input(['file' => $file]), ['Accept' => 'application/json'])->assertJsonValidationErrors(['file']);
        }

        $this->assertSame(0, DB::table('guides')->count());
        $this->assertSame([], Storage::disk('local')->allFiles('guides'));
    }

    public function test_ubah_mengganti_dan_menghapus_lampiran(): void
    {
        $guide = $this->createGuide(['file' => $this->pdf('lama.pdf')]);
        $url = "/admin/panduan-sop/guides/{$guide['id']}";

        $replaced = $this->post($url, $this->input([
            '_method' => 'PUT', 'title' => 'Judul Baru', 'file' => $this->pdf('baru.pdf'), 'remove_attachments' => [$guide['attachments'][0]['id']],
        ]), ['Accept' => 'application/json'])->assertOk()->json('guides.0');
        $this->assertSame('Judul Baru', $replaced['title']);
        $this->assertSame(['baru.pdf'], array_column($replaced['attachments'], 'fileName'));
        $this->assertCount(1, Storage::disk('local')->allFiles('guides'));

        // Tanpa remove_attachments lampiran tetap ada.
        $this->assertCount(1, $this->putJson($url, $this->input())->assertOk()->json('guides.0.attachments'));

        $this->putJson($url, $this->input(['remove_attachments' => [$replaced['attachments'][0]['id']]]))->assertOk()->assertJsonPath('guides.0.attachments', []);
        $this->assertSame([], Storage::disk('local')->allFiles('guides'));
    }

    public function test_ubah_tidak_dapat_menghapus_lampiran_panduan_lain(): void
    {
        $other = $this->createGuide(['file' => $this->pdf('lain.pdf')]);
        $guide = $this->createGuide();

        $this->putJson("/admin/panduan-sop/guides/{$guide['id']}", $this->input(['remove_attachments' => [$other['attachments'][0]['id']]]))->assertOk();

        $this->assertDatabaseHas('guide_attachments', ['id' => $other['attachments'][0]['id']]);
        $this->assertCount(1, Storage::disk('local')->allFiles('guides'));
    }

    public function test_arsip_menyembunyikan_panduan_dan_lampirannya_dari_user(): void
    {
        $guide = $this->createGuide(['file' => $this->pdf()]);
        $download = $guide['attachments'][0]['downloadUrl'];
        $status = "/admin/panduan-sop/guides/{$guide['id']}/status";

        $this->loginUserUji();
        $this->assertSame([$guide['id']], array_column($this->pageGuides('/panduan-sop'), 'id'));
        $this->get($download)->assertOk();

        $this->loginAdminUji();
        $this->patchJson($status, ['status' => 'Archived'])->assertOk()->assertJsonPath('guides.0.status', 'Archived');
        // Permintaan yang sama dua kali tidak mengaktifkannya kembali.
        $this->patchJson($status, ['status' => 'Archived'])->assertOk()->assertJsonPath('guides.0.status', 'Archived');
        $this->get($download)->assertOk();

        $this->loginUserUji();
        $this->assertSame([], $this->pageGuides('/panduan-sop'));
        $this->get($download)->assertNotFound();

        $this->loginAdminUji();
        $this->patchJson($status, ['status' => 'Active'])->assertOk();
        $this->loginUserUji();
        $this->assertCount(1, $this->pageGuides('/panduan-sop'));
    }

    public function test_user_tidak_menerima_panduan_admin_biro(): void
    {
        $guide = $this->createGuide(['audience' => GuideService::AUDIENCE_ADMIN, 'file' => $this->pdf()]);

        $this->loginUserUji();
        $this->assertSame([], $this->pageGuides('/panduan-sop'));
        $this->get($guide['attachments'][0]['downloadUrl'])->assertNotFound();
        $this->postJson('/admin/panduan-sop/guides', $this->input())->assertForbidden();

        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::test(PanduanSopLivewire::class, ['role' => 'user', 'title' => 'Panduan & SOP'])->set('role', 'admin');
    }

    public function test_migrasi_mengganti_hanya_panduan_bawaan_lama_yang_belum_disentuh(): void
    {
        $migration = require database_path('migrations/2026_12_13_000001_add_audience_and_summary_to_guides.php');
        $old = fn (string $title) => ['title' => $title, 'content' => "1. Langkah awal.\n2. Lanjut.", 'status' => 'Active'];
        $default = 'Prosedur Pengajuan & Penandatanganan MoU';

        DB::table('guides')->insert($old($default));
        $migration->up();
        $this->assertSame(0, DB::table('guides')->count());

        // Ada panduan buatan admin: tidak ada yang dihapus, ringkasan diisi dari langkah pertama.
        DB::table('guides')->insert([$old($default), $old('Buatan Admin')]);
        $migration->up();
        $this->assertSame(2, DB::table('guides')->count());
        $this->assertSame('Langkah awal.', DB::table('guides')->where('title', 'Buatan Admin')->value('summary'));
        $this->assertSame('umum', DB::table('guides')->where('title', 'Buatan Admin')->value('audience'));
    }
}
