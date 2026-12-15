<?php

namespace Tests\Feature\ModulC;

use App\Livewire\Ksdas\ModulC\BenefitEvidenceLivewire;
use App\Livewire\Ksdas\ModulC\NaskahCommentLivewire;
use App\Models\BenefitModel;
use App\Models\CommentModel;
use App\Models\EvidenceFileModel;
use App\Services\ModulC\AmiService;
use App\Services\ModulC\BenefitEvidenceService;
use App\Services\ModulC\NaskahCommentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Testing\File as TestingFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\AssertionFailedError;
use Tests\Feature\ModulC\Concerns\BuatDataNaskah;
use Tests\Feature\ModulC\Concerns\LoginUji;
use Tests\TestCase;
use Throwable;

/**
 * Integration test tambahan QA Sprint 4 (celah di luar test developer).
 *
 *   IT-01..IT-04 : US-2.15 upload/unduh PDF & hapus bukti manfaat
 *   IT-05..IT-07 : US-2.13 / US-1.1 ekspor & impor Excel
 *   IT-08        : US-5.4 fieldset komentar (batas panjang)
 *   BUG-04       : target Indikator 5 harus > 0% (SRS 3.2.16)
 */
class QaSprint4IntegrationTest extends TestCase
{
    use BuatDataNaskah;
    use LoginUji;
    use RefreshDatabase;

    /** Isi minimal berkas PDF yang sah. */
    private const PDF_BYTES = "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n";

    /** Isi berkas PNG 1x1 piksel. */
    private const PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    private int $ia;

    private string $if;

    private string $si;

    private int $tahun;

    protected function setUp(): void
    {
        parent::setUp();
        $this->kosongkanTahunAkademik();
        Storage::fake(BenefitEvidenceService::DISK);

        $faculty = (string) Str::uuid();
        DB::table('faculties')->insert(['id' => $faculty, 'name' => 'FITE']);
        $this->if = $this->prodi('S1-IF', 'S1 Informatika', $faculty);
        $this->si = $this->prodi('S1-SI', 'S1 Sistem Informasi', $faculty);
        $this->tahun = DB::table('academic_years')->insertGetId(['name' => '2025/2026', 'start_date' => '2025-08-01', 'end_date' => '2026-07-31']);

        $mitra = $this->mitraUji('Mitra Uji', 'Nasional');
        $this->ia = $this->naskahUji(['jenis' => 'IA', 'judul' => 'IA uji', 'mitra_id' => $mitra, 'tgl_mulai' => '2025-02-01']);
        DB::table('naskah_prodi')->insert(['naskah_id' => $this->ia, 'prodi_id' => $this->if]);
    }

    private function prodi(string $kode, string $name, string $faculty): string
    {
        $id = (string) Str::uuid();
        DB::table('prodi')->insert(['id' => $id, 'faculty_id' => $faculty, 'name' => $name, 'kode' => $kode, 'jenjang' => 'S1']);

        return $id;
    }

    private function user(string $role, ?string $prodiId = null): string
    {
        $id = (string) Str::uuid();
        DB::table('users')->insert(['id' => $id, 'email' => "{$role}-{$id}@uji.test", 'password_hash' => 'x', 'is_active' => true,
            'role_id' => DB::table('roles')->where('name', $role)->value('id'), 'prodi_id' => $prodiId]);

        return $id;
    }

    /** Membuat entri bukti manfaat (dengan PDF bila diberikan) lewat komponen Admin. */
    private function benefitWithReport(?UploadedFile $pdf = null): array
    {
        $component = Livewire::test(BenefitEvidenceLivewire::class, ['role' => 'admin', 'title' => 'Bukti Manfaat']);
        if ($pdf) {
            $component->set('laporanPdf', $pdf);
        }
        $component->call('simpan', [
            'documentId' => $this->ia, 'date' => '2026-03-10', 'type' => 'MAGANG',
            'description' => 'Lima mahasiswa magang.', 'link' => 'https://example.com/bukti',
        ]);

        return $component->effects['returns'][0];
    }

    private function realPdf(string $name = 'laporan.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, self::PDF_BYTES);
    }

    /**
     * File uji yang tipe MIME-nya dibaca dari ISI file (finfo), bukan dari ekstensi.
     * UploadedFile::fake() biasa menebak dari nama, padahal di produksi Livewire
     * memeriksa isi (TemporaryUploadedFile::detectMimeTypeFromContents).
     */
    private function diskFile(string $name, string $contents): UploadedFile
    {
        $handle = tmpfile();
        fwrite($handle, $contents);

        return new class($name, $handle) extends TestingFile
        {
            public function getMimeType(): string
            {
                rewind($this->tempFile);

                return (new \finfo(FILEINFO_MIME_TYPE))->buffer(stream_get_contents($this->tempFile)) ?: 'application/octet-stream';
            }
        };
    }

    // ================================================================ US-2.15

