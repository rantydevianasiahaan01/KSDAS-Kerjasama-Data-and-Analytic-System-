<?php

namespace Tests\Feature\ModulC;

use App\Livewire\Ksdas\ModulC\AmiAnalysisLivewire;
use App\Models\BenefitModel;
use App\Services\ModulC\AmiCalculationService;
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
 * S5-03: data halaman penuh Analisis SPMI & AMI (rumus, 6 indikator & MoU unik,
 * drawer bukti, tren tahunan) dengan batas per peran.
 */
class AmiAnalysisTest extends TestCase
{
    use BuatDataNaskah;
    use LoginUji;
    use RefreshDatabase;

    private string $if;

    private string $si;

    private string $mr;

    private int $y2324;

    private int $y2425;

    private int $y2526;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-06-15');   // di dalam 2025/2026
        $this->kosongkanTahunAkademik();

        $fite = $this->faculty('FITE');
        $this->if = $this->prodi('S1-IF', 'S1 Informatika', $fite);
        $this->si = $this->prodi('S1-SI', 'S1 Sistem Informasi', $fite);
        $this->mr = $this->prodi('S1-MR', 'S1 Manajemen Rekayasa', $this->faculty('FTI'));

        $this->y2324 = $this->year('2023/2024', '2023-08-01', '2024-07-31');
        $this->y2425 = $this->year('2024/2025', '2024-08-01', '2025-07-31');
        $this->y2526 = $this->year('2025/2026', '2025-08-01', '2026-07-31');

        $a = $this->mitraUji('PT A', 'Nasional');
        $b = $this->mitraUji('Univ B', 'Internasional');
        $mouA = $this->naskah('MoU', 'MoU PT A', $a, '2024-09-01', '2027-09-01', [$this->if]);
        $this->naskah('PKS', 'PKS PT A', $a, '2025-09-01', '2026-09-01', [$this->if], $mouA);
        $this->naskah('MoU', 'MoU Univ B', $b, '2025-09-01', '2028-09-01', [$this->si]);

        $calculator = app(AmiCalculationService::class);
        $calculator->calculate($this->y2425);
        $calculator->calculate($this->y2526);

        // MR 2025/2026 berasal dari impor Excel (tanpa daftar naskah).
        $ami = app(AmiService::class);
        DB::transaction(fn () => $ami->store($this->mr, $this->y2526, $ami->calculate(array_fill_keys(array_keys(AmiService::INPUTS), 1)), AmiService::SOURCE_IMPORT, null));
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

    private function year(string $name, string $start, string $end): int
    {
        return DB::table('academic_years')->insertGetId(['name' => $name, 'start_date' => $start, 'end_date' => $end]);
    }

    private function naskah(string $jenis, string $judul, int $mitra, string $mulai, string $berakhir, array $prodi, ?int $parent = null): int
    {
        $id = $this->naskahUji(['jenis' => $jenis, 'judul' => $judul, 'mitra_id' => $mitra, 'tgl_mulai' => $mulai,
            'tgl_berakhir' => $berakhir, 'induk_id' => $parent]);
        foreach ($prodi as $prodiId) {
            DB::table('naskah_prodi')->insert(['naskah_id' => $id, 'prodi_id' => $prodiId]);
        }

        return $id;
    }

    private function user(string $role, ?string $prodi = null, ?string $faculty = null): string
    {
        $id = (string) Str::uuid();
        DB::table('users')->insert(['id' => $id, 'email' => "{$role}-{$id}@uji.test", 'password_hash' => 'x', 'is_active' => true,
            'role_id' => DB::table('roles')->where('name', $role)->value('id'), 'prodi_id' => $prodi, 'faculty_id' => $faculty]);

        return $id;
    }

    private function page(?string $userId = null)
    {
        return Livewire::test(AmiAnalysisLivewire::class, ['role' => $userId === null ? 'admin' : 'user', 'title' => 'Analisis SPMI & AMI', 'actingUserId' => $userId]);
    }

    private function props($component): array
    {
        return json_decode(html_entity_decode(Str::betweenFirst($component->html(), 'data-props="', '"')), true);
    }

    private function invoke($component, string $method, ...$args): array
    {
        return $component->call($method, ...$args)->effects['returns'][0];
    }

