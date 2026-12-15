<?php

namespace Tests\Feature\ModulC;

use App\Livewire\Ksdas\ModulC\AmiImportLivewire;
use App\Services\ModulC\AmiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Feature\ModulC\Concerns\BuatDataNaskah;
use Tests\Feature\ModulC\Concerns\FakeCheckAuthMiddleware;
use Tests\Feature\ModulC\Concerns\LoginUji;
use Tests\TestCase;

/**
 * S4-04: ekspor Excel tabel & hasil analisis sesuai filter, serta impor/ekspor data AMI.
 */
class ExcelExportImportTest extends TestCase
{
    use BuatDataNaskah;
    use LoginUji;
    use RefreshDatabase;

    private const HEADER = ['Kode Prodi', 'Tahun Akademik', 'Kerja Sama Internasional', 'Kerja Sama Nasional', 'Kerja Sama Lokal',
        'Mitra MBKM', 'Total Mitra', 'Kerja Sama TS', 'Kerja Sama TS-1', 'MoU Ditindaklanjuti', 'Total MoU'];

    private string $if;

    private string $si;

    private int $tahun;

    protected function setUp(): void
    {
        parent::setUp();
        $this->kosongkanTahunAkademik();
        Storage::fake('local');
        // Unduhan Modul C wajib login; bawaan tes = admin (tidak tercatat di tabel users).
        $this->loginAdminUji();

        $faculty = (string) Str::uuid();
        DB::table('faculties')->insert(['id' => $faculty, 'name' => 'FITE']);
        $this->if = $this->prodi('S1-IF', 'S1 Informatika', $faculty);
        $this->si = $this->prodi('S1-SI', 'S1 Sistem Informasi', $faculty);
        $this->tahun = DB::table('academic_years')->insertGetId(['name' => '2025/2026', 'start_date' => '2025-08-01', 'end_date' => '2026-07-31']);

        $nasional = $this->mitraUji('Mitra Nasional', 'Nasional');
        $intl = $this->mitraUji('=HYPERLINK("http://contoh.test","klik")', 'Internasional');
        $this->naskah('MoU', 'MoU bersama', $nasional, '2024-01-10', null, [$this->if, $this->si]);
        $this->naskah('PKS', 'PKS informatika', $nasional, '2025-03-01', '2027-03-01', [$this->if]);
        $this->naskah('IA', 'IA sistem informasi', $intl, '2025-05-01', '2025-12-31', [$this->si]);
    }

    private function prodi(string $kode, string $name, string $faculty): string
    {
        $id = (string) Str::uuid();
        DB::table('prodi')->insert(['id' => $id, 'faculty_id' => $faculty, 'name' => $name, 'kode' => $kode, 'jenjang' => 'S1']);

        return $id;
    }

    private function naskah(string $jenis, string $judul, int $mitra, string $mulai, ?string $berakhir, array $prodi): void
    {
        $id = $this->naskahUji(['jenis' => $jenis, 'judul' => $judul, 'mitra_id' => $mitra, 'tgl_mulai' => $mulai, 'tgl_berakhir' => $berakhir]);
        foreach ($prodi as $prodiId) {
            DB::table('naskah_prodi')->insert(['naskah_id' => $id, 'prodi_id' => $prodiId]);
        }
    }

    private function user(string $role, ?string $prodiId = null): string
    {
        $id = (string) Str::uuid();
        DB::table('users')->insert(['id' => $id, 'email' => "{$role}-{$id}@uji.test", 'password_hash' => 'x', 'is_active' => true,
            'role_id' => DB::table('roles')->where('name', $role)->value('id'), 'prodi_id' => $prodiId]);

        return $id;
    }

    /** Membaca file Excel dari respons unduhan. */
    private function workbook(TestResponse $response): Spreadsheet
    {
        $response->assertOk();
        $this->assertStringContainsString('spreadsheetml', $response->headers->get('Content-Type'));
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($path, $response->streamedContent());

        return IOFactory::load($path);
    }

    /** @return list<list<mixed>> */
    private function rows(Spreadsheet $workbook, string $sheet): array
    {
        return $workbook->getSheetByName($sheet)->toArray(null, false, false, false);
    }

