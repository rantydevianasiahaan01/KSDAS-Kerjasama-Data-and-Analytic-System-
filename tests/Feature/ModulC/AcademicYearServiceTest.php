<?php

namespace Tests\Feature\ModulC;

use App\Livewire\Ksdas\ModulC\AmiImportLivewire;
use App\Services\ModulC\AcademicYearService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Feature\ModulC\Concerns\BuatDataNaskah;
use Tests\TestCase;

/** Temuan N16: tahun akademik terisi tanpa input manual dan tahun berjalan ditentukan dari tanggal. */
class AcademicYearServiceTest extends TestCase
{
    use BuatDataNaskah;
    use RefreshDatabase;

    private function years(): AcademicYearService
    {
        return app(AcademicYearService::class);
    }

    /** @return list<string> */
    private function names(): array
    {
        return DB::table('academic_years')->orderBy('start_date')->pluck('name')->all();
    }

    private function currentName(): ?string
    {
        return DB::table('academic_years')->where('id', $this->years()->currentId())->value('name');
    }

    public function test_migrasi_mengisi_tahun_resmi_sampai_tahun_berjalan(): void
    {
        $this->assertSame(['2024/2025', '2025/2026', '2026/2027'], array_slice($this->names(), 0, 3));

        $first = DB::table('academic_years')->orderBy('start_date')->first();
        $this->assertSame(['2024-08-01', '2025-07-31'], [$first->start_date, $first->end_date]);

        $today = now()->toDateString();
        $current = DB::table('academic_years')->where('id', $this->years()->currentId())->first();
        $this->assertTrue($current->start_date <= $today && $current->end_date >= $today);
    }

    public function test_tahun_berjalan_berganti_tepat_1_agustus_tanpa_melihat_flag(): void
    {
        $this->travelTo('2027-08-01');
        $this->years()->ensureUntilCurrent();
        DB::table('academic_years')->where('name', '2024/2025')->update(['is_current' => true]);

        $this->travelTo('2027-07-31 23:59:00');
        $this->assertSame('2026/2027', $this->currentName());
        $this->travelTo('2027-08-01 00:00:00');
        $this->assertSame('2027/2028', $this->currentName());
    }

    public function test_sebelum_tahun_baru_dibuat_dipakai_tahun_terakhir_yang_sudah_dimulai(): void
    {
        $this->kosongkanTahunAkademik();
        $this->assertNull($this->years()->currentId());

        DB::table('academic_years')->insert([
            ['name' => '2025/2026', 'start_date' => '2025-08-01', 'end_date' => '2026-07-31'],
            ['name' => '2027/2028', 'start_date' => '2027-08-01', 'end_date' => '2028-07-31'],
        ]);
        $this->travelTo('2026-08-01');
        $this->assertSame('2025/2026', $this->currentName());
    }

    public function test_melengkapi_tahun_aman_diulang_dan_tidak_mengubah_data_yang_ada(): void
    {
        $this->kosongkanTahunAkademik();
        $this->travelTo('2026-12-14');
        DB::table('academic_years')->insert(['name' => 'TA 2025', 'start_date' => '2025-09-01', 'end_date' => '2026-07-31']);

        $this->years()->ensureUntilCurrent();
        $this->years()->ensureUntilCurrent();

        $this->assertSame(['2024/2025', 'TA 2025', '2026/2027'], $this->names());
    }

    public function test_perintah_dan_tombol_hitung_membuat_tahun_baru_setelah_1_agustus(): void
    {
        $this->travelTo('2027-08-01 01:00:00');
        $this->artisan('ami:hitung')->expectsOutputToContain('Data AMI 2027/2028 dihitung')->assertExitCode(0);

        $this->travelTo('2028-08-02');
        Livewire::test(AmiImportLivewire::class, ['role' => 'user', 'title' => 'SPMI & AMI'])->call('hitung', null)
            ->assertReturned(fn ($result) => $result['ok'] === false);
        $this->assertNotContains('2028/2029', $this->names());

        Livewire::test(AmiImportLivewire::class, ['role' => 'admin', 'title' => 'SPMI & AMI'])->call('hitung', null)
            ->assertReturned(fn ($result) => $result['ok'] === true && $result['result']['academicYear']['name'] === '2028/2029');
    }
}
