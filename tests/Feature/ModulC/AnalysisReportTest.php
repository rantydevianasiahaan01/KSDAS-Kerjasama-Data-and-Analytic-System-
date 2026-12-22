<?php

namespace Tests\Feature\ModulC;

use App\Livewire\Ksdas\ModulC\AnalysisLivewire;
use App\Models\ModulB\Mitra;
use App\Services\ModulC\NaskahAnalyticsService;
use App\Services\ModulC\ProdiScope;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Feature\ModulC\Concerns\BuatDataNaskah;
use Tests\Feature\ModulC\Concerns\LoginUji;
use Tests\TestCase;

/**
 * H3 tahap 1: AnalysisLivewire::muat() menghitung hasil Generate di server, sesuai kontrak dengan FE.
 * Hari ini 2026-06-15 (TA 2025/2026).
 */
class AnalysisReportTest extends TestCase
{
    use BuatDataNaskah;
    use LoginUji;
    use RefreshDatabase;

    private string $fite;

    private string $if;

    private string $si;

    private string $mr;

    private int $y2425;

    private int $y2526;

    /** @var array<string, int> */
    private array $mitra;

    /** @var array<string, int> judul => id */
    private array $naskah = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-06-15');
        $this->kosongkanTahunAkademik();

        $this->fite = (string) Str::uuid();
        $fti = (string) Str::uuid();
        DB::table('faculties')->insert([['id' => $this->fite, 'name' => 'FITE'], ['id' => $fti, 'name' => 'FTI']]);
        $this->if = $this->prodi('S1-IF', 'S1 Informatika', $this->fite);
        $this->si = $this->prodi('S1-SI', 'S1 Sistem Informasi', $this->fite);
        $this->mr = $this->prodi('S1-MR', 'S1 Manajemen Rekayasa', $fti);
        $this->y2425 = DB::table('academic_years')->insertGetId(['name' => '2024/2025', 'start_date' => '2024-08-01', 'end_date' => '2025-07-31']);
        $this->y2526 = DB::table('academic_years')->insertGetId(['name' => '2025/2026', 'start_date' => '2025-08-01', 'end_date' => '2026-07-31']);