    public function test_data_awal_admin_berisi_rumus_bar_chart_dan_tren(): void
    {
        $props = $this->props($this->page());

        $this->assertSame(['IND-1', 'IND-2', 'IND-3', 'IND-4', 'IND-5', 'IND-6'], array_column($props['formulas'], 'code'));
        $this->assertSame('>', $props['formulas'][4]['targetOperator']);
        $this->assertNotEmpty($props['formulas'][5]['formula']);

        $this->assertSame(['Institusi', 'S1 Informatika', 'S1 Manajemen Rekayasa', 'S1 Sistem Informasi'], array_column($props['entities'], 'label'));
        $this->assertSame(['entity' => 'INSTITUSI', 'academicYearId' => $this->y2526], $props['selected']);

        $detail = $props['detail'];
        $this->assertTrue($detail['hasData']);
        $this->assertSame('KALKULASI', $detail['source']);
        $this->assertCount(6, $detail['indicators']);
        // MoU unik institusi 2025/2026: MoU PT A (punya PKS) & MoU Univ B (belum) -> 1 dari 2.
        $this->assertEquals(['followed' => 1, 'total' => 2, 'notFollowed' => 1, 'percent' => 50], $detail['mou']);

        // Tren: semua tahun; tahun tanpa data bernilai null (tampil "-").
        $this->assertSame(['2023/2024', '2024/2025', '2025/2026'], array_column(array_column($props['trend'], 'academicYear'), 'name'));
        $this->assertSame(array_fill_keys(['IND-1', 'IND-2', 'IND-3', 'IND-4', 'IND-5', 'IND-6'], null), $props['trend'][0]['values']);
        $this->assertNull($props['trend'][0]['achieved']);
        $this->assertEquals(1, $props['trend'][2]['values']['IND-1']);
    }

    public function test_muat_entitas_dan_tahun_lain(): void
    {
        $result = $this->invoke($this->page(), 'muat', $this->if, $this->y2425);

        $this->assertTrue($result['ok']);
        $this->assertSame(['entity' => $this->if, 'academicYearId' => $this->y2425], $result['selected']);
        $this->assertEquals(['followed' => 0, 'total' => 1, 'notFollowed' => 1, 'percent' => 0], $result['detail']['mou']);   // PKS baru 2025
        $this->assertEquals(1, $result['trend'][1]['values']['IND-2']);

        $empty = $this->invoke($this->page(), 'muat', $this->if, $this->y2324);
        $this->assertFalse($empty['detail']['hasData']);
        $this->assertNull($empty['detail']['indicators'][0]['value']);
        $this->assertNull($empty['detail']['mou']);
    }

    public function test_drawer_bukti_menampilkan_naskah_yang_dihitung(): void
    {
        $page = $this->page();

        $mou = $this->invoke($page, 'bukti', 'IND-6', 'INSTITUSI', $this->y2526);
        $this->assertSame('KALKULASI', $mou['source']);
        $this->assertSame('IND-6', $mou['indicator']['code']);
        $this->assertSame(['MoU PT A', 'MoU Univ B'], array_column($mou['documents'], 'title'));
        $this->assertSame(['S1 Informatika'], $mou['documents'][0]['programNames']);

        $this->assertSame([], $this->invoke($page, 'bukti', 'IND-4', 'INSTITUSI', $this->y2526)['documents']);

        // Hasil impor Excel tidak punya daftar naskah.
        $imported = $this->invoke($page, 'bukti', 'IND-1', $this->mr, $this->y2526);
        $this->assertSame(['ok' => true, 'source' => 'IMPOR', 'documents' => []], array_diff_key($imported, ['indicator' => 1]));

        $this->assertSame(['ok' => false, 'message' => 'Indikator tidak dikenal.'], $this->invoke($page, 'bukti', 'IND-9', 'INSTITUSI', $this->y2526));
    }

    /** S5-04: bukti kegiatan di naskah IA ikut tampil di drawer, termasuk untuk MoU leluhurnya (Modul B: MoU -> PKS -> IA). */
    public function test_drawer_bukti_memuat_bukti_kegiatan_dari_ia_turunan(): void
    {
        $mouB = (int) DB::table('naskah')->where('judul', 'MoU Univ B')->value('id');
        $mitraB = (int) DB::table('naskah')->where('id', $mouB)->value('mitra_id');
        $pksB = $this->naskah('PKS', 'PKS Riset Univ B', $mitraB, '2025-09-15', '2026-10-01', [$this->si], $mouB);
        $ia = $this->naskah('IA', 'IA Riset Univ B', $mitraB, '2025-10-01', '2026-10-01', [$this->si], $pksB);
        BenefitModel::create(['naskah_id' => $ia, 'benefit_type' => 'RISET', 'description' => 'Riset bersama', 'tanggal_manfaat' => '2026-01-15'])
            ->evidenceFiles()->create(['file_name' => 'Tautan', 'file_url' => 'https://example.com/riset.pdf', 'jenis_bukti' => 'BUKTI_PENDUKUNG', 'is_tautan' => true]);

        $documents = collect($this->invoke($this->page(), 'bukti', 'IND-6', 'INSTITUSI', $this->y2526)['documents'])->keyBy('title');

        $this->assertSame([], $documents['MoU PT A']['activities']);
        $activity = $documents['MoU Univ B']['activities'][0];
        $this->assertSame(['RISET', 'Riset bersama', 'IA Riset Univ B', 'https://example.com/riset.pdf', true],
            [$activity['type'], $activity['description'], $activity['naskahTitle'], $activity['link'], $activity['editable']]);
        // Jenis naskah sumber dikirim BE, FE tidak perlu menebak "turunan = IA".
        $this->assertSame([$ia, 'IA'], [$activity['naskahId'], $activity['naskahType']]);
    }