    /** IT-01: PDF asli diterima, PNG yang diganti ekstensinya menjadi .pdf ditolak. */
    public function test_it01_validasi_pdf_berdasarkan_isi_file_bukan_ekstensi(): void
    {
        $asli = $this->benefitWithReport($this->diskFile('asli.pdf', self::PDF_BYTES));
        $this->assertTrue($asli['ok'], 'PDF asli harus diterima');

        $palsu = $this->benefitWithReport($this->diskFile('palsu.pdf', base64_decode(self::PNG_BASE64)));
        $this->assertFalse($palsu['ok'], 'PNG yang diberi nama .pdf harus ditolak');
        $this->assertSame(['report' => 'Laporan harus berupa file PDF.'], $palsu['errors']);
        $this->assertSame(1, BenefitModel::count());
    }

    /** IT-02: unduhan yang tidak sah selalu 404, bukan error server atau file lain. */
    public function test_it02_unduh_laporan_tidak_sah_menghasilkan_404(): void
    {
        $entry = $this->benefitWithReport($this->realPdf())['entry'];
        $tautan = EvidenceFileModel::where('is_tautan', true)->sole();
        $this->loginAdminUji();

        $this->get(route('modul-c.laporan.unduh', $tautan->id))->assertNotFound();          // ID milik link, bukan PDF
        $this->get(route('modul-c.laporan.unduh', (string) Str::uuid()))->assertNotFound(); // ID tidak ada
        $this->get('/modul-c/laporan/bukan-uuid/unduh')->assertNotFound();                  // format ID salah
        $this->get('/modul-c/laporan/..%2F..%2F.env/unduh')->assertNotFound();               // path traversal

        $report = EvidenceFileModel::findOrFail($entry['report']['id']);
        Storage::disk(BenefitEvidenceService::DISK)->delete($report->file_url);
        $this->get($entry['report']['url'])->assertNotFound();                               // file hilang dari disk
    }

    /** IT-03: isi dan header unduhan sama dengan file yang diunggah. */
    public function test_it03_unduhan_berisi_file_asli_dengan_header_pdf(): void
    {
        $entry = $this->benefitWithReport($this->realPdf('Laporan Magang 2026.pdf'))['entry'];
        $this->loginAdminUji();

        $response = $this->get($entry['report']['url']);

        $response->assertOk()->assertDownload('Laporan Magang 2026.pdf');
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertSame(self::PDF_BYTES, $response->streamedContent());
        $this->assertSame(strlen(self::PDF_BYTES), $entry['report']['size']);
    }

<<<<<<< HEAD
    /** IT-04: menghapus naskah (Draft) ikut menghapus entri manfaat dan baris buktinya (cascade). */
=======
    /**
     * IT-04: menghapus naskah Draft lewat endpoint Modul B ikut menghapus entri manfaat, baris buktinya
     * (cascade), dan file PDF laporannya di disk (B-06: sebelumnya file yatim tertinggal).
     */
>>>>>>> 46c33bb7f5956b935d7acd72dd943f1000b2dbc0
    public function test_it04_hapus_naskah_ikut_menghapus_bukti_manfaat(): void
    {
        $entry = $this->benefitWithReport($this->realPdf())['entry'];
        $path = EvidenceFileModel::findOrFail($entry['report']['id'])->file_url;
<<<<<<< HEAD

        DB::table('naskah')->where('id', $this->ia)->update(['status' => 'Draft']);
        DB::table('naskah')->where('id', $this->ia)->delete();

        $this->assertSame(0, BenefitModel::count());
        $this->assertSame(0, EvidenceFileModel::count());
        // Catatan QA (B-06): file PDF tidak ikut terhapus dari disk karena cascade hanya di database.
        $this->addToAssertionCount(1);
        if (Storage::disk(BenefitEvidenceService::DISK)->exists($path)) {
            fwrite(STDERR, "\n[QA B-06] File PDF yatim tertinggal setelah naskah dihapus: {$path}\n");
        }
=======
        Storage::disk(BenefitEvidenceService::DISK)->assertExists($path);

        DB::table('naskah')->where('id', $this->ia)->update(['status' => 'Draft']);
        config(['ksdas.demo_login' => true]);
        $this->withSession(['ksdas_demo_user' => 'admin'])
            ->deleteJson("/api/modul-b/naskah/{$this->ia}")
            ->assertOk();

        $this->assertDatabaseMissing('naskah', ['id' => $this->ia]);
        $this->assertSame(0, BenefitModel::count());
        $this->assertSame(0, EvidenceFileModel::count());
        Storage::disk(BenefitEvidenceService::DISK)->assertMissing($path);
>>>>>>> 46c33bb7f5956b935d7acd72dd943f1000b2dbc0
    }

    // ================================================================ US-2.13 / US-1.1

    /** IT-05: ekspor tanpa hasil tetap berisi header dan keterangan "Tidak ada data" (SRS 3.2.10). */
    public function test_it05_ekspor_tanpa_hasil_berisi_header_dan_keterangan_tidak_ada_data(): void
    {
        $this->loginAdminUji();
        $response = $this->get('/modul-c/ekspor/naskah?jenis=LoI')->assertOk();
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($path, $response->streamedContent());
        $rows = IOFactory::load($path)->getSheetByName('Daftar Naskah')->toArray(null, false, false, false);
        @unlink($path);

        $this->assertSame('Judul', $rows[0][3]);
        $this->assertSame(0, DB::table('export_logs')->value('row_count'));
        $this->assertStringContainsString('Tidak ada data', implode(' ', array_map('strval', array_merge(...array_slice($rows, 1)))),
            'SRS 3.2.10: berkas tanpa data harus berisi keterangan "Tidak ada data"');
    }

