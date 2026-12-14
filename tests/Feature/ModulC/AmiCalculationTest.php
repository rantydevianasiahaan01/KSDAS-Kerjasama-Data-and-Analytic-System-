<?php

namespace Tests\Feature\ModulC;

use App\Livewire\Ksdas\ModulC\AmiImportLivewire;
use App\Services\ModulC\AmiAnalysisService;
use App\Services\ModulC\AmiCalculationService;
use App\Services\ModulC\AmiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Feature\ModulC\Concerns\BuatDataNaskah;
use Tests\TestCase;

/**
 * S5-02: kalkulasi otomatis 6 indikator AMI, MoU unik, carry-over & retensi naskah aktif.
 *
 * TS = 2025/2026 (2025-08-01 s.d. 2026-07-31), TS-1 = 2024/2025.
 *   #1 MoU  PT A (nasional)        2023-01-01 s.d. 2027-01-01  IF, SI   aktif TS & TS-1, carry-over
 *   #2 PKS  PT A, turunan #1       2025-09-01 s.d. 2026-09-01  IF
 *   #3 PKS  PT A, turunan #1, magang (MBKM)  2025-10-01, tanpa tgl berakhir  IF
 *   #4 MoU  Univ B (internasional) 2025-09-01, tanpa batas     SI
 *   #5 IA   Univ B, DRAFT (belum terbit)                        SI   tidak dihitung
 *   #6 MoU  CV C (lokal)           2022-01-01 s.d. 2025-06-30  IF   hanya TS-1
 *   #7 PKS  CV C                   2024-09-01 s.d. 2025-03-01  IF   hanya TS-1
 *
 * Tabel naskah/mitra Modul B (09/12): status_validasi "ditolak" diganti Draft; mitra dobel "PT. A" dihapus
 * karena Modul B menolak nama mitra kembar (indeks unik lower(btrim(nama))). IA Draft boleh tanpa induk.
 */
class AmiCalculationTest extends TestCase
{
    use BuatDataNaskah;
    use RefreshDatabase;

    private string $if;

    private string $si;

    private int $ts;

    /** @var array<int, int> nomor naskah => naskah_id */
    private array $n = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-06-15');   // di dalam 2025/2026
        $this->kosongkanTahunAkademik();

        $faculty = (string) Str::uuid();
        DB::table('faculties')->insert(['id' => $faculty, 'name' => 'FITE']);
        $this->if = $this->prodi('S1-IF', 'S1 Informatika', $faculty);
        $this->si = $this->prodi('S1-SI', 'S1 Sistem Informasi', $faculty);

        DB::table('academic_years')->insert(['name' => '2024/2025', 'start_date' => '2024-08-01', 'end_date' => '2025-07-31']);
        $this->ts = DB::table('academic_years')->insertGetId(['name' => '2025/2026', 'start_date' => '2025-08-01', 'end_date' => '2026-07-31']);

        $a = $this->mitraUji('PT A', 'Nasional');
        $b = $this->mitraUji('Univ B', 'Internasional');
        $c = $this->mitraUji('CV C', 'Lokal/Wilayah');