        $this->mitra = [
            'Beta' => $this->mitraUji('Beta', 'Nasional', 'Industri'),
            'alfa' => $this->mitraUji('alfa', 'Internasional', 'Pendidikan'),
            'Gama' => $this->mitraUji('Gama', 'Nasional', 'Industri'),
            'Delta' => $this->mitraUji('Delta', 'Lokal/Wilayah', 'Pemerintah'),
            'Epsilon' => $this->mitraUji('Epsilon'),
        ];
        $this->naskah('MoU', 'MoU Beta', 'Beta', '2022-01-01', '2024-12-31', [$this->if, $this->si, $this->mr]);   // kedaluwarsa
        $this->naskah('PKS', 'PKS Beta', 'Beta', '2025-01-10', '2026-07-10', [$this->if, $this->si]);                // akan berakhir (25 hari)
        $this->naskah('PKS', 'PKS alfa', 'alfa', '2025-09-01', null, [$this->if, $this->mr]);                        // tanpa batas = aktif
        $this->naskah('MoU', 'MoU alfa', 'alfa', '2025-09-01', '2028-09-01', [$this->si]);
        $this->naskah('PKS', 'PKS Gama', 'Gama', '2025-10-01', '2027-10-01', [$this->mr]);
        $this->naskah('PKS', 'PKS Delta', 'Delta', '2024-02-01', '2025-02-01', [$this->if]);                         // kedaluwarsa
        $this->naskah('MoU', 'MoU Epsilon', 'Epsilon', '2026-02-01', '2026-07-16', []);                              // 31 hari = aktif, tanpa prodi
    }

    private function prodi(string $kode, string $name, string $faculty): string
    {
        $id = (string) Str::uuid();
        DB::table('prodi')->insert(['id' => $id, 'faculty_id' => $faculty, 'name' => $name, 'kode' => $kode]);

        return $id;
    }

    private function naskah(string $jenis, string $judul, string $mitra, string $mulai, ?string $berakhir, array $prodi): void
    {
        $id = $this->naskahUji(['jenis' => $jenis, 'judul' => $judul, 'mitra_id' => $this->mitra[$mitra], 'tgl_mulai' => $mulai, 'tgl_berakhir' => $berakhir]);
        foreach ($prodi as $prodiId) {
            DB::table('naskah_prodi')->insert(['naskah_id' => $id, 'prodi_id' => $prodiId]);
        }
        $this->naskah[$judul] = $id;
    }

    private function user(?string $role, ?string $prodi = null, ?string $faculty = null): string
    {
        $id = (string) Str::uuid();
        DB::table('users')->insert(['id' => $id, 'email' => "{$id}@uji.test", 'password_hash' => 'x', 'is_active' => true,
            'role_id' => $role !== null ? DB::table('roles')->where('name', $role)->value('id') : null, 'prodi_id' => $prodi, 'faculty_id' => $faculty]);

        return $id;
    }

    private function muat(mixed $filter = [], ?string $userId = null): array
    {
        return Livewire::test(AnalysisLivewire::class, ['role' => $userId === null ? 'admin' : 'user', 'title' => 'Analisis', 'actingUserId' => $userId])
            ->call('muat', $filter)->effects['returns'][0];
    }

    private function values(array $items): array
    {
        return array_column($items, 'value', 'label');
    }

    public function test_semua_data_admin_sesuai_kontrak(): void
    {
        $result = $this->muat();

        $this->assertSame(['ok', 'filter', 'summary', 'topPartners', 'crossProgram', 'contribution', 'mapCounts', 'results'], array_keys($result));
        $this->assertSame(['programIds' => [], 'type' => null, 'academicYearId' => null, 'status' => null], $result['filter']);

        $summary = $result['summary'];
        $this->assertSame(['total', 'active', 'expiring', 'expired', 'partners', 'byType', 'byYear', 'byCategory', 'byScope'], array_keys($summary));
        $this->assertSame([7, 4, 1, 2, 5], [$summary['total'], $summary['active'], $summary['expiring'], $summary['expired'], $summary['partners']]);
        $this->assertSame(['MoU' => 3, 'PKS' => 4, 'IA' => 0], $this->values($summary['byType']));
        $this->assertSame(['id' => 2022, 'label' => '2022', 'value' => 1], $summary['byYear'][0]);
        $this->assertSame([1, 0, 1, 4, 1], array_column($summary['byYear'], 'value'));
        // Bidang & skop menghitung naskah, bukan mitra.
        $this->assertSame(['Pendidikan' => 2, 'Industri' => 3, 'Pemerintah' => 1, 'Organisasi' => 0, 'Lembaga' => 0, 'Yayasan' => 0, 'UMKM' => 0, 'Lainnya' => 0, 'Tanpa kategori' => 1], $this->values($summary['byCategory']));
        $this->assertSame(['Nasional' => 3, 'Lokal' => 1, 'Internasional' => 2, 'Belum diisi' => 1], $this->values($summary['byScope']));
        $this->assertNull(last($summary['byScope'])['id']);

        // Terbanyak dulu, seri A-Z tanpa membedakan huruf besar; maksimal 4 (Gama tidak tampil).
        $this->assertSame([
            ['id' => $this->mitra['alfa'], 'name' => 'alfa', 'count' => 2, 'types' => ['MoU', 'PKS']],
            ['id' => $this->mitra['Beta'], 'name' => 'Beta', 'count' => 2, 'types' => ['MoU', 'PKS']],
            ['id' => $this->mitra['Delta'], 'name' => 'Delta', 'count' => 1, 'types' => ['PKS']],
            ['id' => $this->mitra['Epsilon'], 'name' => 'Epsilon', 'count' => 1, 'types' => ['MoU']],
        ], $result['topPartners']);

        // Prodi terbanyak dulu, lalu tanggal mulai terbaru.
        $this->assertSame(7, $result['crossProgram']['total']);
        $this->assertSame(['MoU Beta', 'PKS alfa', 'PKS Beta'], array_column($result['crossProgram']['items'], 'title'));
        $this->assertSame(['id' => $this->naskah['PKS alfa'], 'type' => 'PKS', 'title' => 'PKS alfa', 'partner' => 'alfa', 'startDate' => '2025-09-01',
            'programNames' => ['S1 Informatika', 'S1 Manajemen Rekayasa']], $result['crossProgram']['items'][1]);

        // Naskah lintas prodi dihitung penuh di setiap prodi (AC US-2.12).
        $this->assertSame(['S1 Informatika' => 4, 'S1 Manajemen Rekayasa' => 3, 'S1 Sistem Informasi' => 3], $this->values($result['contribution']));
        $this->assertSame($this->if, $result['contribution'][0]['id']);

        $active = array_column($result['mapCounts'], 'activeAgreements', 'partnerId');
        $this->assertEquals([$this->mitra['Beta'] => 1, $this->mitra['alfa'] => 2, $this->mitra['Gama'] => 1, $this->mitra['Delta'] => 0, $this->mitra['Epsilon'] => 1], $active);
    }

    /** BUG-C-001: naskah bermitra bidang "Lainnya" (pilihan sah Modul B) ikut terhitung, tidak hilang dari grafik bidang. */
    public function test_bidang_lainnya_ikut_terhitung(): void
    {
        $this->mitra['Zeta'] = $this->mitraUji('Zeta', 'Nasional', 'Lainnya');
        $this->naskah('PKS', 'PKS Zeta', 'Zeta', '2025-11-01', '2027-11-01', [$this->if]);

        $summary = $this->muat()['summary'];

        $this->assertSame(8, $summary['total']);
        $this->assertSame(1, $this->values($summary['byCategory'])['Lainnya']);
        $this->assertSame('LAINNYA', collect($summary['byCategory'])->firstWhere('label', 'Lainnya')['id']);
        // Setiap naskah masuk tepat satu baris bidang, jadi jumlah semua baris = total naskah.
        $this->assertSame($summary['total'], array_sum(array_column($summary['byCategory'], 'value')));
    }

    /** BUG-C-001: setiap pilihan bidang mitra Modul B punya baris di grafik bidang Modul C (kode = UPPER(bidang_mitra)). */
    public function test_semua_pilihan_bidang_modul_b_punya_kategori(): void
    {
        foreach (Mitra::BIDANG_OPTIONS as $bidang) {
            $this->assertSame($bidang, NaskahAnalyticsService::CATEGORIES[strtoupper($bidang)] ?? null, "Bidang {$bidang} belum ada di CATEGORIES.");
        }
    }

    public function test_setiap_filter_dan_gabungannya(): void
    {
        $titles = fn (array $filter) => $this->muat($filter)['summary']['total'];
        $this->assertSame(4, $titles(['type' => 'PKS']));
        $this->assertSame(4, $titles(['status' => 'active']));
        $this->assertSame(1, $titles(['status' => 'expiring']));
        // TA 2024/2025: MoU Beta, PKS Beta, PKS Delta (berlaku dalam TA itu walau sekarang sudah berakhir).
        $this->assertSame(3, $titles(['academicYearId' => $this->y2425]));
        $this->assertSame(2, $titles(['academicYearId' => $this->y2425, 'status' => 'expired']));
        $this->assertSame(4, $titles(['programIds' => [$this->if]]));

        $result = $this->muat(['programIds' => [$this->if], 'type' => 'PKS', 'academicYearId' => (string) $this->y2526, 'status' => null]);
        $this->assertSame(['programIds' => [$this->if], 'type' => 'PKS', 'academicYearId' => $this->y2526, 'status' => null], $result['filter']);
        $this->assertSame(2, $result['summary']['total']);
        // Sumbu tahun tetap dari seluruh data; prodi yang tidak dicentang tetap tampil di kontribusi.
        $this->assertSame([2022, 2023, 2024, 2025, 2026], array_column($result['summary']['byYear'], 'id'));
        $this->assertSame(['S1 Informatika' => 2, 'S1 Manajemen Rekayasa' => 1, 'S1 Sistem Informasi' => 1], $this->values($result['contribution']));

        $empty = $this->muat(['programIds' => [$this->mr], 'status' => 'expiring']);
        $this->assertSame([0, [], [], []], [$empty['summary']['total'], $empty['topPartners'], $empty['contribution'], $empty['mapCounts']]);
        $this->assertSame(['total' => 0, 'items' => []], $empty['crossProgram']);
    }

    public function test_batas_prodi_per_peran(): void
    {
        $kaprodi = $this->user('kaprodi', $this->if);
        $result = $this->muat(['programIds' => [$this->mr]], $kaprodi);   // meminta prodi lain
        $this->assertSame([$this->if], $result['filter']['programIds']);
        $this->assertSame(4, $result['summary']['total']);
        $this->assertNotContains($this->mitra['Gama'], array_column($result['mapCounts'], 'partnerId'));
        // Sumbu tahun hanya dari naskah yang boleh dilihat: 2026 (MoU Epsilon) tidak ikut.
        $this->assertSame([2022, 2023, 2024, 2025], array_column($result['summary']['byYear'], 'id'));

        $dekan = $this->muat([], $this->user('dekan', faculty: $this->fite));
        $this->assertEqualsCanonicalizing([$this->if, $this->si], $dekan['filter']['programIds']);
        $this->assertSame(5, $dekan['summary']['total']);
        $this->assertSame(7, $this->muat([], $this->user('wr'))['summary']['total']);

        foreach ([(string) Str::uuid(), $this->user(null), ''] as $unknown) {
            $this->assertSame(['ok' => false, 'message' => ProdiScope::UNKNOWN_MESSAGE, 'errors' => []], $this->muat([], $unknown));
        }
    }

    private function rincian(mixed $filter, mixed $page, ?string $userId = null): array
    {
        return Livewire::test(AnalysisLivewire::class, ['role' => $userId === null ? 'admin' : 'user', 'title' => 'Analisis', 'actingUserId' => $userId])
            ->call('muatRincian', $filter, $page)->effects['returns'][0];
    }

    public function test_tabel_rincian_per_halaman(): void
    {
        $results = $this->muat(['status' => 'expired'])['results'];
        $this->assertSame([2, 1, 10, 1], [$results['total'], $results['page'], $results['perPage'], $results['lastPage']]);
        $this->assertSame(['PKS Delta', 'MoU Beta'], array_column($results['items'], 'title'));   // tanggal mulai terbaru dulu
        $this->assertSame(['id' => $this->naskah['PKS Delta'], 'type' => 'PKS', 'number' => DB::table('naskah')->where('id', $this->naskah['PKS Delta'])->value('nomor_dokumen'),
            'title' => 'PKS Delta', 'partner' => 'Delta', 'status' => 'expired', 'startDate' => '2024-02-01', 'endDate' => '2025-02-01', 'programNames' => ['S1 Informatika']], $results['items'][0]);

        foreach (range(1, 16) as $n) {
            $this->naskah('PKS', "PKS tambahan {$n}", 'Gama', '2023-01-01', null, [$this->mr]);   // total 23 naskah
        }
        $first = $this->muat()['results'];
        $pages = [$first['items'], $this->rincian([], 2)['results']['items'], $this->rincian([], '3')['results']['items']];
        $this->assertSame([23, 3], [$first['total'], $first['lastPage']]);
        $this->assertSame([10, 10, 3], array_map('count', $pages));
        $this->assertCount(23, array_unique(array_column(array_merge(...$pages), 'id')));   // tidak ada yang dobel atau terlewat

        // Di luar jangkauan = halaman terakhir; hasil kosong tetap halaman 1.
        $this->assertSame(3, $this->rincian([], 99)['results']['page']);
        $this->assertSame(['items' => [], 'total' => 0, 'page' => 1, 'perPage' => 10, 'lastPage' => 1], $this->rincian(['type' => 'IA'], 5)['results']);
    }

    public function test_tabel_rincian_dibatasi_prodi_dan_divalidasi(): void
    {
        $kaprodi = $this->user('kaprodi', $this->if);
        $results = $this->rincian(['programIds' => [$this->mr]], 1, $kaprodi)['results'];
        $this->assertSame(4, $results['total']);
        $this->assertNotContains('PKS Gama', array_column($results['items'], 'title'));

        $this->assertSame(['ok' => false, 'message' => ProdiScope::UNKNOWN_MESSAGE, 'errors' => []], $this->rincian([], 1, (string) Str::uuid()));
        $this->assertSame('Filter tidak valid.', $this->rincian(['type' => 'Semua'], 1)['message']);
        foreach ([0, -1, 'dua', null, [1]] as $page) {
            $this->assertSame('Halaman tidak valid.', $this->rincian([], $page)['message']);
        }
    }

    public function test_filter_tidak_valid_ditolak(): void
    {
        $cases = [
            'programIds.0' => ['programIds' => ['bukan-uuid']],
            'programIds' => ['programIds' => $this->if],
            'type' => ['type' => 'Semua'],
            'academicYearId' => ['academicYearId' => 999999999999],
            'status' => ['status' => ['active']],
        ];
        foreach ($cases as $key => $filter) {
            $result = $this->muat($filter);
            $this->assertFalse($result['ok'], $key);
            $this->assertSame('Filter tidak valid.', $result['message']);
            $this->assertArrayHasKey($key, $result['errors']);
        }
        $this->assertFalse($this->muat('Semua')['ok']);
    }

    public function test_angka_sama_dengan_summarize_dan_ekspor_excel(): void
    {
        $analytics = app(NaskahAnalyticsService::class);
        $this->loginAdminUji();

        foreach ([
            [],
            ['type' => 'PKS'],
            ['programIds' => [$this->if, $this->mr]],
            ['academicYearId' => $this->y2526],
            ['academicYearId' => $this->y2425, 'status' => 'expired'],
            ['programIds' => [$this->si], 'type' => 'MoU', 'academicYearId' => $this->y2526, 'status' => 'active'],
        ] as $index => $filter) {
            $summary = $this->muat($filter)['summary'];

            if (! isset($filter['academicYearId'])) {
                $old = $analytics->summarize($analytics->documents(), ['programIds' => $filter['programIds'] ?? [], 'type' => $filter['type'] ?? null, 'year' => null], now());
                foreach (['total', 'active', 'expiring', 'expired', 'byType', 'byYear'] as $key) {
                    $this->assertSame($old[$key], $summary[$key], "skenario {$index}: {$key}");
                }
            }

            $this->get('/modul-c/ekspor/naskah?'.http_build_query(array_filter([
                'prodi' => $filter['programIds'] ?? null, 'jenis' => $filter['type'] ?? null,
                'tahun_akademik' => $filter['academicYearId'] ?? null, 'status' => $filter['status'] ?? null,
            ])))->assertOk();
            $rows = DB::table('export_logs')->where('export_type', 'EXCEL_NASKAH')->count();
            $this->assertSame($index + 1, $rows);
            $this->assertSame($summary['total'], (int) DB::table('export_logs')->where('export_type', 'EXCEL_NASKAH')->sum('row_count') - ($previous ?? 0), "skenario {$index}: ekspor");
            $previous = (int) DB::table('export_logs')->where('export_type', 'EXCEL_NASKAH')->sum('row_count');
        }
    }

    public function test_pilihan_jenis_dikirim_di_props(): void
    {
        $this->loginAdminUji();
        $props = json_decode(html_entity_decode(Str::betweenFirst($this->get('/admin/analisis')->assertOk()->getContent(), 'data-props="', '"')), true);
        $this->assertSame(['MoU', 'PKS', 'IA'], $props['typeOptions']);
        $this->assertSame(['LoI', 'MoU', 'PKS', 'CA', 'IA'], app(NaskahAnalyticsService::class)->typeOptions([['type' => 'CA'], ['type' => 'LoI']]));
    }
}
