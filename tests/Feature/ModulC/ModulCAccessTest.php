<?php

namespace Tests\Feature\ModulC;

use App\Livewire\Ksdas\ModulC\AmiAnalysisLivewire;
use App\Livewire\Ksdas\ModulC\AmiImportLivewire;
use App\Livewire\Ksdas\ModulC\BenefitEvidenceLivewire;
use App\Models\BenefitModel;
use App\Services\DocumentModuleAService;
use App\Services\ModulC\BenefitEvidenceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use ReflectionClass;
use ReflectionMethod;
use Tests\Feature\ModulC\Concerns\BuatDataNaskah;
use Tests\Feature\ModulC\Concerns\LoginUji;
use Tests\TestCase;

/**
 * S5-04: hak akses SPMI/AMI & bukti kegiatan — Admin mengelola, User hanya membaca.
 */
class ModulCAccessTest extends TestCase
{
    use BuatDataNaskah;
    use LoginUji;
    use RefreshDatabase;

    private int $ia;

    private int $year;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-06-15');   // di dalam 2025/2026
        $this->kosongkanTahunAkademik();
        Storage::fake(BenefitEvidenceService::DISK);

        $mitra = $this->mitraUji('Mitra Uji', 'Nasional');
        $this->ia = $this->naskahUji(['jenis' => 'IA', 'judul' => 'IA uji', 'mitra_id' => $mitra, 'tgl_mulai' => '2025-09-01']);
        $this->year = DB::table('academic_years')->insertGetId(['name' => '2025/2026', 'start_date' => '2025-08-01', 'end_date' => '2026-07-31']);
    }

    private function mountAs(string $class, string $role)
    {
        return Livewire::test($class, ['role' => $role, 'title' => 'Uji']);
    }

    private function props($component): array
    {
        return json_decode(html_entity_decode(Str::betweenFirst($component->html(), 'data-props="', '"')), true);
    }

    public function test_user_tidak_bisa_mengubah_bukti_kegiatan(): void
    {
        $benefit = BenefitModel::create(['naskah_id' => $this->ia, 'benefit_type' => 'MAGANG', 'description' => 'Asli', 'tanggal_manfaat' => '2025-10-01']);
        $forbidden = fn ($result) => $result['ok'] === false && $result['message'] === 'Hanya admin yang dapat mengubah bukti manfaat.';
        $input = ['documentId' => $this->ia, 'date' => '2025-10-02', 'type' => 'RISET', 'description' => 'Diubah', 'link' => ''];

        $user = $this->mountAs(BenefitEvidenceLivewire::class, 'user');
        $this->assertFalse($this->props($user)['canEdit']);
        $user->set('laporanPdf', UploadedFile::fake()->create('lap.pdf', 50, 'application/pdf'))->call('simpan', $input)->assertReturned($forbidden);
        $user->call('ubah', $benefit->id, $input)->assertReturned($forbidden);
        $user->call('hapus', $benefit->id)->assertReturned($forbidden);

        $this->assertSame('Asli', $benefit->refresh()->description);
        $this->assertSame(1, BenefitModel::count());
        $this->assertEmpty(Storage::disk(BenefitEvidenceService::DISK)->allFiles(BenefitEvidenceService::REPORT_DIRECTORY));
        $this->assertTrue($this->props($this->mountAs(BenefitEvidenceLivewire::class, 'admin'))['canEdit']);
    }

    public function test_user_tidak_bisa_mengimpor_atau_menghitung_ami(): void
    {
        $user = $this->mountAs(AmiImportLivewire::class, 'user');
        $this->assertFalse($this->props($user)['canImport']);

        $user->call('periksa')->assertReturned(['ok' => false, 'message' => 'Hanya admin yang dapat mengimpor data AMI.']);
        $user->call('simpan')->assertReturned(['ok' => false, 'message' => 'Hanya admin yang dapat mengimpor data AMI.']);
        $user->call('hitung', $this->year)->assertReturned(['ok' => false, 'message' => 'Hanya admin yang dapat menghitung data AMI.']);
        $this->assertSame(0, DB::table('ami_results')->count());

        $this->mountAs(AmiImportLivewire::class, 'admin')->call('hitung', $this->year)->assertReturned(fn ($result) => $result['ok'] === true);
        $this->assertGreaterThan(0, DB::table('ami_results')->count());
    }

    public function test_halaman_analisis_ami_hanya_baca(): void
    {
        // Komponen analisis tidak punya aksi yang menulis data: hanya muat, bukti & muatCarryover.
        $actions = array_map(fn (ReflectionMethod $method) => $method->getName(), array_filter(
            (new ReflectionClass(AmiAnalysisLivewire::class))->getMethods(ReflectionMethod::IS_PUBLIC),
            fn (ReflectionMethod $method) => $method->class === AmiAnalysisLivewire::class,
        ));
        $this->assertEqualsCanonicalizing(['muat', 'bukti', 'muatCarryover'], $actions);

        $this->mountAs(AmiAnalysisLivewire::class, 'admin')->call('muat', 'INSTITUSI', $this->year)
            ->assertReturned(fn ($result) => $result['ok'] === true);
    }

    public function test_user_tetap_bisa_membaca_dan_mengunduh(): void
    {
        $this->loginUserUji();
        $this->get('/bukti-manfaat')->assertOk();
        $this->get('/komentar-naskah?naskah='.$this->ia)->assertOk();
        $this->get('/analisis')->assertOk();
        // Login ini tidak ada di tabel users: halaman terbuka, tetapi datanya tidak bisa diekspor (H7).
        $this->get('/modul-c/ekspor/naskah')->assertStatus(403);
        $this->get('/modul-c/ekspor/ami')->assertStatus(403);
        $this->get('/modul-c/ami/template')->assertOk();

        $benefit = BenefitModel::create(['naskah_id' => $this->ia, 'benefit_type' => 'MAGANG', 'description' => 'Ada PDF', 'tanggal_manfaat' => '2025-10-01']);
        Storage::disk(BenefitEvidenceService::DISK)->put('modul-c/laporan-tindak-lanjut/uji.pdf', '%PDF-1.4');
        $report = $benefit->evidenceFiles()->create(['file_name' => 'uji.pdf', 'file_url' => 'modul-c/laporan-tindak-lanjut/uji.pdf',
            'jenis_bukti' => 'LAPORAN_TINDAK_LANJUT', 'is_tautan' => false, 'mime_type' => 'application/pdf']);
        $url = route('modul-c.laporan.unduh', $report->id);

        // Batas prodi saat mengunduh dokumen, aturan sama dengan Modul A: IA ini milik prodi S1-IF (FITE).
        [$fite, $fti] = [$this->fakultas('FITE'), $this->fakultas('FTI')];
        [$if, $si, $mr] = [$this->prodi('S1-IF', $fite), $this->prodi('S1-SI', $fite), $this->prodi('S1-MR', $fti)];
        DB::table('naskah_prodi')->insert(['naskah_id' => $this->ia, 'prodi_id' => $if]);

        $this->get($url)->assertForbidden();   // tanpa peran
        foreach ([
            [['peran' => 'kaprodi', 'prodi_id' => $if], true],
            [['peran' => 'kaprodi', 'prodi_id' => $si], false],
            [['peran' => 'kaprodi', 'prodi_id' => $mr], false],
            [['peran' => 'dekan', 'faculty_id' => $fite], true],
            [['peran' => 'dekan', 'faculty_id' => $fti], false],
            [['peran' => 'pejabat'], true],
        ] as [$user, $allowed]) {
            $id = (string) Str::uuid();
            DB::table('users')->insert(['id' => $id, 'email' => "{$id}@uji.test", 'password_hash' => 'x', 'is_active' => true, ...$user]);
            $this->loginUji($id);
            $response = $this->get($url);
            $allowed ? $response->assertOk()->assertDownload('uji.pdf') : $response->assertForbidden();

            DB::table('users')->where('id', $id)->update(['is_active' => false]);
            $this->get($url)->assertForbidden();   // akun dinonaktifkan (H7)
        }

        $this->loginAdminUji();
        $this->get($url)->assertOk()->assertDownload('uji.pdf');
    }

    /** Aturan unduh Modul A membaca status naskah: tanpa status, naskah dianggap Draft dan semua non-admin ditolak. */
    public function test_unduh_laporan_mengirim_status_naskah_ke_aturan_modul_a(): void
    {
        Storage::disk(BenefitEvidenceService::DISK)->put('modul-c/laporan-tindak-lanjut/uji.pdf', '%PDF-1.4');
        $benefit = BenefitModel::create(['naskah_id' => $this->ia, 'benefit_type' => 'MAGANG', 'description' => 'Ada PDF', 'tanggal_manfaat' => '2025-10-01']);
        $report = $benefit->evidenceFiles()->create(['file_name' => 'uji.pdf', 'file_url' => 'modul-c/laporan-tindak-lanjut/uji.pdf',
            'jenis_bukti' => 'LAPORAN_TINDAK_LANJUT', 'is_tautan' => false, 'mime_type' => 'application/pdf']);
        $status = DB::table('naskah')->where('id', $this->ia)->value('status');
        $this->assertNotNull($status);

        $this->mock(DocumentModuleAService::class)->shouldReceive('canDownload')->once()
            ->withArgs(fn (object $doc, string $format) => $doc->id === $this->ia && $doc->type === 'IA' && $doc->status === $status && $format === 'pdf')
            ->andReturn(true);

        $this->loginUserUji();
        $this->get(route('modul-c.laporan.unduh', $report->id))->assertOk()->assertDownload('uji.pdf');
    }

    private function fakultas(string $name): string
    {
        $id = (string) Str::uuid();
        DB::table('faculties')->insert(['id' => $id, 'name' => $name]);

        return $id;
    }

    private function prodi(string $kode, string $facultyId): string
    {
        $id = (string) Str::uuid();
        DB::table('prodi')->insert(['id' => $id, 'faculty_id' => $facultyId, 'name' => $kode, 'kode' => $kode]);

        return $id;
    }
}
