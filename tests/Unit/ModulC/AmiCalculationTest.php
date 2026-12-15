<?php

namespace Tests\Unit\ModulC;

use App\Services\ModulC\AmiService;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * UT-03 (QA Sprint 4, US-2.13): perhitungan 6 indikator AMI dari angka mentah.
 * Tanpa database: daftar indikator dibuat di sini dengan target sesuai SRS 3.2.16.
 */
class AmiCalculationTest extends TestCase
{
    private AmiService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new AmiService;
    }

    /**
     * Target sama dengan database: seed ami_indicators (schema_modul_c_v2.sql), lalu IND-5 diubah menjadi
     * "> 0" oleh migrasi 2026_12_04_000001_set_ind5_target_greater_than_zero (keputusan PM, audit M1).
     */
    private function indicators(): Collection
    {
        return collect([
            ['IND-1', 2, '>='], ['IND-2', 6, '>='], ['IND-3', 2, '>='], ['IND-4', 17, '>='], ['IND-5', 0, '>'], ['IND-6', 45, '>='],
        ])->mapWithKeys(fn ($i) => [$i[0] => (object) ['code' => $i[0], 'target_value' => $i[1], 'target_operator' => $i[2]]]);
    }

    private function raw(array $override = []): array
    {
        return [
            'kerjasama_internasional' => 2, 'kerjasama_nasional' => 6, 'kerjasama_lokal' => 2,
            'mitra_mbkm' => 17, 'total_mitra' => 100,
            'kerjasama_ts' => 11, 'kerjasama_ts_lalu' => 10,
            'mou_ditindaklanjuti' => 45, 'total_mou' => 100,
            ...$override,
        ];
    }

    public function test_semua_indikator_tepat_di_ambang_target_dinyatakan_tercapai(): void
    {
        $result = $this->service->calculate($this->raw(), $this->indicators());

        foreach (['IND-1', 'IND-2', 'IND-3', 'IND-4', 'IND-5', 'IND-6'] as $code) {
            $this->assertTrue($result[$code]['tercapai'], "{$code} seharusnya tercapai");
        }
        $this->assertSame(17.0, $result['IND-4']['value']);
        $this->assertSame(10.0, $result['IND-5']['value']);
        $this->assertSame(45.0, $result['IND-6']['value']);
    }

    public function test_satu_angka_di_bawah_ambang_tidak_tercapai(): void
    {
        $result = $this->service->calculate($this->raw([
            'kerjasama_internasional' => 1, 'kerjasama_nasional' => 5, 'kerjasama_lokal' => 1,
            'mitra_mbkm' => 16, 'mou_ditindaklanjuti' => 44,
        ]), $this->indicators());

        foreach (['IND-1', 'IND-2', 'IND-3', 'IND-4', 'IND-6'] as $code) {
            $this->assertFalse($result[$code]['tercapai'], "{$code} seharusnya belum tercapai");
        }
    }

    /**
     * @return array<string, array{array<string, int>, string}>
     */
    public static function penyebutNol(): array
    {
        return [
            'IND-4 total mitra 0' => [['mitra_mbkm' => 0, 'total_mitra' => 0], 'IND-4'],
            'IND-6 total MoU 0' => [['mou_ditindaklanjuti' => 0, 'total_mou' => 0], 'IND-6'],
            'IND-5 TS-1 = 0 dan TS = 0' => [['kerjasama_ts' => 0, 'kerjasama_ts_lalu' => 0], 'IND-5'],
            'IND-5 TS-1 = 0 dan TS > 0' => [['kerjasama_ts' => 3, 'kerjasama_ts_lalu' => 0], 'IND-5'],
        ];
    }

    /** Keputusan PM 13/12 (N3): tanpa pembanding, nilai kosong (tampil "–") dan belum tercapai. */
    #[DataProvider('penyebutNol')]
    public function test_penyebut_nol_menghasilkan_nilai_kosong_dan_belum_tercapai(array $override, string $code): void
    {
        $result = $this->service->calculate($this->raw($override), $this->indicators());

        $this->assertNull($result[$code]['value']);
        $this->assertFalse($result[$code]['tercapai']);
    }

    public function test_persentase_dibulatkan_dua_desimal(): void
    {
        $result = $this->service->calculate($this->raw(['mitra_mbkm' => 1, 'total_mitra' => 3]), $this->indicators());

        $this->assertSame(33.33, $result['IND-4']['value']);
        $this->assertSame(1, $result['IND-4']['numerator']);
        $this->assertSame(3, $result['IND-4']['denominator']);
    }

    public function test_tren_turun_bernilai_negatif_dan_tidak_tercapai(): void
    {
        $result = $this->service->calculate($this->raw(['kerjasama_ts' => 8, 'kerjasama_ts_lalu' => 10]), $this->indicators());

        $this->assertSame(-20.0, $result['IND-5']['value']);
        $this->assertFalse($result['IND-5']['tercapai']);
    }

    /** IND-5 bertarget "> 0": jumlah kerja sama yang sama dengan tahun lalu (tren 0%) belum tercapai (M1). */
    public function test_tren_nol_persen_belum_tercapai(): void
    {
        $result = $this->service->calculate($this->raw(['kerjasama_ts' => 10, 'kerjasama_ts_lalu' => 10]), $this->indicators());

        $this->assertSame(0.0, $result['IND-5']['value']);
        $this->assertFalse($result['IND-5']['tercapai']);

        $naik = $this->service->calculate($this->raw(['kerjasama_ts' => 11, 'kerjasama_ts_lalu' => 10]), $this->indicators());
        $this->assertTrue($naik['IND-5']['tercapai'], 'tren naik sedikit saja sudah tercapai');
    }

    public function test_indikator_tanpa_target_dianggap_belum_tercapai(): void
    {
        $indicators = $this->indicators()->forget('IND-1');
        $indicators->put('IND-2', (object) ['code' => 'IND-2', 'target_value' => null, 'target_operator' => '>=']);

        $result = $this->service->calculate($this->raw(), $indicators);

        $this->assertFalse($result['IND-1']['tercapai']);
        $this->assertFalse($result['IND-2']['tercapai']);
    }
}
