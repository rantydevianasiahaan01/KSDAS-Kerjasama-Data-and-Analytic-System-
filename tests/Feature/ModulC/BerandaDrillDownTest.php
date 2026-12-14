<?php

namespace Tests\Feature\ModulC;

use App\Livewire\Ksdas\ModulC\AnalysisLivewire;
use App\Livewire\Ksdas\ModulC\AnalyticsDashboardLivewire;
use App\Services\ModulC\AmiService;
use App\Services\ModulC\ProdiScope;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Feature\ModulC\Concerns\BuatDataNaskah;
use Tests\Feature\ModulC\Concerns\LoginUji;
use Tests\TestCase;

/**
 * S5-01: chart hitungan SPMI/AMI di Beranda, "Lihat Detail" ke Analisis,
 * dan batas drill-down per peran.
 */
class BerandaDrillDownTest extends TestCase
{
    use BuatDataNaskah;
    use LoginUji;
    use RefreshDatabase;

    private const RAW_OK = ['kerjasama_internasional' => 3, 'kerjasama_nasional' => 7, 'kerjasama_lokal' => 2, 'mitra_mbkm' => 4, 'total_mitra' => 20,
        'kerjasama_ts' => 12, 'kerjasama_ts_lalu' => 10, 'mou_ditindaklanjuti' => 5, 'total_mou' => 10];

    private string $fite;

    private string $if;

    private string $si;

    private string $mr;

    private int $lalu;

    private int $kini;

    /** @var array<string, string> */
    private array $users = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->kosongkanTahunAkademik();

        $this->fite = $this->faculty('FITE');
        $fti = $this->faculty('FTI');
        $this->if = $this->prodi('S1-IF', 'S1 Informatika', $this->fite);
        $this->si = $this->prodi('S1-SI', 'S1 Sistem Informasi', $this->fite);
        $this->mr = $this->prodi('S1-MR', 'S1 Manajemen Rekayasa', $fti);

        $this->lalu = DB::table('academic_years')->insertGetId(['name' => '2024/2025', 'start_date' => '2024-08-01', 'end_date' => '2025-07-31']);
        $this->kini = DB::table('academic_years')->insertGetId(['name' => '2025/2026', 'start_date' => '2025-08-01', 'end_date' => '2026-07-31']);

        $this->users = [
            'dekan' => $this->user('dekan', faculty: $this->fite),
            'kaprodi' => $this->user('kaprodi', prodi: $this->if),
            'dosen' => $this->user('dosen', prodi: $this->si),
            'wr' => $this->user('wr'),
            'dekanTanpa' => $this->user('dekan'),
            'dosenTanpa' => $this->user('dosen'),
        ];

        $mitra = $this->mitraUji('Mitra Uji');
        $this->naskah('MoU IF', $mitra, [$this->if]);
        $this->naskah('PKS SI', $mitra, [$this->si]);
        $this->naskah('IA MR', $mitra, [$this->mr]);

