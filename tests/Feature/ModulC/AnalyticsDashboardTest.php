<?php

namespace Tests\Feature\ModulC;

use App\Livewire\Ksdas\ModulC\AnalyticsDashboardLivewire;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\Feature\ModulC\Concerns\BuatDataNaskah;
use Tests\TestCase;

/**
 * S4-05: query dasbor analitik Beranda.
 */
class AnalyticsDashboardTest extends TestCase
{
    use BuatDataNaskah;
    use RefreshDatabase;

    private string $if;

    private string $si;

    private string $te;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-06-15 10:00:00');

        $faculty = (string) Str::uuid();
        DB::table('faculties')->insert(['id' => $faculty, 'name' => 'FITE']);
        $this->if = $this->prodi('S1-IF', 'S1 Informatika', $faculty);
        $this->si = $this->prodi('S1-SI', 'S1 Sistem Informasi', $faculty);
        $this->te = $this->prodi('S1-TE', 'S1 Teknik Elektro', $faculty);

        $telkom = $this->mitra('PT Telekomunikasi', 'Nasional', 'Industri', '31', null);
        $pemda = $this->mitra('Pemda Toba', 'Lokal/Wilayah', 'Pemerintah', '12', null);
        $osaka = $this->mitra('Osaka University', 'Internasional', 'Pendidikan', null, 'Jepang');
        $tanpa = $this->mitra('Mitra Tanpa Lokasi', 'Nasional', null, null, 'Indonesia');

        $this->naskah('MoU', 'MoU Kerja Sama Jaringan', 'NO-001', $telkom, '2024-01-10', null, [$this->if, $this->si]);
        $this->naskah('PKS', 'PKS Magang Jaringan', 'NO-002', $telkom, '2025-03-01', '2026-07-01', [$this->if]);       // akan berakhir
        $this->naskah('PKS', 'PKS Pengabdian Desa', 'NO-003', $pemda, '2025-05-01', '2026-01-01', [$this->si]);       // kedaluwarsa
        $this->naskah('IA', 'IA Riset Robotika', 'NO-004', $osaka, '2026-02-01', '2028-02-01', [$this->te]);
        $this->naskah('MoU', 'MoU Umum', 'NO-005', $tanpa, '2026-04-01', null, []);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function prodi(string $kode, string $name, string $faculty): string
    {
        $id = (string) Str::uuid();
        DB::table('prodi')->insert(['id' => $id, 'faculty_id' => $faculty, 'name' => $name, 'kode' => $kode]);

        return $id;
    }

    /** $asal & $bidang memakai nilai Modul B (asal_mitra, bidang_mitra). */
    private function mitra(string $nama, string $asal, ?string $bidang, ?string $provinsi, ?string $negara): int
    {
        return $this->mitraUji($nama, $asal, $bidang, ['provinsi_kode' => $provinsi, 'negara' => $negara]);
    }

    private function naskah(string $jenis, string $judul, string $nomor, int $mitra, string $mulai, ?string $berakhir, array $prodi): void
    {
        $id = $this->naskahUji(['jenis' => $jenis, 'judul' => $judul, 'nomor_dokumen' => $nomor, 'mitra_id' => $mitra,
            'tgl_mulai' => $mulai, 'tgl_berakhir' => $berakhir]);
        foreach ($prodi as $prodiId) {
            DB::table('naskah_prodi')->insert(['naskah_id' => $id, 'prodi_id' => $prodiId]);
        }
    }

    private function dashboard(?string $actingUserId = null)
    {
        return Livewire::test(AnalyticsDashboardLivewire::class, ['role' => 'admin', 'title' => 'Beranda', 'actingUserId' => $actingUserId]);
    }

    /** Memanggil muat() dan mengembalikan hasilnya. */
    private function load(array $filter, ?string $actingUserId = null): array
    {
        return $this->dashboard($actingUserId)->call('muat', $filter)->effects['returns'][0];
    }

    private function props($component): array
    {
        return json_decode(html_entity_decode(Str::between($component->html(), 'data-props="', '"')), true);
    }

    private function values(array $items): array
    {
        return array_column($items, 'value', 'label');
    }

    public function test_data_awal_berisi_pilihan_filter_dan_dasbor_semua_data(): void
    {
        $props = $this->props($this->dashboard());

        $this->assertSame(['S1 Informatika', 'S1 Sistem Informasi', 'S1 Teknik Elektro'], array_column($props['options']['programs'], 'name'));
        $this->assertSame([2026, 2025, 2024], $props['options']['years']);
        $this->assertSame([], $props['options']['lockedProgramIds']);
        $this->assertNull($props['filter']['search']);

        $summary = $props['dashboard']['summary'];
        $this->assertSame([5, 3, 1, 1], [$summary['total'], $summary['active'], $summary['expiring'], $summary['expired']]);
        $this->assertSame(5, $props['dashboard']['resultCount']);
        $this->assertSame('MoU Umum', $props['dashboard']['results'][0]['title']);   // terbaru di atas
    }

    public function test_grafik_kategori_dan_skop(): void
    {
        $dashboard = $this->load([])['dashboard'];

        $this->assertSame(['Pendidikan' => 1, 'Industri' => 2, 'Pemerintah' => 1, 'Organisasi' => 0, 'Lembaga' => 0, 'Yayasan' => 0, 'UMKM' => 0, 'Tanpa kategori' => 1],
            $this->values($dashboard['byCategory']));
        $this->assertSame(['Nasional' => 3, 'Lokal' => 1, 'Internasional' => 1], $this->values($dashboard['byScope']));
    }