    private function amiFile(array $rows, array $header = self::HEADER): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray([$header, ...$rows], null, 'A1', true);
        $path = tempnam(sys_get_temp_dir(), 'ami').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return UploadedFile::fake()->createWithContent('data-ami.xlsx', file_get_contents($path));
    }

    private function importer(string $role = 'admin')
    {
        return Livewire::test(AmiImportLivewire::class, ['role' => $role, 'title' => 'Impor AMI']);
    }

    // ---------------------------------------------------------------- ekspor naskah

    public function test_ekspor_naskah_tanpa_filter_berisi_ringkasan_dan_daftar(): void
    {
        $workbook = $this->workbook($this->get('/modul-c/ekspor/naskah'));

        $summary = $this->rows($workbook, 'Ringkasan');
        $this->assertContains(['Total naskah', 3], array_map(fn ($row) => array_slice($row, 0, 2), $summary));
        $this->assertContains(['Prodi', 'Semua prodi'], array_map(fn ($row) => array_slice($row, 0, 2), $summary));

        $list = $this->rows($workbook, 'Daftar Naskah');
        $this->assertSame(['No', 'Jenis', 'Nomor', 'Judul', 'Mitra', 'Skala Mitra', 'Prodi', 'Tanggal Mulai', 'Tanggal Berakhir', 'Status'], $list[0]);
        $this->assertCount(4, $list);
        $this->assertSame(['MoU', 'MoU bersama', 'S1 Informatika, S1 Sistem Informasi', 'Tanpa batas', 'Aktif'], [$list[1][1], $list[1][3], $list[1][6], $list[1][8], $list[1][9]]);
        $this->assertSame('Kedaluwarsa', $list[3][9]);

        $log = DB::table('export_logs')->sole();
        $this->assertSame('EXCEL_NASKAH', $log->export_type);
        $this->assertSame(3, $log->row_count);
    }

    public function test_ekspor_naskah_mengikuti_filter_aktif(): void
    {
        $workbook = $this->workbook($this->get('/modul-c/ekspor/naskah?'.http_build_query(['prodi' => [$this->if], 'jenis' => 'PKS', 'tahun' => '2025'])));

        $list = $this->rows($workbook, 'Daftar Naskah');
        $this->assertCount(2, $list);
        $this->assertSame('PKS informatika', $list[1][3]);
        $this->assertContains(['Prodi', 'S1 Informatika'], array_map(fn ($row) => array_slice($row, 0, 2), $this->rows($workbook, 'Ringkasan')));

        $filters = json_decode(DB::table('export_logs')->value('filters'), true);
        // Admin uji tidak ada di tabel users, jadi identitas loginnya ikut di filters (M9).
        $this->assertArrayHasKey('login', $filters);
        unset($filters['login']);
        $this->assertEquals(['programIds' => [$this->if], 'type' => 'PKS', 'year' => 2025], $filters);
    }

    public function test_ekspor_naskah_mengikuti_filter_tahun_akademik_dan_status(): void
    {
        // TA lama: hanya MoU (mulai 2024-01-10, tanpa batas) yang berlaku pada 2023/2024.
        $lama = DB::table('academic_years')->insertGetId(['name' => '2023/2024', 'start_date' => '2023-08-01', 'end_date' => '2024-07-31']);
        $list = $this->rows($this->workbook($this->get('/modul-c/ekspor/naskah?tahun_akademik='.$lama)), 'Daftar Naskah');
        $this->assertSame(['MoU bersama'], array_column(array_slice($list, 1), 3));
        DB::table('export_logs')->delete();

        // TA 2025/2026: ketiga naskah beririsan; status Kedaluwarsa menyisakan IA (berakhir 2025-12-31).
        $workbook = $this->workbook($this->get('/modul-c/ekspor/naskah?'.http_build_query(['tahun_akademik' => $this->tahun, 'status' => 'expired'])));
        $this->assertSame(['IA sistem informasi'], array_column(array_slice($this->rows($workbook, 'Daftar Naskah'), 1), 3));
        $summary = array_map(fn ($row) => array_slice($row, 0, 2), $this->rows($workbook, 'Ringkasan'));
        $this->assertContains(['Tahun akademik', 'TA 2025/2026'], $summary);
        $this->assertContains(['Status', 'Kedaluwarsa'], $summary);
        $this->assertContains(['Total naskah', 1], $summary);

        $filters = json_decode(DB::table('export_logs')->sole()->filters, true);
        $this->assertSame($this->tahun, $filters['academicYearId']);
        $this->assertSame('expired', $filters['status']);

        $this->get('/modul-c/ekspor/naskah?status=draft')->assertStatus(422);
        $this->get('/modul-c/ekspor/naskah?tahun_akademik=9999')->assertStatus(422);
    }

    /** N14: tombol Ekspor di daftar MoU/PKS/IA mengirim kata pencarian; aturannya sama dengan matchesQuery di React. */
    public function test_ekspor_naskah_mengikuti_pencarian_daftar(): void
    {
        $titles = fn (array $query) => array_column(array_slice($this->rows($this->workbook($this->get('/modul-c/ekspor/naskah?'.http_build_query($query))), 'Daftar Naskah'), 1), 3);
        $pks = DB::table('naskah')->where('judul', 'PKS informatika')->first(['kode_dokumen', 'nomor_dokumen']);

        $this->assertSame(['PKS informatika'], $titles(['cari' => '  INFORMATIKA ']));
        $this->assertSame(['MoU bersama', 'PKS informatika'], $titles(['cari' => 'mitra nasional']));
        $this->assertSame(['PKS informatika'], $titles(['cari' => 'mitra nasional', 'jenis' => 'PKS']));
        $this->assertSame(['PKS informatika'], $titles(['cari' => strtolower($pks->nomor_dokumen)]));
        $this->assertContains('PKS informatika', $titles(['cari' => $pks->kode_dokumen]));
        $this->assertSame('mitra nasional', json_decode(DB::table('export_logs')->where('filters', 'like', '%mitra nasional%')->value('filters'), true)['search']);

        // Tidak membuka naskah prodi lain.
        $this->loginUji($this->user('kaprodi', $this->si));
        $this->assertSame(['MoU bersama'], $titles(['cari' => 'mitra nasional']));
        $this->get('/modul-c/ekspor/naskah?cari='.str_repeat('a', 101))->assertStatus(422);
    }

    /**
     * Audit N26: daftar ribuan naskah dikirim lewat POST; GET dengan alamat sepanjang itu ditolak 422.
     * 10.000 id melewati titik gagal regex lama (±4.900 id, "JIT stack limit exhausted").
     */
    public function test_ekspor_daftar_panjang_lewat_post(): void
    {
        $id = fn (string $judul) => DB::table('naskah')->where('judul', $judul)->value('id');
        $ids = implode(',', [$id('PKS informatika'), $id('MoU bersama'), ...range(1_000_000, 1_009_997)]);
        $this->assertGreaterThan(75000, strlen($ids));

        $this->get('/modul-c/ekspor/naskah?jenis=PKS&id='.$ids)->assertStatus(422);

        $workbook = $this->workbook($this->post('/modul-c/ekspor/naskah', ['jenis' => 'PKS', 'id' => $ids]));
        $this->assertSame(['PKS informatika'], array_column(array_slice($this->rows($workbook, 'Daftar Naskah'), 1), 3));
        $this->assertCount(10000, json_decode(DB::table('export_logs')->sole()->filters, true)['documentIds']);

        // Body kosong = daftar kosong, bukan semua naskah; format id tetap diperiksa.
        $empty = array_column(array_slice($this->rows($this->workbook($this->post('/modul-c/ekspor/naskah', ['id' => ''])), 'Daftar Naskah'), 1), 0);
        $this->assertSame(['Tidak ada data'], $empty);
        foreach (['1;2', '1,,2', ',1', '1,', '1, 2', '-1', '1234567890', '１２'] as $invalid) {
            $this->post('/modul-c/ekspor/naskah', ['id' => $invalid])->assertStatus(422);
        }
        $this->post('/modul-c/ekspor/naskah', ['id' => str_repeat('1,', 50001).'1'])->assertStatus(422);
    }

    /** N14: daftar MoU/PKS/IA mengirim ID naskah yang tampil, sehingga semua filter layar ikut. */
    public function test_ekspor_naskah_mengikuti_naskah_yang_tampil_di_daftar(): void
    {
        $export = fn (string $query) => $this->workbook($this->get('/modul-c/ekspor/naskah?'.$query));
        $titles = fn (Spreadsheet $workbook) => array_column(array_slice($this->rows($workbook, 'Daftar Naskah'), 1), 3);
        $summary = fn (Spreadsheet $workbook) => array_map(fn ($row) => array_slice($row, 0, 2), $this->rows($workbook, 'Ringkasan'));
        $id = fn (string $judul) => DB::table('naskah')->where('judul', $judul)->value('id');
        [$mou, $pks, $ia] = [$id('MoU bersama'), $id('PKS informatika'), $id('IA sistem informasi')];
        $draft = $this->naskahUji(['jenis' => 'PKS', 'judul' => 'PKS draft', 'status' => 'Draft']);

        $workbook = $export("id={$pks},{$mou},{$draft}");
        $this->assertSame(['MoU bersama', 'PKS informatika'], $titles($workbook));
        $this->assertContains(['Total naskah', 2], $summary($workbook));
        $this->assertContains(['Filter daftar', '2 dari 3 naskah yang tampil di daftar'], $summary($workbook));
        $this->assertContains(['Catatan', 'Naskah Draft tidak disertakan.'], $summary($workbook));
        $this->assertSame([$pks, $mou, $draft], json_decode(DB::table('export_logs')->value('filters'), true)['documentIds']);

        $this->assertSame(['PKS informatika'], $titles($export("id={$pks},{$mou}&jenis=PKS")));
        $this->assertNotContains('MoU bersama', $titles($export('id=')), 'daftar kosong tidak mengekspor semua naskah');
        $this->assertNotContains('Catatan', array_column($summary($export('jenis=PKS')), 0));

        // Keputusan PM 14/12 (N14): ekspor dari daftar mengikuti daftar, yang terbuka untuk semua pengguna login.
        // Kaprodi SI tetap mendapat PKS informatika, dan Draft tetap tidak ikut.
        $this->loginUji($this->user('kaprodi', $this->si));
        $this->assertSame(['MoU bersama', 'PKS informatika', 'IA sistem informasi'], $titles($export("id={$pks},{$mou},{$ia},{$draft}")));

        // Pengguna tanpa prodi (mis. dosen/pegawai): ekspor dari daftar boleh, ekspor Analisis (tanpa id=) ditolak.
        $this->loginUji($this->user('dosen'));
        $this->assertSame(['MoU bersama', 'PKS informatika'], $titles($export("id={$pks},{$mou}")));
        $this->get('/modul-c/ekspor/naskah?jenis=PKS')->assertForbidden();
        $this->loginAdminUji();

        foreach (['abc', '1,,2', '1;2', '99999999999'] as $invalid) {
            $this->get('/modul-c/ekspor/naskah?id='.$invalid)->assertStatus(422);
        }
    }

    public function test_teks_berawalan_sama_dengan_tidak_menjadi_rumus(): void
    {
        $sheet = $this->workbook($this->get('/modul-c/ekspor/naskah?jenis=IA'))->getSheetByName('Daftar Naskah');

        $this->assertFalse($sheet->getCell('E2')->isFormula());
        $this->assertSame('=HYPERLINK("http://contoh.test","klik")', $sheet->getCell('E2')->getValue());
    }

    public function test_kaprodi_hanya_mendapat_data_prodinya(): void
    {
        $kaprodi = $this->user('kaprodi', $this->si);

        // Mencoba meminta prodi lain tetap dibatasi ke prodi sendiri.
        $this->loginUji($kaprodi);
        $list = $this->rows($this->workbook($this->get('/modul-c/ekspor/naskah?'.http_build_query(['prodi' => [$this->if]]))), 'Daftar Naskah');

        $this->assertSame(['MoU bersama', 'IA sistem informasi'], array_column(array_slice($list, 1), 3));
        $this->assertSame($kaprodi, DB::table('export_logs')->value('user_id'));
    }

    public function test_parameter_tidak_valid_ditolak(): void
    {
        $this->get('/modul-c/ekspor/naskah?jenis=SURAT')->assertStatus(422);
        $this->get('/modul-c/ekspor/naskah?tahun=abc')->assertStatus(422);
        $this->get('/modul-c/ekspor/naskah?prodi[]=bukan-uuid')->assertStatus(422);
        $this->assertSame(0, DB::table('export_logs')->count());
    }

    public function test_unduhan_modul_c_wajib_login(): void
    {
        $this->loginUji(null);
        foreach ([
            '/modul-c/ekspor/naskah',
            '/modul-c/ekspor/ami',
            '/modul-c/ami/template',
            '/modul-c/laporan-dikti?prodi='.$this->if.'&tahun_akademik='.$this->tahun,
            '/modul-c/laporan-dikti/pdf?prodi='.$this->if.'&tahun_akademik='.$this->tahun,
            '/modul-c/laporan/'.Str::uuid().'/unduh',
        ] as $url) {
            $this->get($url)->assertRedirect(route('auth.login'));
        }
        $this->assertSame(0, DB::table('export_logs')->count());
    }

    public function test_tanpa_identitas_admin_ekspor_ami_ditolak(): void
    {
        // Dulu: tanpa ?sebagai= dianggap admin. Sekarang admin ditentukan dari login.
        $this->loginUserUji();
        $this->get('/modul-c/ekspor/ami')->assertStatus(403);
        $this->get('/modul-c/ekspor/ami?sebagai='.$this->user('admin'))->assertStatus(403);
        $this->assertSame(0, DB::table('export_logs')->count());
    }

    // ---------------------------------------------------------------- impor & ekspor AMI

    public function test_hitungan_ami_dari_angka_mentah(): void
    {
        $values = app(AmiService::class)->calculate([
            'kerjasama_internasional' => 2, 'kerjasama_nasional' => 5, 'kerjasama_lokal' => 3,
            'mitra_mbkm' => 3, 'total_mitra' => 20, 'kerjasama_ts' => 9, 'kerjasama_ts_lalu' => 10,
            'mou_ditindaklanjuti' => 0, 'total_mou' => 0,
        ]);

        $this->assertSame([2.0, true], [$values['IND-1']['value'], $values['IND-1']['tercapai']]);   // ≥ 2
        $this->assertSame([5.0, false], [$values['IND-2']['value'], $values['IND-2']['tercapai']]);  // ≥ 6
        $this->assertSame([15.0, false], [$values['IND-4']['value'], $values['IND-4']['tercapai']]); // 3/20 < 17%
        $this->assertSame([-10.0, false], [$values['IND-5']['value'], $values['IND-5']['tercapai']]); // turun 10%
        $this->assertSame([null, false], [$values['IND-6']['value'], $values['IND-6']['tercapai']]); // tanpa MoU: "–"
    }

    /** SRS 3.2.16: target tren (IND-5) adalah > 0%, jadi tren 0% belum tercapai. */
    public function test_tren_nol_persen_belum_tercapai(): void
    {
        $raw = ['kerjasama_internasional' => 0, 'kerjasama_nasional' => 0, 'kerjasama_lokal' => 0, 'mitra_mbkm' => 0, 'total_mitra' => 0,
            'mou_ditindaklanjuti' => 0, 'total_mou' => 0];
        $service = app(AmiService::class);

        $flat = $service->calculate([...$raw, 'kerjasama_ts' => 10, 'kerjasama_ts_lalu' => 10]);
        $this->assertSame([0.0, false], [$flat['IND-5']['value'], $flat['IND-5']['tercapai']]);

        $none = $service->calculate([...$raw, 'kerjasama_ts' => 0, 'kerjasama_ts_lalu' => 0]);
        $this->assertSame([null, false], [$none['IND-5']['value'], $none['IND-5']['tercapai']]);   // TS-1 kosong: "–"

        $up = $service->calculate([...$raw, 'kerjasama_ts' => 11, 'kerjasama_ts_lalu' => 10]);
        $this->assertSame([10.0, true], [$up['IND-5']['value'], $up['IND-5']['tercapai']]);

        $this->assertSame('>', DB::table('ami_indicators')->where('code', 'IND-5')->value('target_operator'));
    }

    /** SRS 3.2.10: berkas ekspor tanpa data tetap berisi judul kolom dan keterangan "Tidak ada data". */
    public function test_ekspor_tanpa_hasil_berisi_keterangan_tidak_ada_data(): void
    {
        $naskah = $this->rows($this->workbook($this->get('/modul-c/ekspor/naskah?jenis=CA')), 'Daftar Naskah');
        $this->assertSame('Judul', $naskah[0][3]);
        $this->assertSame('Tidak ada data', $naskah[1][0]);
        $this->assertSame(0, DB::table('export_logs')->value('row_count'));

        $exported = $this->workbook($this->get('/modul-c/ekspor/ami'));
        $this->assertSame('Tidak ada data', $this->rows($exported, 'Data AMI')[1][0]);

        // Berkas ekspor kosong tetap bisa diunggah ulang: keterangannya tidak dianggap baris data.
        $path = tempnam(sys_get_temp_dir(), 'ami').'.xlsx';
        (new Xlsx($exported))->save($path);
        $this->importer()->set('berkas', UploadedFile::fake()->createWithContent('data-ami.xlsx', file_get_contents($path)))->call('periksa')
            ->assertReturned(fn ($result) => $result['preview']['fileErrors'] === ['File tidak berisi data.']);
    }

    public function test_periksa_menampilkan_pratinjau_tanpa_menyimpan(): void
    {
        $this->importer()
            ->set('berkas', $this->amiFile([
                ['s1-if', '2025/2026', 3, 6, 2, 4, 20, 12, 10, 5, 10],
                ['INSTITUSI', '2025/2026', 4, 8, 3, 6, 30, 20, 18, 9, 15],
                ['S1-XX', '2025/2026', 1, 1, 1, 1, 1, 1, 1, 1, 1],
                ['S1-SI', '2019/2020', 1, 1, 1, 9, 2, '1,5', -1, '=1+1', 1],
                ['S1-IF', '2025/2026', 0, 0, 0, 0, 0, 0, 0, 0, 0],
            ]))
            ->call('periksa')
            ->assertReturned(function ($result) {
                $rows = $result['preview']['rows'];

                return $result['ok'] === true
                    && $result['preview']['counts'] === ['total' => 5, 'baru' => 2, 'timpa' => 0, 'error' => 3]
                    && $rows[0]['row'] === 2 && $rows[0]['action'] === 'baru' && $rows[0]['values']['IND-4']['value'] == 20
                    && $rows[1]['namaProdi'] === 'Institusi'
                    && $rows[2]['errors'] === ['Kode Prodi "S1-XX" tidak dikenal.']
                    && in_array('Tahun Akademik "2019/2020" tidak terdaftar.', $rows[3]['errors'], true)
                    && in_array('Kerja Sama TS harus bilangan bulat ≥ 0.', $rows[3]['errors'], true)
                    && in_array('Kerja Sama TS-1 harus bilangan bulat ≥ 0.', $rows[3]['errors'], true)
                    && in_array('MoU Ditindaklanjuti harus bilangan bulat ≥ 0.', $rows[3]['errors'], true)
                    && in_array('Mitra MBKM tidak boleh melebihi Total Mitra.', $rows[3]['errors'], true)
                    && $rows[4]['errors'] === ['Duplikat dengan baris 2.'];
            });

        $this->assertSame(0, DB::table('ami_results')->count());
    }

    /** Audit M9: master admin/akun demo tidak ada di tabel users, jadi identitas loginnya disimpan di filters. */
    public function test_log_ekspor_menyimpan_identitas_login_di_luar_tabel_users(): void
    {
        $masterId = (string) Str::uuid();
        $this->loginUji($masterId, ['Admin']);
        FakeCheckAuthMiddleware::$auth->name = 'Master Admin Uji';
        $this->get('/modul-c/ekspor/naskah')->assertOk();

        $log = DB::table('export_logs')->latest('created_at')->first();
        $this->assertNull($log->user_id);
        $this->assertSame(['id' => $masterId, 'name' => 'Master Admin Uji'], json_decode($log->filters, true)['login']);

        // Akun yang ada di tabel users tetap memakai user_id, tanpa salinan di filters.
        DB::table('export_logs')->delete();
        $admin = $this->user('admin');
        $this->loginUji($admin, ['Admin']);
        $this->get('/modul-c/ekspor/naskah')->assertOk();
        $log = DB::table('export_logs')->first();
        $this->assertSame($admin, $log->user_id);
        $this->assertArrayNotHasKey('login', json_decode($log->filters, true));
    }

    /** Audit M4: impor dan hitung AMI mencatat admin yang menjalankannya di calculated_by. */
    public function test_impor_dan_hitung_mencatat_admin_pelaku(): void
    {
        $admin = $this->user('admin');
        $this->loginUji($admin, ['Admin']);
        $this->get(route('admin.spmi-ami.impor'))->assertOk()->assertSee($admin, false);

        Livewire::test(AmiImportLivewire::class, ['role' => 'admin', 'title' => 'Impor AMI', 'actingUserId' => $admin])
            ->set('berkas', $this->amiFile([['S1-IF', '2025/2026', 3, 6, 2, 4, 20, 12, 10, 5, 10]]))
            ->call('simpan')
            ->assertReturned(fn ($result) => $result['ok'] === true);
        $this->assertSame([$admin], DB::table('ami_results')->distinct()->pluck('calculated_by')->all());

        DB::table('ami_results')->delete();
        Livewire::test(AmiImportLivewire::class, ['role' => 'admin', 'title' => 'Impor AMI', 'actingUserId' => $admin])
            ->call('hitung', $this->tahun)
            ->assertReturned(fn ($result) => $result['ok'] === true);
        $this->assertGreaterThan(0, DB::table('ami_results')->count());
        $this->assertSame([$admin], DB::table('ami_results')->distinct()->pluck('calculated_by')->all());
    }

