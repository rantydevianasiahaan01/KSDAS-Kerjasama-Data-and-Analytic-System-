<?php

namespace Tests\Feature\ModulC;

use App\Livewire\Ksdas\ModulC\DiktiReportLivewire;
use App\Models\BenefitModel;
use App\Services\ModulC\DiktiReportGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\Feature\ModulC\Concerns\BuatDataNaskah;
use Tests\Feature\ModulC\Concerns\LoginUji;
use Tests\TestCase;

/**
 * S5-05: generator laporan format akreditasi Dikti per prodi (LKPS Tabel 1),
 * penanda "Data belum lengkap", arsip laporan, dan log ekspor.
 *
 * TS = 2025/2026, periode TS-2 s.d. TS = 2023-08-01 s.d. 2026-07-31.
 *
 * Tabel naskah Modul B (09/12): naskah terbit wajib bernomor, jadi kolom "Bukti" selalu terisi nomor naskah;
 * status "ditolak" diganti Draft; IA berinduk PKS (PKS perantara tanpa prodi, tidak masuk laporan).
 */
class DiktiReportTest extends TestCase
{
    use BuatDataNaskah;
    use LoginUji;
    use RefreshDatabase;

    private string $if;

    private string $si;

    private int $ts;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-06-15');   // di dalam 2025/2026
        $this->kosongkanTahunAkademik();
        // Unduhan laporan wajib login; bawaan tes = admin (tidak tercatat di tabel users).
        $this->loginAdminUji();

        $faculty = (string) Str::uuid();
        DB::table('faculties')->insert(['id' => $faculty, 'name' => 'FITE']);
        $this->if = $this->prodi('S1-IF', 'S1 Informatika', $faculty);
        $this->si = $this->prodi('S1-SI', 'S1 Sistem Informasi', $faculty);
        DB::table('academic_years')->insert(['name' => '2023/2024', 'start_date' => '2023-08-01', 'end_date' => '2024-07-31']);
        $this->ts = DB::table('academic_years')->insertGetId(['name' => '2025/2026', 'start_date' => '2025-08-01', 'end_date' => '2026-07-31']);

        $a = $this->mitraUji('PT A', 'Nasional');
        $b = $this->mitraUji('Univ B', 'Internasional');
        $c = $this->mitraUji('CV C');

        $mou = $this->naskah('MoU', 'MoU Kurikulum Bersama', $a, '2024-01-10', '2027-01-10', [$this->if], ['Pendidikan', 'Penelitian'], number: '001/MOU/2024');
        $pks = $this->naskah('PKS', 'PKS Kurikulum Bersama', $a, '2024-06-01', '2026-06-01', [], [], parent: $mou);
        $ia = $this->naskah('IA', 'IA Magang Mahasiswa', $a, '2025-02-01', '2026-02-01', [$this->if], ['Pendidikan'], parent: $pks, number: '005/IA/2025');
        BenefitModel::create(['naskah_id' => $ia, 'benefit_type' => 'MAGANG', 'description' => 'Lima mahasiswa magang', 'tanggal_manfaat' => '2025-06-01'])
            ->evidenceFiles()->create(['file_name' => 'Tautan', 'file_url' => 'https://example.com/magang.pdf', 'jenis_bukti' => 'BUKTI_PENDUKUNG', 'is_tautan' => true]);
        $this->naskah('PKS', 'PKS Tanpa Data', $c, '2025-03-01', null, [$this->if], []);
        $this->naskah('PKS', 'PKS Draft', $a, '2025-03-01', '2026-03-01', [$this->if], ['Pendidikan'], status: 'Draft');
        $this->naskah('MoU', 'MoU Lama', $a, '2020-01-01', '2022-12-31', [$this->if], ['Pendidikan']);

