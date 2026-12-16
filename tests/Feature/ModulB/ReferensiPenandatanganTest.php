<?php

namespace Tests\Feature\ModulB;

use Database\Seeders\OrgStructureSeeder;
use Illuminate\Support\Facades\DB;

/**
 * Audit B10 / US-2.9: GET /api/modul-b/referensi/penandatangan membaca pejabat dari Modul A
 * (signatory_history), dengan opsi "a.n. Rektor" untuk Wakil Rektor.
 */
class ReferensiPenandatanganTest extends ModulBTestCase
{
    private const URL = '/api/modul-b/referensi/penandatangan';

    protected function setUp(): void
    {
        parent::setUp();
        $this->kosongkanStruktur();

        $rektor = $this->unit('Rektor Institut Teknologi Del', 1);
        $wr3 = $this->unit('Wakil Rektor III', 2);
        $fite = $this->unit('Fakultas Informatika dan Teknik Elektro', 4);

        // Rektor lama (sudah selesai) dan Rektor sekarang.
        $posRektor = $this->posisi($rektor, 'Rektor');
        $this->pejabat($posRektor, 'Rektor Lama', '2015-01-01', '2022-12-31');
        $this->pejabat($posRektor, 'Rektor Baru', '2023-01-01', null);

        $this->pejabat($this->posisi($wr3, 'Wakil Rektor III'), 'Pak WR Tiga', '2023-01-01', null);
        $this->pejabat($this->posisi($fite, 'Dekan FITE'), 'Bu Dekan', '2023-01-01', null);
    }

    protected function tearDown(): void
    {
        $this->kosongkanStruktur();
        parent::tearDown();
    }

    private function kosongkanStruktur(): void
    {
        DB::statement('TRUNCATE TABLE signatory_history, org_positions, org_units RESTART IDENTITY');
    }

    private function unit(string $nama, int $level): int
    {
        return DB::table('org_units')->insertGetId(['name' => $nama, 'level' => $level, 'created_at' => now()]);
    }

    private function posisi(int $unitId, string $nama): int
    {
        return DB::table('org_positions')->insertGetId(['unit_id' => $unitId, 'name' => $nama]);
    }

    private function pejabat(int $posisiId, string $nama, string $mulai, ?string $selesai): void
    {
        DB::table('signatory_history')->insert([
            'position_id' => $posisiId, 'officer_name' => $nama, 'start_date' => $mulai, 'end_date' => $selesai,
        ]);
    }

    public function test_daftar_pejabat_aktif_dengan_opsi_an_rektor(): void
    {
        $res = $this->getJson(self::URL)->assertOk()
            ->assertJsonPath('meta.tanggal', now()->toDateString());

        $this->assertSame([
            'Rektor Baru — Rektor',
            'Pak WR Tiga — Wakil Rektor III',
            'Pak WR Tiga — Wakil Rektor III a.n. Rektor',
            'Bu Dekan — Dekan FITE',
        ], array_column($res->json('data'), 'label'));

        $an = $res->json('data.2');
        $this->assertSame('Rektor', $an['atas_nama']);
        $this->assertSame('Pak WR Tiga', $an['nama']);
        $this->assertSame(2, $an['tingkat']);
        $this->assertNull($res->json('data.0.atas_nama'));
    }

    public function test_parameter_tanggal_memberi_pejabat_pada_masa_itu(): void
    {
        $labels = array_column($this->getJson(self::URL.'?tanggal=2020-06-01')->assertOk()->json('data'), 'label');

        $this->assertSame(['Rektor Lama — Rektor'], $labels);
    }

    public function test_tanggal_tidak_valid_ditolak(): void
    {
        $this->getJson(self::URL.'?tanggal=01-06-2020')
            ->assertStatus(422)
            ->assertJsonValidationErrors('tanggal');
    }

    public function test_hanya_admin(): void
    {
        $this->loginSebagai('user')->getJson(self::URL)->assertStatus(403);
        $this->loginSebagai(null)->getJson(self::URL)->assertStatus(401);
    }

    public function test_struktur_kosong_menghasilkan_daftar_kosong(): void
    {
        $this->kosongkanStruktur();

        $this->getJson(self::URL)->assertOk()->assertJsonPath('data', []);
    }

    public function test_penandatangan_tetap_boleh_teks_bebas(): void
    {
        $this->post('/api/modul-b/naskah', [
            'jenis' => 'MoU',
            'judul' => 'Naskah kaprodi',
            'penandatangan_itdel' => 'Kaprodi S1 Informatika',
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.penandatangan_itdel', 'Kaprodi S1 Informatika');
    }

    public function test_seeder_mengisi_daftar_penandatangan_it_del(): void
    {
        $this->kosongkanStruktur();
        $this->seed(OrgStructureSeeder::class);

        $res = $this->getJson(self::URL)->assertOk();
        $data = $res->json('data');

        $this->assertNotEmpty($data);
        $jabatan = array_column($data, 'jabatan');
        $this->assertContains('Rektor', $jabatan);
        $this->assertContains('Wakil Rektor III', $jabatan);
        $this->assertContains('Rektor', array_column($data, 'atas_nama'));
    }
}