<<<<<<< HEAD
=======
    /** Impor AMI: kolom kunci kosong, file melebihi batas baris, dan file .xlsx rusak ditolak tanpa menyimpan apa pun. */
    public function test_periksa_menolak_kunci_kosong_batas_baris_dan_file_rusak(): void
    {
        $this->importer()
            ->set('berkas', $this->amiFile([['', '', 3, 6, 2, 4, 20, 12, 10, 5, 10]]))
            ->call('periksa')
            ->assertReturned(fn ($result) => $result['preview']['rows'][0]['errors'] === ['Kode Prodi wajib diisi.', 'Tahun Akademik wajib diisi.']
                && $result['preview']['counts']['error'] === 1);

        $terlaluBanyak = array_fill(0, AmiService::MAX_IMPORT_ROWS + 1, ['S1-IF', '2025/2026', 1, 1, 1, 1, 1, 1, 1, 1, 1]);
        $this->importer()
            ->set('berkas', $this->amiFile($terlaluBanyak))
            ->call('periksa')
            ->assertReturned(fn ($result) => $result['preview']['fileErrors'] === ['Maksimal '.AmiService::MAX_IMPORT_ROWS.' baris per file.']);

        // Kemasan .xlsx sah (lolos cek format), tetapi isi workbook rusak sehingga tidak bisa dibaca.
        $path = tempnam(sys_get_temp_dir(), 'ami').'.xlsx';
        (new Xlsx(new Spreadsheet))->save($path);
        $zip = new \ZipArchive;
        $zip->open($path);
        $zip->addFromString('xl/workbook.xml', 'bukan xml');
        $zip->close();
        $this->importer()
            ->set('berkas', UploadedFile::fake()->createWithContent('data-ami.xlsx', file_get_contents($path)))
            ->call('periksa')
            ->assertReturned(fn ($result) => $result['preview']['fileErrors'] === ['File tidak dapat dibaca. Pastikan formatnya .xlsx dari template.']);
        @unlink($path);

        $this->assertSame(0, DB::table('ami_results')->count());
    }

