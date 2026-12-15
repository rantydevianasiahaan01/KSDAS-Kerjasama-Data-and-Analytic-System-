<?php

namespace Tests\Feature;

use App\Livewire\Ksdas\PanduanSopLivewire;
use App\Services\GuideService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class PanduanSopTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        config(['ksdas.demo_login' => true]);
    }

    public function test_default_guides_are_seeded_once_with_real_pdf_attachments(): void
    {
        $service = app(GuideService::class);

        $this->assertCount(11, $service->listGuides(true));
        $service->seedDefaults();
        $this->assertCount(11, $service->listGuides(true));

        $attachments = DB::table('guide_attachments')->get();
        $this->assertCount(9, $attachments);
        foreach ($attachments as $attachment) {
            $contents = Storage::disk('local')->get($attachment->file_url);
            $this->assertStringStartsWith('%PDF-', $contents, $attachment->file_name);
            $this->assertSame(strlen($contents), (int) $attachment->file_size);
        }
    }

    public function test_seeding_keeps_guides_that_already_exist(): void
    {
        DB::table('guides')->insert(['title' => 'Panduan Lama', 'content' => '1. Langkah lama.', 'updated_at' => now()]);

        app(GuideService::class)->seedDefaults();

        $this->assertDatabaseCount('guides', 12);
        $this->assertDatabaseHas('guides', ['title' => 'Panduan Lama', 'audience' => 'umum']);
    }

    public function test_user_only_receives_active_guides_that_are_not_for_admin_biro(): void
    {
        $service = app(GuideService::class);
        $service->seedDefaults();
        DB::table('guides')->where('audience', 'kaprodi')->update(['status' => 'Archived']);

        $guides = collect($service->listGuides(false));

        $this->assertCount(5, $guides);
        $this->assertNotContains('admin_biro', $guides->pluck('audience'));
        $this->assertSame(['Active'], $guides->pluck('status')->unique()->values()->all());

        $this->as('user')->get('/panduan-sop')
            ->assertOk()
            ->assertSee('Panduan Masuk Sistem')
            ->assertDontSee('SOP Pencatatan, Unggah Massal');
    }

    public function test_user_cannot_download_attachments_of_hidden_guides(): void
    {
        $adminOnly = $this->guideWithPdf(['audience' => 'admin_biro']);
        $archived = $this->guideWithPdf(['status' => 'Archived']);
        $public = $this->guideWithPdf([]);

        $this->as('user');
        $this->get("/panduan-sop/attachments/{$adminOnly}/download")->assertNotFound();
        $this->get("/panduan-sop/attachments/{$archived}/download")->assertNotFound();
        $this->get("/panduan-sop/attachments/{$public}/download")->assertOk()->assertDownload('lampiran.pdf');

        $this->as('admin');
        $this->get("/panduan-sop/attachments/{$adminOnly}/download")->assertOk();
        $this->get("/panduan-sop/attachments/{$archived}/download")->assertOk();
    }

    public function test_admin_creates_a_guide_then_replaces_and_removes_its_pdf(): void
    {
        $this->as('admin');

        $created = $this->submit('POST', '', $this->payload(['file' => $this->pdf('awal.pdf')]))
            ->assertCreated()
            ->assertJsonPath('guides.0.audience', 'dekan_kaprodi')
            ->assertJsonPath('guides.0.attachments.0.fileName', 'awal.pdf');
        $id = $created->json('guides.0.id');
        $firstPath = DB::table('guide_attachments')->value('file_url');

        $this->submit('PUT', "/{$id}", $this->payload(['file' => $this->pdf('baru.pdf'), 'remove_attachments' => [DB::table('guide_attachments')->value('id')]]))
            ->assertOk()
            ->assertJsonCount(1, 'guides.0.attachments')
            ->assertJsonPath('guides.0.attachments.0.fileName', 'baru.pdf');
        Storage::disk('local')->assertMissing($firstPath);

        // Menyimpan tanpa menyentuh lampiran tidak boleh menghapusnya.
        $this->submit('PUT', "/{$id}", $this->payload(['title' => 'Judul Baru']))
            ->assertOk()
            ->assertJsonPath('guides.0.title', 'Judul Baru')
            ->assertJsonPath('guides.0.attachments.0.fileName', 'baru.pdf');

        $secondPath = DB::table('guide_attachments')->value('file_url');
        $this->submit('PUT', "/{$id}", $this->payload(['remove_attachments' => [DB::table('guide_attachments')->value('id')]]))
            ->assertOk()
            ->assertJsonCount(0, 'guides.0.attachments');
        Storage::disk('local')->assertMissing($secondPath);
    }

    public function test_guide_input_is_validated(): void
    {
        $this->as('admin');

        $this->submit('POST', '', $this->payload([
            'audience' => 'mahasiswa',
            'summary' => '',
            'file' => UploadedFile::fake()->create('naskah.docx', 10, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ]))->assertUnprocessable()->assertJsonValidationErrors(['audience', 'summary', 'file']);

        $this->assertDatabaseCount('guides', 0);
    }

    public function test_removing_attachments_never_touches_another_guide(): void
    {
        $other = $this->guideWithPdf([]);
        $id = DB::table('guides')->insertGetId(['title' => 'Lain', 'content' => '1. Langkah.', 'updated_at' => now()]);

        $this->as('admin')->submit('PUT', "/{$id}", $this->payload(['remove_attachments' => [$other]]))->assertOk();

        $this->assertDatabaseHas('guide_attachments', ['id' => $other]);
    }

    public function test_archiving_twice_does_not_reactivate_the_guide(): void
    {
        $id = DB::table('guides')->insertGetId(['title' => 'Panduan', 'content' => '1. Langkah.', 'status' => 'Active', 'updated_at' => now()]);
        $this->as('admin');

        foreach (['Archived', 'Archived', 'Active'] as $status) {
            $this->patchJson("/admin/panduan-sop/guides/{$id}/status", ['status' => $status])
                ->assertOk()
                ->assertJsonPath('guides.0.status', $status);
        }
    }

    public function test_default_guides_do_not_return_after_admin_deletes_them_all(): void
    {
        $service = app(GuideService::class);
        $this->as('admin');
        foreach ($service->listGuides(true) as $guide) {
            $this->deleteJson("/admin/panduan-sop/guides/{$guide['id']}")->assertOk();
        }

        $this->assertSame([], $service->listGuides(true));
        $this->assertSame([], Storage::disk('local')->allFiles('guides'));
    }

    public function test_browser_cannot_switch_the_page_to_the_admin_role(): void
    {
        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::test(PanduanSopLivewire::class, ['role' => 'user', 'title' => 'Panduan & SOP'])->set('role', 'admin');
    }

    private function as(string $demoUser): static
    {
        return $this->withSession(['ksdas_demo_user' => $demoUser]);
    }

    /** Sama seperti frontend: multipart POST dengan _method. */
    private function submit(string $method, string $path, array $data)
    {
        return $this->post("/admin/panduan-sop/guides{$path}", [...$data, '_method' => $method], ['Accept' => 'application/json']);
    }

    private function payload(array $overrides = []): array
    {
        return [
            'title' => 'Panduan Monitoring PKS',
            'audience' => 'dekan_kaprodi',
            'summary' => 'Langkah memantau masa berlaku PKS.',
            'content' => "1. Buka menu PKS.\n2. Periksa masa berlaku.",
            ...$overrides,
        ];
    }

    private function pdf(string $name): UploadedFile
    {
        return UploadedFile::fake()->create($name, 12, 'application/pdf');
    }

    private function guideWithPdf(array $overrides): int
    {
        $guideId = DB::table('guides')->insertGetId([
            'title' => 'Panduan', 'content' => '1. Langkah.', 'updated_at' => now(), ...$overrides,
        ]);
        Storage::disk('local')->put("guides/{$guideId}.pdf", '%PDF-1.4');

        return DB::table('guide_attachments')->insertGetId([
            'guide_id' => $guideId, 'file_name' => 'lampiran.pdf', 'file_url' => "guides/{$guideId}.pdf",
        ]);
    }
}