        $complete = $this->naskah('MoU', 'MoU Riset Univ B', $b, '2025-09-01', '2028-09-01', [$this->si], ['Penelitian'], number: '010/MOU/2025');
        BenefitModel::create(['naskah_id' => $complete, 'benefit_type' => 'RISET', 'description' => 'Riset bersama', 'tanggal_manfaat' => '2025-10-01']);
    }

    private function prodi(string $kode, string $name, string $faculty): string
    {
        $id = (string) Str::uuid();
        DB::table('prodi')->insert(['id' => $id, 'faculty_id' => $faculty, 'name' => $name, 'kode' => $kode]);

        return $id;
    }

    private function naskah(string $jenis, string $judul, int $mitra, string $mulai, ?string $berakhir, array $prodi, array $tridharma,
        ?int $parent = null, ?string $number = null, string $status = 'Aktif'): int
    {
        $id = $this->naskahUji(['jenis' => $jenis, 'judul' => $judul, 'mitra_id' => $mitra, 'tgl_mulai' => $mulai,
            'tgl_berakhir' => $berakhir, 'induk_id' => $parent, 'status' => $status, 'tridharma' => $tridharma,
            ...($number !== null ? ['nomor_dokumen' => $number] : [])]);
        foreach ($prodi as $prodiId) {
            DB::table('naskah_prodi')->insert(['naskah_id' => $id, 'prodi_id' => $prodiId]);
        }

        return $id;
    }

    private function report(string $prodiId): array
    {
        return app(DiktiReportGenerator::class)->build($prodiId, $this->ts);
    }

    private function section(array $report, string $key): ?array
    {
        return collect($report['sections'])->firstWhere('key', $key);
    }

    private function workbook(TestResponse $response): Spreadsheet
    {
        $response->assertOk();
        $path = tempnam(sys_get_temp_dir(), 'dikti');
        file_put_contents($path, $response->streamedContent());

        return IOFactory::load($path);
    }

    public function test_format_lkps_per_bidang_tridharma(): void
    {
        $report = $this->report($this->if);

        $this->assertSame('TS-2 s.d. TS (2023/2024 s.d. 2025/2026)', $report['period']['label']);
        $this->assertSame(['pendidikan', 'penelitian', 'pengabdian', 'belum_dikategorikan'], array_column($report['sections'], 'key'));
        // Naskah Draft & yang berakhir sebelum TS-2 tidak dimuat; MoU dengan dua bidang muncul di keduanya.
        $this->assertSame(['MoU Kurikulum Bersama', 'IA Magang Mahasiswa'], array_column($this->section($report, 'pendidikan')['rows'], 'judul'));
        $this->assertSame(['MoU Kurikulum Bersama'], array_column($this->section($report, 'penelitian')['rows'], 'judul'));
        $this->assertSame([], $this->section($report, 'pengabdian')['rows']);
        $this->assertSame(3, $report['documentCount']);

        $mou = $this->section($report, 'pendidikan')['rows'][0];
        $this->assertEquals([
            'no' => 1, 'mitra' => 'PT A', 'tingkat' => 'Nasional', 'judul' => 'MoU Kurikulum Bersama',
            // Manfaat & bukti berasal dari IA turunannya (cucu: MoU -> PKS -> IA; bukti kegiatan ditempatkan di IA).
            'manfaat' => 'Lima mahasiswa magang',
            'waktu' => '10/01/2024 s.d. 10/01/2027 (3 tahun)',
            'bukti' => 'MoU No. 001/MOU/2024; https://example.com/magang.pdf',
            'tahunBerakhir' => '2027', 'missing' => [],
        ], array_intersect_key($mou, array_flip(['no', 'mitra', 'tingkat', 'judul', 'manfaat', 'waktu', 'bukti', 'tahunBerakhir', 'missing'])));
        $this->assertEquals(['Nasional' => 2, 'Internasional' => 0, 'Wilayah/Lokal' => 0], $this->section($report, 'pendidikan')['byTingkat']);

        // Baris IA sendiri juga memuat bukti kegiatannya.
        $ia = $this->section($report, 'pendidikan')['rows'][1];
        $this->assertSame(['Lima mahasiswa magang', 'IA No. 005/IA/2025; https://example.com/magang.pdf', []], [$ia['manfaat'], $ia['bukti'], $ia['missing']]);
    }

    public function test_isian_kosong_ditandai_data_belum_lengkap(): void
    {
        $report = $this->report($this->if);
        $row = $this->section($report, 'belum_dikategorikan')['rows'][0];

        $this->assertSame('PKS Tanpa Data', $row['judul']);
        // Bukti terisi nomor naskah (wajib untuk naskah terbit di Modul B).
        $this->assertSame(['tingkat', 'manfaat', 'waktu', 'tahunBerakhir', 'tridharma'], $row['missing']);
        $this->assertStringStartsWith('PKS No. ', $row['bukti']);
        foreach (['tingkat', 'manfaat', 'waktu', 'tahunBerakhir'] as $field) {
            $this->assertSame('Data belum lengkap', $row[$field]);
        }
        $this->assertFalse($report['isComplete']);
        $this->assertCount(5, $report['missingFields']);
        $this->assertSame(['section' => 'Kerja Sama Belum Dikategorikan Tridharma', 'no' => 1, 'naskah' => 'PKS Tanpa Data', 'field' => 'Kategori Tridharma'],
            $report['missingFields'][4]);

        $complete = $this->report($this->si);
        $this->assertTrue($complete['isComplete']);
        $this->assertNull($this->section($complete, 'belum_dikategorikan'));
    }

    public function test_unduh_excel_mengarsipkan_dan_mencatat_log(): void
    {
        $workbook = $this->workbook($this->get('/modul-c/laporan-dikti?prodi='.$this->if.'&tahun_akademik='.$this->ts));
        $sheet = $workbook->getSheetByName('Tabel 1 Kerja Sama');
        $rows = $sheet->toArray(null, false, false, false);

        $this->assertSame('S1-IF — S1 Informatika', $rows[1][1]);
        // Progres: 4 baris x 7 kolom + 1 kategori tridharma = 29 isian, 5 kosong -> 24 terisi.
        $this->assertSame('82% (24 dari 29 isian)', $rows[4][1]);
        $this->assertStringStartsWith('Data belum lengkap (5 isian)', $rows[5][1]);
        $this->assertContains('Tabel 1.c — Kerja Sama PkM', array_column($rows, 0));
        $this->assertContains('Tidak ada data', array_column($rows, 0));   // bidang tanpa kerja sama

        // Sel kosong diberi warna kuning.
        $cells = [];
        foreach ($sheet->toArray(null, false, false, true) as $rowNumber => $row) {
            foreach ($row as $column => $value) {
                if ($value === 'Data belum lengkap') {
                    $cells[] = $column.$rowNumber;
                }
            }
        }
        $this->assertCount(4, $cells);   // 4 isian kosong PKS Tanpa Data (kategori tridharma tidak punya kolom)
        foreach ($cells as $cell) {
            $this->assertSame('FFE600', $sheet->getStyle($cell)->getFill()->getStartColor()->getRGB());
        }
        $this->assertCount(6, $workbook->getSheetByName('Kelengkapan Data')->toArray());   // judul + 5 isian

        $archive = DB::table('accreditation_reports')->sole();
        $this->assertSame([$this->if, $this->ts, false, 5], [$archive->prodi_id, (int) $archive->academic_year_id, (bool) $archive->is_complete, count(json_decode($archive->missing_fields, true))]);

        $log = DB::table('export_logs')->sole();
        $this->assertSame(['LAPORAN_DIKTI', 4], [$log->export_type, $log->row_count]);   // 2 pendidikan + 1 penelitian + 1 belum dikategorikan
        $filters = json_decode($log->filters, true);
        // Admin uji tidak ada di tabel users, jadi identitas loginnya ikut di filters (M9).
        $this->assertArrayHasKey('login', $filters);
        unset($filters['login']);
        $this->assertEquals(['prodiId' => $this->if, 'academicYearId' => $this->ts, 'format' => 'xlsx', 'isComplete' => false, 'missing' => 5, 'reportId' => $archive->id], $filters);
    }

    public function test_laporan_lengkap_dan_parameter_wajib(): void
    {
        $workbook = $this->workbook($this->get('/modul-c/laporan-dikti?prodi='.$this->si.'&tahun_akademik='.$this->ts));
        $this->assertContains('Semua isian lengkap.', array_column($workbook->getSheetByName('Kelengkapan Data')->toArray(), 0));
        $this->assertTrue((bool) DB::table('accreditation_reports')->value('is_complete'));

        $this->get('/modul-c/laporan-dikti?tahun_akademik='.$this->ts)->assertStatus(422);
        $this->get('/modul-c/laporan-dikti?prodi='.$this->si)->assertStatus(422);
        $this->get('/modul-c/laporan-dikti?prodi='.Str::uuid().'&tahun_akademik='.$this->ts)->assertStatus(422);
    }

    public function test_unduh_pdf_dan_progres_penyusunan(): void
    {
        $report = $this->report($this->if);
        $this->assertSame(['filled' => 24, 'total' => 29, 'percent' => 82], $report['progress']);
        $this->assertSame(['filled' => 7, 'total' => 7, 'percent' => 100], $this->report($this->si)['progress']);

        $response = $this->get('/modul-c/laporan-dikti/pdf?prodi='.$this->if.'&tahun_akademik='.$this->ts);
        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertStringContainsString('laporan-dikti-s1-if-20252026.pdf', $response->headers->get('Content-Disposition'));

        $this->assertSame('pdf', json_decode(DB::table('export_logs')->value('filters'), true)['format']);
        $this->assertSame(1, DB::table('accreditation_reports')->count());
    }

    public function test_laporan_dikti_hanya_admin_dan_kaprodi(): void
    {
        $faculty = DB::table('prodi')->where('id', $this->if)->value('faculty_id');
        $user = function (string $role, ?string $prodi = null, ?string $facultyId = null) {
            $id = (string) Str::uuid();
            DB::table('users')->insert(['id' => $id, 'email' => "{$role}-{$id}@uji.test", 'password_hash' => 'x', 'is_active' => true,
                'role_id' => DB::table('roles')->where('name', $role)->value('id'), 'prodi_id' => $prodi, 'faculty_id' => $facultyId]);

            return $id;
        };
        $modal = fn (?string $userId, string $role = 'user') => Livewire::test(DiktiReportLivewire::class, ['role' => $role, 'title' => 'Laporan Dikti', 'actingUserId' => $userId]);
        $forbidden = ['ok' => false, 'status' => 403, 'message' => 'Laporan Dikti hanya dapat dibuat oleh Admin atau Kaprodi.'];

        foreach (['wr' => $user('wr'), 'dekan' => $user('dekan', facultyId: $faculty), 'dosen' => $user('dosen', $this->if)] as $role => $id) {
            $props = json_decode(html_entity_decode(Str::betweenFirst($modal($id)->html(), 'data-props="', '"')), true);
            $this->assertFalse($props['canGenerate'], $role);
            $this->assertSame([], $props['programs'], $role);
            $this->assertSame($forbidden, $modal($id)->call('pratinjau', $this->if, $this->ts)->effects['returns'][0], $role);
            $this->loginUji($id);
            $this->get('/modul-c/laporan-dikti?prodi='.$this->if.'&tahun_akademik='.$this->ts)->assertStatus(403);
            $this->get('/modul-c/laporan-dikti/pdf?prodi='.$this->if.'&tahun_akademik='.$this->ts)->assertStatus(403);
        }

        // Halaman user tanpa identitas bukan admin; halaman admin boleh.
        $this->assertSame($forbidden, $modal(null)->call('pratinjau', $this->if, $this->ts)->effects['returns'][0]);
        $this->assertTrue($modal(null, 'admin')->call('pratinjau', $this->if, $this->ts)->effects['returns'][0]['ok']);
        $this->assertSame(0, DB::table('export_logs')->count());
        // 3 peran x (pratinjau, Excel, PDF) + 1 tanpa identitas (H5).
        $this->assertSame(10, DB::table('audit_logs')->where('action', 'ACCESS_DENIED')->where('entity_affected', 'accreditation_reports')->count());

        // Peran diperiksa sebelum validasi: tanpa parameter pun tetap 403 (bukan 422) dan tercatat.
        $this->loginUserUji();
        $this->get('/modul-c/laporan-dikti')->assertForbidden();
        $this->assertSame(11, DB::table('audit_logs')->where('action', 'ACCESS_DENIED')->where('entity_affected', 'accreditation_reports')->count());
    }

    public function test_pratinjau_dan_batas_peran(): void
    {
        $kaprodi = (string) Str::uuid();
        DB::table('users')->insert(['id' => $kaprodi, 'email' => 'kaprodi@uji.test', 'password_hash' => 'x', 'is_active' => true,
            'role_id' => DB::table('roles')->where('name', 'kaprodi')->value('id'), 'prodi_id' => $this->si]);
        $modal = fn (?string $userId) => Livewire::test(DiktiReportLivewire::class, ['role' => $userId ? 'user' : 'admin', 'title' => 'Laporan Dikti', 'actingUserId' => $userId]);

        $result = $modal(null)->call('pratinjau', $this->if, $this->ts)->effects['returns'][0];
        $this->assertTrue($result['ok']);
        $this->assertSame('S1 Informatika', $result['report']['prodi']['name']);
        $this->assertStringContainsString('/modul-c/laporan-dikti?prodi='.$this->if, $result['downloadUrl']);
        $this->assertSame(0, DB::table('export_logs')->count());   // pratinjau tidak dicatat

        $props = json_decode(html_entity_decode(Str::betweenFirst($modal($kaprodi)->html(), 'data-props="', '"')), true);
        $this->assertSame([$this->si], array_column($props['programs'], 'id'));
        $this->assertSame($this->ts, $props['defaultAcademicYearId']);

        $this->assertSame(['ok' => false, 'message' => 'Anda tidak memiliki akses ke prodi ini.'], $modal($kaprodi)->call('pratinjau', $this->if, $this->ts)->effects['returns'][0]);
        $this->loginUji($kaprodi);
        $this->get('/modul-c/laporan-dikti?prodi='.$this->if.'&tahun_akademik='.$this->ts)->assertStatus(403);

        // Riwayat ekspor hanya untuk prodi yang boleh dilihat.
        $this->get('/modul-c/laporan-dikti?prodi='.$this->si.'&tahun_akademik='.$this->ts)->assertOk();
        $this->loginAdminUji();
        $this->get('/modul-c/laporan-dikti?prodi='.$this->if.'&tahun_akademik='.$this->ts)->assertOk();
        $history = json_decode(html_entity_decode(Str::betweenFirst($modal($kaprodi)->html(), 'data-props="', '"')), true)['history'];
        $this->assertSame(['S1 Sistem Informasi'], array_column($history, 'prodi'));
        $this->assertSame('kaprodi@uji.test', $history[0]['by']);
        $this->assertCount(2, json_decode(html_entity_decode(Str::betweenFirst($modal(null)->html(), 'data-props="', '"')), true)['history']);
    }

    /** Pratinjau dengan prodi/tahun akademik kosong, bukan UUID, atau tidak terdaftar ditolak dengan pesan yang jelas. */
    public function test_pratinjau_menolak_prodi_dan_tahun_akademik_tidak_valid(): void
    {
        $pratinjau = fn (mixed $prodi, mixed $tahun) => Livewire::test(DiktiReportLivewire::class, ['role' => 'admin', 'title' => 'Laporan Dikti', 'actingUserId' => null])
            ->call('pratinjau', $prodi, $tahun)->effects['returns'][0];
        $prodiSalah = ['ok' => false, 'message' => 'Pilih program studi.'];
        $tahunSalah = ['ok' => false, 'message' => 'Pilih tahun akademik.'];

        $this->assertSame($prodiSalah, $pratinjau(null, $this->ts));
        $this->assertSame($prodiSalah, $pratinjau('bukan-uuid', $this->ts));
        $this->assertSame($prodiSalah, $pratinjau((string) Str::uuid(), $this->ts));    // UUID sah, prodi tidak ada
        $this->assertSame($tahunSalah, $pratinjau($this->if, null));
        $this->assertSame($tahunSalah, $pratinjau($this->if, 'abc'));
        $this->assertSame($tahunSalah, $pratinjau($this->if, $this->ts + 999));         // id tahun akademik tidak ada
        $this->assertSame(0, DB::table('accreditation_reports')->count());               // pratinjau gagal tidak mengarsipkan apa pun
    }
}