    public function test_peta_pin_per_provinsi_dan_negara(): void
    {
        $map = $this->load([])['dashboard']['map'];

        // Urut jumlah mitra terbanyak, lalu nama.
        $this->assertSame([
            ['code' => '31', 'name' => 'DKI Jakarta', 'partners' => 1, 'documents' => 2],
            ['code' => '12', 'name' => 'Sumatera Utara', 'partners' => 1, 'documents' => 1],
        ], array_map(fn ($pin) => array_intersect_key($pin, array_flip(['code', 'name', 'partners', 'documents'])), $map['provinces']));
        $this->assertEqualsWithDelta(-6.208763, $map['provinces'][0]['latitude'], 0.000001);
        $this->assertEqualsWithDelta(106.845599, $map['provinces'][0]['longitude'], 0.000001);
        $this->assertSame([['name' => 'Jepang', 'partners' => 1, 'documents' => 1]], $map['countries']);
        $this->assertSame(['partners' => 1, 'documents' => 1], $map['unmapped']);   // "Indonesia" tanpa provinsi
    }

    public function test_pencarian_satu_baris_mencocokkan_judul_nomor_dan_mitra(): void
    {
        $titles = fn (array $filter) => array_column($this->load($filter)['dashboard']['results'], 'title');

        $this->assertSame(['PKS Magang Jaringan', 'MoU Kerja Sama Jaringan'], $titles(['search' => '  JARINGAN ']));
        $this->assertSame(['PKS Magang Jaringan'], $titles(['search' => 'magang telekomunikasi']));   // semua kata harus cocok
        $this->assertSame(['IA Riset Robotika'], $titles(['search' => 'no-004']));
        $this->assertSame(['IA Riset Robotika'], $titles(['search' => 'osaka']));
        $this->assertSame([], $titles(['search' => 'tidak ada']));
    }

    public function test_filter_digabung_dan_ringkasan_ikut_berubah(): void
    {
        $result = $this->load(['type' => 'PKS', 'status' => 'expiring', 'search' => 'jaringan']);

        $this->assertSame(['type' => 'PKS', 'status' => 'expiring', 'search' => 'jaringan'], array_intersect_key($result['filter'], array_flip(['type', 'status', 'search'])));
        $this->assertSame(1, $result['dashboard']['summary']['total']);
        $this->assertSame(['PKS Magang Jaringan'], array_column($result['dashboard']['results'], 'title'));
        // Sumbu tahun tetap memakai seluruh data.
        $this->assertSame([2024, 2025, 2026], array_column($result['dashboard']['summary']['byYear'], 'id'));

        $scope = $this->load(['scope' => 'internasional', 'category' => 'PENDIDIKAN', 'year' => 2026]);
        $this->assertSame(['IA Riset Robotika'], array_column($scope['dashboard']['results'], 'title'));
    }

    public function test_tab_per_prodi_saat_beberapa_prodi_dipilih(): void
    {
        $single = $this->load(['programIds' => [$this->if]])['dashboard'];
        $this->assertSame([], $single['tabs']);
        $this->assertSame(2, $single['summary']['total']);

        $multi = $this->load(['programIds' => [$this->si, $this->if]])['dashboard'];
        $this->assertSame(3, $multi['summary']['total']);   // MoU lintas prodi dihitung sekali
        $this->assertSame(
            [['S1 Informatika', 2, 1, 1, 0], ['S1 Sistem Informasi', 2, 1, 0, 1]],
            array_map(fn ($tab) => [$tab['name'], $tab['total'], $tab['active'], $tab['expiring'], $tab['expired']], $multi['tabs']),
        );
    }

    public function test_kaprodi_dibatasi_ke_prodinya(): void
    {
        $kaprodi = (string) Str::uuid();
        DB::table('users')->insert(['id' => $kaprodi, 'email' => 'kaprodi@uji.test', 'password_hash' => 'x', 'is_active' => true,
            'role_id' => DB::table('roles')->where('name', 'kaprodi')->value('id'), 'prodi_id' => $this->te]);

        $props = $this->props($this->dashboard($kaprodi));
        $this->assertSame([$this->te], $props['options']['lockedProgramIds']);
        $this->assertSame(1, $props['dashboard']['summary']['total']);

        // Meminta prodi lain tetap dibatasi.
        $result = $this->load(['programIds' => [$this->if, $this->si]], $kaprodi);
        $this->assertSame([$this->te], $result['filter']['programIds']);
        $this->assertSame(['IA Riset Robotika'], array_column($result['dashboard']['results'], 'title'));
        $this->assertSame([], $result['dashboard']['tabs']);
    }

    public function test_kaprodi_tanpa_prodi_tidak_melihat_data(): void
    {
        $kaprodi = (string) Str::uuid();
        DB::table('users')->insert(['id' => $kaprodi, 'email' => 'kaprodi2@uji.test', 'password_hash' => 'x', 'is_active' => true,
            'role_id' => DB::table('roles')->where('name', 'kaprodi')->value('id')]);

        $props = $this->props($this->dashboard($kaprodi));
        $this->assertNull($props['dashboard']);
        $this->assertSame('Akun kaprodi belum terhubung ke prodi.', $props['message']);
        $this->assertSame(['ok' => false, 'message' => 'Akun kaprodi belum terhubung ke prodi.', 'errors' => []], $this->load([], $kaprodi));
    }

    public function test_filter_tidak_valid_ditolak_dan_identitas_terkunci(): void
    {
        $result = $this->load(['type' => 'SURAT', 'status' => 'hilang', 'programIds' => ['x'], 'search' => str_repeat('a', 101)]);
        $this->assertFalse($result['ok']);
        $this->assertEqualsCanonicalizing(['type', 'status', 'programIds.0', 'search'], array_keys($result['errors']));

        $this->expectException(CannotUpdateLockedPropertyException::class);
        $this->dashboard()->set('actingUserId', (string) Str::uuid());
    }
}