    /** IT-06: impor gagal di tengah jalan dibatalkan seluruhnya, data lama tetap utuh. */
    public function test_it06_impor_gagal_di_tengah_dibatalkan_seluruhnya(): void
    {
        $service = app(AmiService::class);
        $row = fn (string $kode, string $prodiId, int $yearId, int $intl) => [
            'kodeProdi' => $kode, 'prodiId' => $prodiId, 'academicYearId' => $yearId,
            'values' => $service->calculate([
                'kerjasama_internasional' => $intl, 'kerjasama_nasional' => 6, 'kerjasama_lokal' => 2,
                'mitra_mbkm' => 2, 'total_mitra' => 10, 'kerjasama_ts' => 5, 'kerjasama_ts_lalu' => 4,
                'mou_ditindaklanjuti' => 1, 'total_mou' => 2,
            ]),
        ];
        $service->import(['rows' => [$row('S1-IF', $this->if, $this->tahun, 3)]], null);
        $before = DB::table('ami_results')->orderBy('indicator_id')->pluck('value', 'indicator_id')->all();

        try {
            // Baris 1 sah (menimpa S1-IF), baris 2 merujuk tahun akademik yang tidak ada (FK gagal).
            $service->import(['rows' => [$row('S1-IF', $this->if, $this->tahun, 9), $row('S1-SI', $this->si, 999999, 1)]], null);
            $this->fail('Impor dengan baris rusak seharusnya gagal.');
        } catch (Throwable $e) {
            $this->assertNotInstanceOf(AssertionFailedError::class, $e);
        }

        $this->assertSame($before, DB::table('ami_results')->orderBy('indicator_id')->pluck('value', 'indicator_id')->all());
        $this->assertSame(0, DB::table('ami_results')->where('prodi_id', $this->si)->count());
    }

    /** IT-07: kaprodi yang belum terhubung ke prodi tidak bisa mengekspor apa pun. */
    public function test_it07_kaprodi_tanpa_prodi_ditolak_saat_ekspor(): void
    {
        $this->loginUji($this->user('kaprodi'));

        $this->get('/modul-c/ekspor/naskah')->assertForbidden();
        $this->get('/modul-c/ekspor/ami')->assertForbidden();
        $this->assertSame(0, DB::table('export_logs')->count());
    }

    // ================================================================ US-5.4

    /** IT-08: batas 2000 karakter dihitung per karakter (bukan byte), juga saat mengubah. */
    public function test_it08_batas_panjang_komentar_saat_kirim_dan_ubah(): void
    {
        $dosen = $this->user('dosen');
        $as = fn () => Livewire::test(NaskahCommentLivewire::class, [
            'role' => 'user', 'title' => 'Detail Naskah', 'naskahId' => $this->ia, 'actingUserId' => $dosen,
        ]);
        $max = NaskahCommentService::MAX_LENGTH;

        $as()->call('kirim', str_repeat('a', $max))->assertReturned(fn ($r) => $r['ok'] === true);
        $as()->call('kirim', str_repeat('é', $max))->assertReturned(fn ($r) => $r['ok'] === true);
        $as()->call('kirim', '  '.str_repeat('b', $max).'  ')->assertReturned(fn ($r) => $r['ok'] === true); // spasi tepi dipangkas
        $this->assertSame(3, CommentModel::count());

        $comment = CommentModel::orderBy('created_at')->first();
        $as()->call('ubah', $comment->id, str_repeat('c', $max + 1))
            ->assertReturned(fn ($r) => $r['ok'] === false && $r['errors'] === ['content' => 'Komentar maksimal 2000 karakter.']);
        $this->assertSame(str_repeat('a', $max), $comment->refresh()->content);
    }

    // ================================================================ BUG-04

    /** SRS 3.2.16: Indikator 5 tercapai bila tren kerja sama aktif > 0%. Tren 0% (stagnan) belum tercapai. */
    public function test_bug04_tren_nol_persen_belum_tercapai(): void
    {
        $values = app(AmiService::class)->calculate([
            'kerjasama_internasional' => 2, 'kerjasama_nasional' => 6, 'kerjasama_lokal' => 2,
            'mitra_mbkm' => 2, 'total_mitra' => 10, 'kerjasama_ts' => 10, 'kerjasama_ts_lalu' => 10,
            'mou_ditindaklanjuti' => 1, 'total_mou' => 2,
        ]);

        $this->assertSame(0.0, $values['IND-5']['value']);
        $this->assertFalse($values['IND-5']['tercapai'], 'Tren 0% tidak memenuhi target "> 0%" pada SRS 3.2.16');
    }
}