    /**
     * Keputusan PM 14/12: chart, drawer bukti, dan ekspor AMI terbuka untuk Admin, Pejabat ('wr'), Dekan, dan Kaprodi.
     * Isinya tetap dibatasi ProdiScope. 'dosen' bukan peran KSDAS (akun tanpa jabatan), jadi ditolak.
     */
    public function test_capaian_untuk_admin_pejabat_dekan_kaprodi(): void
    {
        $admin = $this->props($this->page());
        $this->assertTrue($admin['canViewCapaian']);
        $this->assertNotNull($admin['detail']);

        foreach (['wr' => [], 'kaprodi' => ['prodi' => $this->if], 'dekan' => ['faculty' => DB::table('prodi')->where('id', $this->if)->value('faculty_id')]] as $role => $scope) {
            $userId = $this->user($role, ...$scope);
            $props = $this->props($this->page($userId));
            $this->assertTrue($props['canViewCapaian'], $role);
            $this->assertNotNull($props['detail'], $role);
            $this->assertNotSame([], $props['trend'], $role);

            $entity = $props['entities'][0]['id'];
            $this->assertTrue($this->invoke($this->page($userId), 'muat', $entity, $this->y2526)['ok'], $role);
            $this->assertTrue($this->invoke($this->page($userId), 'bukti', 'IND-6', $entity, $this->y2526)['ok'], $role);
            $this->loginUji($userId);
            $this->get('/modul-c/ekspor/ami')->assertOk();
        }

        // Batas prodi tetap berlaku: kaprodi tidak bisa membuka angka Institusi.
        $kaprodi = $this->user('kaprodi', prodi: $this->if);
        $this->assertSame([$this->if], array_column($this->props($this->page($kaprodi))['entities'], 'id'));
        $this->assertFalse($this->invoke($this->page($kaprodi), 'muat', 'INSTITUSI', $this->y2526)['ok']);
    }

    public function test_capaian_ditolak_untuk_peran_dosen(): void
    {
        $dosen = $this->user('dosen', prodi: $this->if);
        $props = $this->props($this->page($dosen));
        $this->assertFalse($props['canViewCapaian']);
        $this->assertNull($props['detail']);   // data capaian tidak terkirim
        $this->assertSame([], $props['trend']);
        $this->assertSame([], $props['entities']);
        $this->assertNull($props['carryover']);
        $this->assertSame(ProdiScope::UNKNOWN_MESSAGE, $props['message']);
        $this->assertFalse($this->invoke($this->page($dosen), 'muatCarryover', $this->if, $this->y2526)['ok']);

        $forbidden = ['ok' => false, 'status' => 403, 'message' => 'Capaian indikator AMI hanya dapat dilihat oleh Admin, Pejabat, Dekan, dan Kaprodi.'];
        $this->assertSame($forbidden, $this->invoke($this->page($dosen), 'muat', $this->if, $this->y2526));
        $this->assertSame($forbidden, $this->invoke($this->page($dosen), 'bukti', 'IND-6', $this->if, $this->y2526));
        $this->loginUji($dosen);
        $this->get('/modul-c/ekspor/ami')->assertStatus(403);

        // Setiap penolakan tercatat di audit_logs (H5).
        $logs = DB::table('audit_logs')->orderBy('seq')->get();
        $this->assertSame(['muat', 'bukti', 'ekspor'], $logs->map(fn ($log) => json_decode($log->new_value)->action)->all());
        $this->assertSame([$this->if, $this->if, '-'], $logs->pluck('entity_id')->all());
        foreach ($logs as $log) {
            $this->assertSame(['ACCESS_DENIED', 'ami_results', $dosen], [$log->action, $log->entity_affected, $log->user_id]);
        }
    }

