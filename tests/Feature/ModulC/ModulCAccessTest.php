<?php

namespace Tests\Feature\ModulC;

use App\Livewire\Ksdas\ModulC\AmiAnalysisLivewire;
use App\Livewire\Ksdas\ModulC\AmiImportLivewire;
use App\Livewire\Ksdas\ModulC\BenefitEvidenceLivewire;
use App\Models\BenefitModel;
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

        // Percobaan non-admin tercatat di audit log (N11).
        $logs = DB::table('audit_logs')->where('action', 'ACCESS_DENIED')->where('entity_affected', 'benefits')->get();
        $this->assertEqualsCanonicalizing([['simpan', '-'], ['ubah', $benefit->id], ['hapus', $benefit->id]],
            $logs->map(fn ($log) => [json_decode($log->new_value, true)['action'], $log->entity_id])->all());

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

        // Batas per peran dari ProdiScope, sama dengan halaman Analisis (N22): IA ini milik prodi S1-IF (FITE).
        [$fite, $fti] = [$this->fakultas('FITE'), $this->fakultas('FTI')];
        [$if, $si, $mr] = [$this->prodi('S1-IF', $fite), $this->prodi('S1-SI', $fite), $this->prodi('S1-MR', $fti)];
        DB::table('naskah_prodi')->insert(['naskah_id' => $this->ia, 'prodi_id' => $if]);

        $this->get($url)->assertForbidden();   // tidak tercatat di tabel users
        $log = DB::table('audit_logs')->where('action', 'ACCESS_DENIED')->where('entity_affected', 'evidence_files')->sole();
        $this->assertSame([$report->id, 'unduh laporan'], [$log->entity_id, json_decode($log->new_value, true)['action']]);
        foreach ([
            ['kaprodi', ['prodi_id' => $if], true],
            ['kaprodi', ['prodi_id' => $si], false],
            ['kaprodi', ['prodi_id' => $mr], false],
            ['kaprodi', [], false],
            ['dekan', ['faculty_id' => $fite], true],
            ['dekan', ['faculty_id' => $fti], false],
            ['dosen', ['prodi_id' => $if], false],   // akun tanpa jabatan
            ['wr', [], true],   // pejabat: Rektor, WR1, WR2
        ] as [$role, $user, $allowed]) {
            DB::table('roles')->insertOrIgnore(['name' => $role]);
            $id = (string) Str::uuid();
            DB::table('users')->insert(['id' => $id, 'email' => "{$id}@uji.test", 'password_hash' => 'x', 'is_active' => true,
                'role_id' => DB::table('roles')->where('name', $role)->value('id'), ...$user]);
            $this->loginUji($id);
            $response = $this->get($url);
            $allowed ? $response->assertOk()->assertDownload('uji.pdf') : $response->assertForbidden();

            DB::table('users')->where('id', $id)->update(['is_active' => false]);
            $this->get($url)->assertForbidden();   // akun dinonaktifkan (H7)
        }

        // Naskah tanpa prodi hanya untuk yang tidak dibatasi.
        DB::table('naskah_prodi')->where('naskah_id', $this->ia)->delete();
        DB::table('users')->update(['is_active' => true]);
        foreach (['wr' => true, 'dekan' => false, 'kaprodi' => false] as $role => $allowed) {
            $this->loginUji(DB::table('users')->where('role_id', DB::table('roles')->where('name', $role)->value('id'))->value('id'));
            $allowed ? $this->get($url)->assertOk() : $this->get($url)->assertForbidden();
        }

        $this->loginAdminUji();
        $this->get($url)->assertOk()->assertDownload('uji.pdf');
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