        // Tahun lalu: IF saja. Tahun ini: institusi, IF (tercapai semua), SI (tren 0%), MR.
        $this->ami($this->if, $this->lalu, [...self::RAW_OK, 'kerjasama_internasional' => 0]);
        $this->ami(null, $this->kini, self::RAW_OK);
        $this->ami($this->if, $this->kini, self::RAW_OK);
        $this->ami($this->si, $this->kini, [...self::RAW_OK, 'kerjasama_ts' => 10]);
        $this->ami($this->mr, $this->kini, self::RAW_OK);
    }

    private function faculty(string $name): string
    {
        $id = (string) Str::uuid();
        DB::table('faculties')->insert(['id' => $id, 'name' => $name]);

        return $id;
    }

    private function prodi(string $kode, string $name, string $faculty): string
    {
        $id = (string) Str::uuid();
        DB::table('prodi')->insert(['id' => $id, 'faculty_id' => $faculty, 'name' => $name, 'kode' => $kode]);

        return $id;
    }

    private function user(string $role, ?string $prodi = null, ?string $faculty = null): string
    {
        $id = (string) Str::uuid();
        DB::table('users')->insert(['id' => $id, 'email' => "{$role}-{$id}@uji.test", 'password_hash' => 'x', 'is_active' => true,
            'role_id' => DB::table('roles')->where('name', $role)->value('id'), 'prodi_id' => $prodi, 'faculty_id' => $faculty]);

        return $id;
    }

    private function naskah(string $judul, int $mitra, array $prodi): void
    {
        $id = $this->naskahUji(['jenis' => 'MoU', 'judul' => $judul, 'mitra_id' => $mitra, 'tgl_mulai' => '2025-01-01']);
        foreach ($prodi as $prodiId) {
            DB::table('naskah_prodi')->insert(['naskah_id' => $id, 'prodi_id' => $prodiId]);
        }
    }

    private function ami(?string $prodiId, int $yearId, array $raw): void
    {
        $service = app(AmiService::class);
        $service->import(['rows' => [[
            'kodeProdi' => $prodiId === null ? AmiService::INSTITUSI : 'X',
            'prodiId' => $prodiId,
            'academicYearId' => $yearId,
            'values' => $service->calculate($raw),
        ]]], null);
    }

    private function dashboard(?string $userId = null, string $role = 'user')
    {
        return Livewire::test(AnalyticsDashboardLivewire::class, ['role' => $role, 'title' => 'Beranda', 'actingUserId' => $userId]);
    }

    private function props($component): array
    {
        return json_decode(html_entity_decode(Str::betweenFirst($component->html(), 'data-props="', '"')), true);
    }

    /** @return array{path: string, prodi: list<string>, query: list<string>} */
    private function link(string $url): array
    {
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        return ['path' => parse_url($url, PHP_URL_PATH), 'prodi' => $query['prodi'] ?? [], 'query' => array_keys($query)];
    }

    /** @return list<string> judul naskah hasil Generate tanpa filter di halaman Analisis (null = admin) */
    private function analysisTitles(?string $userId = null): array
    {
        $result = Livewire::test(AnalysisLivewire::class, ['role' => $userId === null ? 'admin' : 'user', 'title' => 'Analisis', 'actingUserId' => $userId])
            ->call('muat', [])->effects['returns'][0];

        return array_column($result['results']['items'], 'title');
    }

    private function analysisProps(string $url): array
    {
        $html = $this->get($url)->assertOk()->getContent();

        return json_decode(html_entity_decode(Str::betweenFirst($html, 'data-props="', '"')), true);
    }

    public function test_batas_prodi_per_peran(): void
    {
        $scope = app(ProdiScope::class);

        $this->assertNull($scope->allowedProgramIds(null));
        $this->assertNull($scope->allowedProgramIds($this->users['wr']));
        $this->assertEqualsCanonicalizing([$this->if, $this->si], $scope->allowedProgramIds($this->users['dekan']));
        $this->assertSame([$this->if], $scope->allowedProgramIds($this->users['kaprodi']));
        $this->assertSame([$this->si], $scope->allowedProgramIds($this->users['dosen']));

        $this->assertSame([], $scope->allowedProgramIds($this->users['dekanTanpa']));
        $this->assertSame('Akun dekan belum terhubung ke fakultas.', $scope->message($this->users['dekanTanpa']));
        $this->assertSame('Akun dosen belum terhubung ke prodi.', $scope->message($this->users['dosenTanpa']));
        $this->assertNull($scope->message($this->users['dekan']));

        // Pilihan di luar batas diganti batas itu; pilihan di dalam batas dipertahankan.
        $this->assertSame([$this->si], $scope->narrow([$this->si, $this->mr], [$this->if, $this->si]));
        $this->assertSame([$this->if, $this->si], $scope->narrow([$this->mr], [$this->if, $this->si]));
    }

    public function test_chart_ami_admin_menampilkan_institusi_dan_semua_prodi(): void
    {
        $ami = $this->props($this->dashboard(role: 'admin'))['ami'];

        $this->assertSame(['id' => $this->kini, 'name' => '2025/2026'], $ami['academicYear']);
        $this->assertSame(['2025/2026', '2024/2025'], array_column($ami['academicYears'], 'name'));
        $this->assertSame('Institusi', $ami['main']['label']);
        $this->assertSame([6, 6, 'TERCAPAI'], [$ami['main']['achieved'], $ami['main']['total'], $ami['main']['status']]);
        $this->assertSame(['IND-1', 'IND-2', 'IND-3', 'IND-4', 'IND-5', 'IND-6'], array_column($ami['main']['indicators'], 'code'));
        $this->assertEquals(['>', 0, 20, true], [$ami['main']['indicators'][4]['targetOperator'], $ami['main']['indicators'][4]['targetValue'],
            $ami['main']['indicators'][4]['value'], $ami['main']['indicators'][4]['tercapai']]);

        $this->assertSame(['S1 Informatika', 'S1 Manajemen Rekayasa', 'S1 Sistem Informasi'], array_column($ami['byProdi'], 'name'));
        $this->assertSame([6, 6, 5], array_column($ami['byProdi'], 'achieved'));   // SI: tren 0% belum tercapai

        // "Lihat Detail": ke /admin/analisis; per prodi membawa prodi[] untuk drill-down.
        $this->assertSame(['path' => '/admin/analisis', 'prodi' => [], 'query' => []], $this->link($ami['detailUrl']));
        $this->assertSame([$this->mr], $this->link($ami['byProdi'][1]['detailUrl'])['prodi']);
    }

    public function test_chart_ami_kaprodi_hanya_prodinya_dan_bisa_ganti_tahun(): void
    {
        $kaprodi = $this->users['kaprodi'];
        $ami = $this->props($this->dashboard($kaprodi))['ami'];

        $this->assertSame('S1 Informatika', $ami['main']['label']);
        $this->assertSame([$this->if], array_column($ami['byProdi'], 'prodiId'));
        // Identitas tidak dibawa di alamat (tanpa ?sebagai=); halaman Analisis membaca pengguna login.
        $this->assertSame(['path' => '/analisis', 'prodi' => [$this->if], 'query' => ['prodi']], $this->link($ami['detailUrl']));

        $previous = $this->dashboard($kaprodi)->call('muatAmi', $this->lalu)->effects['returns'][0];
        $this->assertTrue($previous['ok']);
        $this->assertSame('2024/2025', $previous['ami']['academicYear']['name']);
        $this->assertSame(5, $previous['ami']['main']['achieved']);   // IND-1 = 0 tahun lalu

        $this->dashboard($kaprodi)->call('muatAmi', 'abc')
            ->assertReturned(fn ($result) => $result['ok'] === false && $result['message'] === 'Tahun akademik tidak valid.');
    }

    public function test_dekan_melihat_prodi_di_fakultasnya_tanpa_terkunci(): void
    {
        $props = $this->props($this->dashboard($this->users['dekan']));

        $this->assertSame(['S1 Informatika', 'S1 Sistem Informasi'], array_column($props['options']['programs'], 'name'));
        $this->assertSame([], $props['options']['lockedProgramIds']);
        $this->assertNull($props['ami']['main']);   // beberapa prodi: tanpa satu angka gabungan
        $this->assertSame(['S1 Informatika', 'S1 Sistem Informasi'], array_column($props['ami']['byProdi'], 'name'));
        $this->assertSame(2, $props['dashboard']['summary']['total']);   // naskah MR tidak ikut

        // Tab per prodi masing-masing punya "Lihat Detail".
        $tabs = $props['dashboard']['tabs'];
        $this->assertSame(['S1 Informatika', 'S1 Sistem Informasi'], array_column($tabs, 'name'));
        $this->assertSame([$this->si], $this->link($tabs[1]['detailUrl'])['prodi']);

        // Memilih prodi fakultas lain dikembalikan ke batas dekan.
        $result = $this->dashboard($this->users['dekan'])->call('muat', ['programIds' => [$this->mr]])->effects['returns'][0];
        $this->assertEqualsCanonicalizing([$this->if, $this->si], $result['filter']['programIds']);
    }

    public function test_pengguna_tanpa_prodi_atau_fakultas_tidak_menerima_chart(): void
    {
        $props = $this->props($this->dashboard($this->users['dekanTanpa']));

        $this->assertNull($props['ami']);
        $this->assertSame('Akun dekan belum terhubung ke fakultas.', $props['message']);
        $this->assertSame(['ok' => false, 'message' => 'Akun dosen belum terhubung ke prodi.', 'errors' => []],
            $this->dashboard($this->users['dosenTanpa'])->call('muatAmi')->effects['returns'][0]);
    }

    public function test_lihat_detail_membuka_analisis_dengan_prodi_terpilih_sesuai_peran(): void
    {
        // Admin: prodi drill-down tercentang tapi tidak terkunci.
        $this->loginAdminUji();
        $admin = $this->analysisProps('/admin/analisis?prodi[]='.$this->si);
        $this->assertSame([$this->si], $admin['defaultProgramIds']);
        $this->assertSame([], $admin['lockedProgramIds']);
        $this->assertCount(3, $this->analysisTitles());

        // Prodi yang tidak dikenal / bukan UUID diabaikan.
        $this->assertSame([], $this->analysisProps('/admin/analisis?prodi[]='.Str::uuid().'&prodi[]=x')['defaultProgramIds']);

        // Dekan: drill-down ke prodi di luar fakultas dikembalikan ke prodi fakultasnya.
        $this->loginUji($this->users['dekan']);
        $dekan = $this->analysisProps('/analisis?prodi[]='.$this->mr);
        $this->assertEqualsCanonicalizing([$this->if, $this->si], $dekan['defaultProgramIds']);
        $this->assertEqualsCanonicalizing(['MoU IF', 'PKS SI'], $this->analysisTitles($this->users['dekan']));

        // Kaprodi: tetap prodinya sendiri dan terkunci, walau alamat diubah tangan.
        $this->loginUji($this->users['kaprodi']);
        $kaprodi = $this->analysisProps('/analisis?prodi[]='.$this->si);
        $this->assertSame([$this->if], $kaprodi['defaultProgramIds']);
        $this->assertSame([$this->if], $kaprodi['lockedProgramIds']);
        $this->assertSame(['MoU IF'], $this->analysisTitles($this->users['kaprodi']));
    }

    public function test_ekspor_mengikuti_batas_peran_baru(): void
    {
        $this->loginUji($this->users['dekan']);
        $this->get('/modul-c/ekspor/naskah')->assertOk();
        $this->assertEqualsCanonicalizing([$this->if, $this->si], json_decode(DB::table('export_logs')->value('filters'), true)['programIds']);
        // Log ekspor mencatat pengguna login yang ada di tabel users.
        $this->assertSame($this->users['dekan'], DB::table('export_logs')->value('user_id'));

        $this->loginUji($this->users['dosenTanpa']);
        $this->get('/modul-c/ekspor/naskah')->assertStatus(403);
        // Ekspor capaian AMI hanya untuk Admin (S5-04 lanjutan).
        $this->loginUji($this->users['dosen']);
        $this->get('/modul-c/ekspor/ami')->assertStatus(403);

        // Admin login (id tidak ada di tabel users): data tidak dibatasi, user_id log = null (FK aman).
        $this->loginAdminUji();
        $this->get('/modul-c/ekspor/ami?prodi='.$this->si)->assertOk();
        $log = DB::table('export_logs')->where('export_type', 'EXCEL_AMI')->first(['row_count', 'user_id']);
        $this->assertSame(1, $log->row_count);   // hanya SI tahun ini
        $this->assertNull($log->user_id);
    }
}