        $this->n[1] = $this->naskah('MoU', $a, '2023-01-01', '2027-01-01', [$this->if, $this->si]);
        $this->n[2] = $this->naskah('PKS', $a, '2025-09-01', '2026-09-01', [$this->if], parent: $this->n[1]);
        $this->n[3] = $this->naskah('PKS', $a, '2025-10-01', null, [$this->if], parent: $this->n[1], mbkm: true);
        $this->n[4] = $this->naskah('MoU', $b, '2025-09-01', null, [$this->si], unlimited: true);
        $this->n[5] = $this->naskah('IA', $b, '2025-11-01', '2026-11-01', [$this->si], status: 'Draft');
        $this->n[6] = $this->naskah('MoU', $c, '2022-01-01', '2025-06-30', [$this->if]);
        $this->n[7] = $this->naskah('PKS', $c, '2024-09-01', '2025-03-01', [$this->if]);
    }

    private function prodi(string $kode, string $name, string $faculty): string
    {
        $id = (string) Str::uuid();
        DB::table('prodi')->insert(['id' => $id, 'faculty_id' => $faculty, 'name' => $name, 'kode' => $kode]);

        return $id;
    }

    /** @param  ?list<string>  $tridharma  null = bawaan helper (Pendidikan); [] = tanpa Tri Dharma */
    private function naskah(string $jenis, int $mitra, string $mulai, ?string $berakhir, array $prodi, ?int $parent = null, bool $mbkm = false, bool $unlimited = false, string $status = 'Aktif', ?array $tridharma = null): int
    {
        $id = $this->naskahUji(['jenis' => $jenis, 'mitra_id' => $mitra, 'tgl_mulai' => $mulai, 'tgl_berakhir' => $berakhir,
            'induk_id' => $parent, 'is_magang' => $mbkm, 'is_tanpa_batas_waktu' => $unlimited, 'status' => $status,
            ...($tridharma !== null ? ['tridharma' => $tridharma] : [])]);
        foreach ($prodi as $prodiId) {
            DB::table('naskah_prodi')->insert(['naskah_id' => $id, 'prodi_id' => $prodiId]);
        }

        return $id;
    }

    private function calculate(): array
    {
        return app(AmiCalculationService::class)->calculate($this->ts);
    }

    private function entity(array $result, string $kode): array
    {
        return collect($result['entities'])->firstWhere('kode', $kode);
    }

    /** @return array<string, array{value: float, tercapai: bool, sumber: string}> */
    private function stored(?string $prodiId): array
    {
        return DB::table('ami_results as r')->join('ami_indicators as i', 'i.id', '=', 'r.indicator_id')
            ->where('r.academic_year_id', $this->ts)
            ->when($prodiId === null, fn ($q) => $q->whereNull('r.prodi_id'), fn ($q) => $q->where('r.prodi_id', $prodiId))
            ->get(['i.code', 'r.value', 'r.is_tercapai', 'r.sumber'])
            ->mapWithKeys(fn ($row) => [$row->code => ['value' => (float) $row->value, 'tercapai' => (bool) $row->is_tercapai, 'sumber' => $row->sumber]])
            ->all();
    }

    public function test_angka_mentah_institusi_dan_per_prodi(): void
    {
        $result = $this->calculate();

        $this->assertSame(['id' => $this->ts, 'name' => '2025/2026'], $result['academicYear']);
        $this->assertSame(['INSTITUSI', 'S1-IF', 'S1-SI'], array_column($result['entities'], 'kode'));

        // Institusi: naskah TS = #1 #2 #3 #4 (#5 Draft, #6 #7 sudah berakhir). Mitra PT A (3 naskah) dihitung sekali.
        $this->assertSame([
            'kerjasama_internasional' => 1, 'kerjasama_nasional' => 3, 'kerjasama_lokal' => 0,
            'total_mitra' => 2, 'mitra_mbkm' => 1, 'kerjasama_ts' => 4, 'kerjasama_ts_lalu' => 3,
            'total_mou' => 2, 'mou_ditindaklanjuti' => 1,
        ], $this->entity($result, 'INSTITUSI')['raw']);

        $this->assertSame([
            'kerjasama_internasional' => 0, 'kerjasama_nasional' => 3, 'kerjasama_lokal' => 0,
            'total_mitra' => 1, 'mitra_mbkm' => 1, 'kerjasama_ts' => 3, 'kerjasama_ts_lalu' => 3,
            'total_mou' => 1, 'mou_ditindaklanjuti' => 1,
        ], $this->entity($result, 'S1-IF')['raw']);

        $this->assertSame([
            'kerjasama_internasional' => 1, 'kerjasama_nasional' => 1, 'kerjasama_lokal' => 0,
            'total_mitra' => 2, 'mitra_mbkm' => 0, 'kerjasama_ts' => 2, 'kerjasama_ts_lalu' => 1,
            'total_mou' => 2, 'mou_ditindaklanjuti' => 1,
        ], $this->entity($result, 'S1-SI')['raw']);
    }

    public function test_nilai_dan_status_tersimpan_dengan_sumber_kalkulasi(): void
    {
        $result = $this->calculate();

        $institusi = $this->stored(null);
        $this->assertSame(50.0, $institusi['IND-4']['value']);
        $this->assertSame(33.33, $institusi['IND-5']['value']);
        $this->assertSame([50.0, true], [$institusi['IND-6']['value'], $institusi['IND-6']['tercapai']]);   // ≥ 45%
        $this->assertSame(['KALKULASI'], array_values(array_unique(array_column($institusi, 'sumber'))));
        $this->assertSame([3, 'BELUM_TERCAPAI'], [$this->entity($result, 'INSTITUSI')['achieved'], $this->entity($result, 'INSTITUSI')['status']]);

        // IF: jumlah naskah TS sama dengan TS-1 -> tren 0% belum tercapai (> 0%, SRS 3.2.16).
        $if = $this->stored($this->if);
        $this->assertSame([0.0, false], [$if['IND-5']['value'], $if['IND-5']['tercapai']]);
        $this->assertSame(100.0, $if['IND-6']['value']);

        $this->assertSame(18, DB::table('ami_results')->count());   // 6 indikator x (institusi + 2 prodi)
    }

    /**
     * H1 (keputusan PM 14/12): naskah tanpa Tri Dharma tidak dihitung, PKS tidak mewarisi Tri Dharma MoU induknya,
     * tetapi PKS tanpa Tri Dharma tetap menjadikan MoU induknya "ditindaklanjuti".
     *   + MoU  PT D (lokal) 2025-09-01 s.d. 2027-09-01  SI  ber-Tri Dharma
     *   + PKS  PT D, turunan MoU D, 2025-10-01 s.d. 2026-10-01  SI  TANPA Tri Dharma
     */
    public function test_naskah_tanpa_tridharma_tidak_dihitung_tetapi_tetap_tindak_lanjut(): void
    {
        $d = $this->mitraUji('PT D', 'Lokal/Wilayah');
        $mou = $this->naskah('MoU', $d, '2025-09-01', '2027-09-01', [$this->si]);
        $pks = $this->naskah('PKS', $d, '2025-10-01', '2026-10-01', [$this->si], parent: $mou, tridharma: []);

        $result = $this->calculate();
        $si = $this->entity($result, 'S1-SI')['raw'];

        // Lokal hanya MoU D (PKS tidak ikut walau induknya ber-Tri Dharma); MoU D ditindaklanjuti oleh PKS tanpa Tri Dharma.
        $this->assertSame(
            ['kerjasama_lokal' => 1, 'total_mitra' => 3, 'kerjasama_ts' => 3, 'total_mou' => 3, 'mou_ditindaklanjuti' => 2],
            array_intersect_key($si, array_flip(['kerjasama_lokal', 'total_mitra', 'kerjasama_ts', 'total_mou', 'mou_ditindaklanjuti'])),
        );
        $this->assertSame(1, $result['withoutTridharma']);

        // Tab carry-over memakai aturan yang sama.
        $carryover = array_column(app(AmiAnalysisService::class)->carryover($this->si, $this->ts)['documents'], 'id');
        $this->assertContains($mou, $carryover);
        $this->assertNotContains($pks, $carryover);

        $this->artisan('ami:hitung', ['tahun' => '2025/2026'])
            ->expectsOutputToContain('1 naskah aktif di TS ini tidak dihitung karena belum punya kategori Tri Dharma.')
            ->assertExitCode(0);
    }

    /** C1 (keputusan PM 13/12): IND-4 dan badge MBKM di drawer membaca is_magang; flag lama is_pembelajaran_luar_kampus diabaikan. */
    public function test_ind4_memakai_is_magang_bukan_flag_lama(): void
    {
        DB::table('naskah')->where('id', $this->n[4])->update(['is_pembelajaran_luar_kampus' => true]);   // Univ B: hanya flag lama

        $this->assertSame(1, $this->entity($this->calculate(), 'INSTITUSI')['raw']['mitra_mbkm']);   // hanya PT A (#3 magang)

        $evidence = app(AmiAnalysisService::class)->evidence(AmiAnalysisService::INSTITUSI, $this->ts, 'IND-4');
        $this->assertSame([[$this->n[3], true]], array_map(fn ($doc) => [$doc['id'], $doc['mbkm']], $evidence['documents']));
        $this->assertStringContainsString('naskah.is_magang', DB::table('ami_indicators')->where('code', 'IND-4')->value('formula_note'));
    }

    /** Migrasi N3: hasil lama berpenyebut 0 (0% atau 100%) menjadi kosong; hasil lain tidak berubah. */
    public function test_migrasi_mengosongkan_hasil_lama_yang_penyebutnya_nol(): void
    {
        $this->calculate();
        $ami = app(AmiService::class);
        $raw = [...array_fill_keys(array_keys(AmiService::INPUTS), 0), 'kerjasama_ts' => 3];
        $ami->store($this->if, $this->ts, $ami->calculate($raw), AmiService::SOURCE_IMPORT, null);
        $value = fn (?string $prodiId) => DB::table('ami_results as r')->join('ami_indicators as i', 'i.id', '=', 'r.indicator_id')
            ->where('r.academic_year_id', $this->ts)
            ->when($prodiId === null, fn ($q) => $q->whereNull('r.prodi_id'), fn ($q) => $q->where('r.prodi_id', $prodiId))
            ->orderBy('i.code')->get(['i.code', 'r.value', 'r.is_tercapai'])
            ->mapWithKeys(fn ($row) => [$row->code => [$row->value !== null ? (float) $row->value : null, (bool) $row->is_tercapai]])->all();
        $institusi = $value(null);
        $migration = require database_path('migrations/2026_12_13_000001_allow_null_ami_result_value.php');

        $migration->down();
        $this->assertSame([[0.0, false], [100.0, true], [0.0, false]], array_values(array_slice($value($this->if), 3)));

        $migration->up();
        $this->assertSame(['IND-1' => [0.0, false], 'IND-2' => [0.0, false], 'IND-3' => [0.0, false],
            'IND-4' => [null, false], 'IND-5' => [null, false], 'IND-6' => [null, false]], $value($this->if));
        $this->assertSame($institusi, $value(null));
    }

    public function test_mou_unik_dihitung_sekali_dan_naskah_tercatat_sebagai_bukti(): void
    {
        $this->calculate();

        $documents = fn (?string $prodiId, string $code) => DB::table('ami_result_documents as d')
            ->join('ami_results as r', 'r.id', '=', 'd.result_id')
            ->join('ami_indicators as i', 'i.id', '=', 'r.indicator_id')
            ->where('i.code', $code)
            ->when($prodiId === null, fn ($q) => $q->whereNull('r.prodi_id'), fn ($q) => $q->where('r.prodi_id', $prodiId))
            ->orderBy('d.naskah_id')->pluck('d.naskah_id')->map(fn ($id) => (int) $id)->all();

        // MoU #1 punya dua PKS dan dua prodi, tetap satu MoU di institusi.
        $this->assertSame([$this->n[1], $this->n[4]], $documents(null, 'IND-6'));
        $this->assertSame([$this->n[3]], $documents(null, 'IND-4'));
        $this->assertSame([$this->n[1], $this->n[2], $this->n[3]], $documents($this->if, 'IND-5'));
        $this->assertNotContains($this->n[5], $documents(null, 'IND-5'));   // Draft
    }

    public function test_carry_over_dan_retensi_otomatis(): void
    {
        DB::table('document_year_carryovers')->insert(['id' => (string) Str::uuid(), 'naskah_id' => $this->n[4], 'prodi_id' => $this->si,
            'academic_year_id' => $this->ts, 'is_auto' => false]);

        $result = $this->calculate();
        $auto = fn () => DB::table('document_year_carryovers')->where('academic_year_id', $this->ts)->where('is_auto', true)
            ->orderBy('prodi_id')->get(['naskah_id', 'prodi_id'])->map(fn ($row) => [(int) $row->naskah_id, $row->prodi_id])->all();

        // Hanya #1 yang dimulai sebelum TS dan masih aktif: terbawa ke TS untuk IF & SI.
        $this->assertEqualsCanonicalizing([[$this->n[1], $this->if], [$this->n[1], $this->si]], $auto());
        $this->assertSame(3, $result['carryovers']);   // 2 otomatis + 1 manual

        // #1 berakhir sebelum TS: carry-over otomatis hilang saat dihitung ulang; yang manual tetap.
        DB::table('naskah')->where('id', $this->n[1])->update(['tgl_berakhir' => '2025-07-01']);
        $again = $this->calculate();
        $this->assertSame([], $auto());
        $this->assertSame(1, $again['carryovers']);
        $this->assertSame(3, $this->entity($again, 'INSTITUSI')['raw']['kerjasama_ts']);
    }

    public function test_hitung_ulang_menimpa_hasil_lama_termasuk_impor(): void
    {
        $ami = app(AmiService::class);
        $ami->import(['rows' => [['kodeProdi' => 'S1-IF', 'prodiId' => $this->if, 'academicYearId' => $this->ts,
            'values' => $ami->calculate(array_fill_keys(array_keys(AmiService::INPUTS), 0))]]], null);
        $this->assertSame('IMPOR', $this->stored($this->if)['IND-1']['sumber']);

        $this->calculate();
        $this->calculate();

        $this->assertSame('KALKULASI', $this->stored($this->if)['IND-1']['sumber']);
        $this->assertSame(18, DB::table('ami_results')->count());
        $this->assertSame(1, DB::table('ami_result_documents as d')->join('ami_results as r', 'r.id', '=', 'd.result_id')
            ->whereNull('r.prodi_id')->join('ami_indicators as i', 'i.id', '=', 'r.indicator_id')->where('i.code', 'IND-4')->count());
    }

    public function test_endpoint_hitung_khusus_admin(): void
    {
        $admin = fn () => Livewire::test(AmiImportLivewire::class, ['role' => 'admin', 'title' => 'SPMI & AMI']);

        // Tanpa tahun = tahun akademik berjalan (memuat hari ini).
        $admin()->call('hitung', null)
            ->assertReturned(fn ($r) => $r['ok'] === true && $r['result']['academicYear']['name'] === '2025/2026' && count($r['result']['entities']) === 3);

        $admin()->call('hitung', 999999)->assertReturned(['ok' => false, 'message' => 'Tahun akademik tidak ditemukan.']);
        $admin()->call('hitung', 'abc')->assertReturned(['ok' => false, 'message' => 'Tahun akademik tidak ditemukan.']);

        DB::table('ami_results')->delete();
        Livewire::test(AmiImportLivewire::class, ['role' => 'user', 'title' => 'SPMI & AMI'])->call('hitung', $this->ts)
            ->assertReturned(['ok' => false, 'message' => 'Hanya admin yang dapat menghitung data AMI.']);
        $this->assertSame(0, DB::table('ami_results')->count());
    }

    public function test_perintah_terjadwal_ami_hitung(): void
    {
        $this->artisan('ami:hitung', ['tahun' => '2025/2026'])
            ->expectsOutputToContain('Data AMI 2025/2026 dihitung: 3 entitas, 2 naskah carry-over.')
            ->assertExitCode(0);
        $this->artisan('ami:hitung', ['tahun' => '1999/2000'])->assertExitCode(1);

        $this->assertSame(18, DB::table('ami_results')->where('sumber', 'KALKULASI')->count());
    }
}