>>>>>>> 46c33bb7f5956b935d7acd72dd943f1000b2dbc0
    public function test_simpan_ditolak_bila_ada_error(): void
    {
        $this->importer()
            ->set('berkas', $this->amiFile([
                ['S1-IF', '2025/2026', 3, 6, 2, 4, 20, 12, 10, 5, 10],
                ['S1-XX', '2025/2026', 1, 1, 1, 1, 1, 1, 1, 1, 1],
            ]))
            ->call('simpan')
            ->assertReturned(fn ($result) => $result['ok'] === false && $result['preview']['counts']['error'] === 1);

        $this->assertSame(0, DB::table('ami_results')->count());
    }

    public function test_simpan_lalu_impor_ulang_menimpa_data_lama(): void
    {
        $this->importer()
            ->set('berkas', $this->amiFile([['S1-IF', '2025/2026', 3, 6, 2, 4, 20, 12, 10, 5, 10], ['INSTITUSI', '2025/2026', 1, 1, 1, 1, 10, 1, 1, 1, 10]]))
            ->call('simpan')
            ->assertReturned(fn ($result) => $result === ['ok' => true, 'counts' => ['total' => 2, 'baru' => 2, 'timpa' => 0, 'error' => 0]])
            ->assertSet('berkas', null);

        $this->assertSame(12, DB::table('ami_results')->count());
        $this->assertSame('TERCAPAI', DB::table('v_ami_status')->where('prodi_id', $this->if)->value('status_ami'));

        $this->importer()
            ->set('berkas', $this->amiFile([['S1-IF', '2025/2026', 0, 6, 2, 4, 20, 12, 10, 5, 10]]))
            ->call('simpan')
            ->assertReturned(fn ($result) => $result['counts']['timpa'] === 1);

        $this->assertSame(12, DB::table('ami_results')->count());
        $this->assertSame('BELUM_TERCAPAI', DB::table('v_ami_status')->where('prodi_id', $this->if)->value('status_ami'));
    }

    public function test_ekspor_ami_bisa_diimpor_ulang_tanpa_perubahan(): void
    {
        $source = [['S1-IF', '2025/2026', 3, 6, 2, 4, 20, 12, 10, 5, 10], ['S1-SI', '2025/2026', 1, 7, 2, 1, 4, 3, 0, 0, 0]];
        $this->importer()->set('berkas', $this->amiFile($source))->call('simpan');
        $before = DB::table('ami_results')->orderBy('prodi_id')->orderBy('indicator_id')->get(['prodi_id', 'indicator_id', 'value', 'numerator', 'denominator', 'is_tercapai']);

        $exported = $this->workbook($this->get('/modul-c/ekspor/ami?tahun_akademik='.$this->tahun));
        $rows = $this->rows($exported, 'Data AMI');
        $this->assertSame([...array_slice(self::HEADER, 0, 2), 'Nama Prodi', ...array_slice(self::HEADER, 2)], array_slice($rows[0], 0, 12));
        $this->assertSame(['S1-IF', '2025/2026', 'S1 Informatika', 3, 6, 2, 4, 20, 12, 10, 5, 10], array_slice($rows[1], 0, 12));
        $this->assertSame('Tercapai', end($rows[1]));
        // S1-SI: TS-1 = 0 dan total MoU = 0, jadi nilai IND-5 & IND-6 ditulis "–" (N3).
        $this->assertSame(['–', 'Tidak', '–', 'Tidak', 'Belum tercapai'], array_slice($rows[2], 20));

        $path = tempnam(sys_get_temp_dir(), 'ami').'.xlsx';
        (new Xlsx($exported))->save($path);
        $this->importer()->set('berkas', UploadedFile::fake()->createWithContent('data-ami.xlsx', file_get_contents($path)))->call('simpan')
            ->assertReturned(fn ($result) => $result['counts'] === ['total' => 2, 'baru' => 0, 'timpa' => 2, 'error' => 0]);

        $after = DB::table('ami_results')->orderBy('prodi_id')->orderBy('indicator_id')->get(['prodi_id', 'indicator_id', 'value', 'numerator', 'denominator', 'is_tercapai']);
        $this->assertEquals($before, $after);
        $this->assertSame('EXCEL_AMI', DB::table('export_logs')->value('export_type'));
    }

    public function test_template_berisi_kolom_impor_dan_daftar_kode(): void
    {
        $template = $this->workbook($this->get('/modul-c/ami/template'));

        $this->assertSame(self::HEADER, $this->rows($template, 'Data AMI')[0]);
        $codes = array_column($this->rows($template, 'Petunjuk'), 0);
        $this->assertContains('S1-IF', $codes);
        $this->assertContains('INSTITUSI', $codes);
        $this->assertContains('2025/2026', $codes);
    }

    public function test_hanya_admin_dan_file_xlsx_yang_diterima(): void
    {
        $file = $this->amiFile([['S1-IF', '2025/2026', 3, 6, 2, 4, 20, 12, 10, 5, 10]]);
        $this->importer('user')->set('berkas', $file)->call('simpan')
            ->assertReturned(['ok' => false, 'message' => 'Hanya admin yang dapat mengimpor data AMI.']);

        $this->importer()->call('periksa')->assertReturned(['ok' => false, 'message' => 'Unggah file Excel terlebih dahulu.']);
        $this->importer()->set('berkas', UploadedFile::fake()->create('data.csv', 2, 'text/csv'))->call('periksa')
            ->assertReturned(['ok' => false, 'message' => 'File harus berformat .xlsx.']);
        $this->importer()->set('berkas', $this->amiFile([[]], ['Kode Prodi', 'Tahun']))->call('periksa')
            ->assertReturned(fn ($result) => str_starts_with($result['preview']['fileErrors'][0], 'Kolom tidak ditemukan: Tahun Akademik, Kerja Sama Internasional'));

        $this->assertSame(0, DB::table('ami_results')->count());

        $this->expectException(CannotUpdateLockedPropertyException::class);
        $this->importer('user')->set('role', 'admin');
    }
}