    public function test_penolakan_akun_di_luar_tabel_users_tetap_tercatat(): void
    {
        foreach ([(string) Str::uuid(), '12345'] as $index => $id) {
            $result = $this->invoke($this->page($id), 'muat', "bukan entitas\u{0}", $this->y2526);
            $this->assertSame(403, $result['status']);
            $log = DB::table('audit_logs')->orderByDesc('seq')->first();
            $this->assertSame([null, '-', $id], [$log->user_id, $log->entity_id, json_decode($log->new_value)->login_id]);
            $this->assertSame($index + 1, DB::table('audit_logs')->count());
        }
    }

    public function test_carryover_baru_terbawa_dan_kedaluwarsa(): void
    {
        $a = (int) DB::table('mitra')->where('nama', 'PT A')->value('id');
        $this->naskah('PKS', 'PKS Selesai 2025', $a, '2024-10-01', '2025-06-30', [$this->if]);
        $this->naskah('PKS', 'PKS Draft', $a, '2025-09-01', '2026-09-01', [$this->if]);
        DB::table('naskah')->where('judul', 'PKS Draft')->update(['status' => 'Draft']);   // belum terbit, tidak dihitung

        $carryover = $this->invoke($this->page(), 'muatCarryover', $this->if, $this->y2526)['carryover'];

        $this->assertSame(['id' => $this->y2526, 'name' => '2025/2026'], $carryover['academicYear']);
        $this->assertSame(['id' => $this->y2425, 'name' => '2024/2025'], $carryover['previousAcademicYear']);
        $this->assertSame([
            ['MoU PT A', 'TERBAWA', '2024/2025'],
            ['PKS PT A', 'BARU', '2025/2026'],
            ['PKS Selesai 2025', 'KEDALUWARSA', '2024/2025'],
        ], array_map(fn ($doc) => [$doc['title'], $doc['status'], $doc['sourceAcademicYear']['name']], $carryover['documents']));
        $this->assertSame(['type' => 'MoU', 'partner' => 'PT A', 'startDate' => '2024-09-01', 'endDate' => '2027-09-01', 'unlimited' => false],
            array_intersect_key($carryover['documents'][0], array_flip(['type', 'partner', 'startDate', 'endDate', 'unlimited'])));

        // Institusi = naskah unik semua prodi; muat() admin ikut mengirim carry-over.
        $all = $this->invoke($this->page(), 'muat', 'INSTITUSI', $this->y2526)['carryover'];
        $this->assertSame(4, count($all['documents']));
    }

    public function test_batas_peran_pada_entitas_dan_bukti(): void
    {
        $kaprodi = $this->user('kaprodi', prodi: $this->if);
        $props = $this->props($this->page($kaprodi));
        $this->assertSame([$this->if], array_column($props['entities'], 'id'));
        $this->assertSame($this->if, $props['selected']['entity']);

        // Batas prodi tetap berlaku pada tab carry-over (boleh untuk semua peran).
        $denied = ['ok' => false, 'message' => 'Anda tidak memiliki akses ke data ini.'];
        $this->assertSame($denied, $this->invoke($this->page($kaprodi), 'muatCarryover', $this->si, $this->y2526));
        $this->assertSame($denied, $this->invoke($this->page($kaprodi), 'muatCarryover', 'INSTITUSI', $this->y2526));
        $this->assertTrue($this->invoke($this->page($kaprodi), 'muatCarryover', $this->if, $this->y2526)['ok']);

        $dekan = $this->user('dekan', faculty: DB::table('prodi')->where('id', $this->if)->value('faculty_id'));
        $this->assertSame(['S1 Informatika', 'S1 Sistem Informasi'], array_column($this->props($this->page($dekan))['entities'], 'label'));
        $this->assertSame($denied, $this->invoke($this->page($dekan), 'muatCarryover', $this->mr, $this->y2526));

        $none = $this->props($this->page($this->user('kaprodi')));
        $this->assertSame([], $none['entities']);
        $this->assertNull($none['detail']);
        $this->assertSame(ProdiScope::NO_PRODI_MESSAGE, $none['message']);
    }

    public function test_tahun_tidak_valid_ditolak(): void
    {
        $expected = ['ok' => false, 'message' => 'Tahun akademik tidak ditemukan.'];

        $this->assertSame($expected, $this->invoke($this->page(), 'muat', 'INSTITUSI', 999999));
        $this->assertSame($expected, $this->invoke($this->page(), 'muat', 'INSTITUSI', 'abc'));
        $this->assertSame(['ok' => false, 'message' => 'Anda tidak memiliki akses ke data ini.'], $this->invoke($this->page(), 'muat', ['x'], $this->y2526));
    }
}
