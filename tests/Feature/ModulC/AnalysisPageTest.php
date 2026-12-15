<?php

namespace Tests\Feature\ModulC;

use App\Livewire\Ksdas\ModulC\AnalysisLivewire;
use App\Services\ModuleADashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\Feature\ModulC\Concerns\BuatDataNaskah;
use Tests\Feature\ModulC\Concerns\LoginUji;
use Tests\TestCase;

/**
 * Halaman Analisis (US-1.1, S4-05): data dari database dan pembatasan kaprodi.
 */
class AnalysisPageTest extends TestCase
{
    use BuatDataNaskah;
    use LoginUji;
    use RefreshDatabase;

    private string $if;

    private string $si;

    protected function setUp(): void
    {
        parent::setUp();

        $faculty = (string) Str::uuid();
        DB::table('faculties')->insert(['id' => $faculty, 'name' => 'FITE']);
        $this->if = $this->prodi('S1-IF', 'S1 Informatika', $faculty);
        $this->si = $this->prodi('S1-SI', 'S1 Sistem Informasi', $faculty);
        DB::table('prodi')->insert(['id' => (string) Str::uuid(), 'faculty_id' => $faculty, 'name' => 'Prodi Nonaktif', 'is_active' => false]);

        $mitra = $this->mitraUji('Mitra Uji');
        $this->naskah('MoU', 'MoU bersama', $mitra, [$this->if, $this->si]);
        $this->naskah('PKS', 'PKS khusus SI', $mitra, [$this->si]);
    }

    private function prodi(string $kode, string $name, string $faculty): string
    {
        $id = (string) Str::uuid();
        DB::table('prodi')->insert(['id' => $id, 'faculty_id' => $faculty, 'name' => $name, 'kode' => $kode]);

        return $id;
    }

    private function naskah(string $jenis, string $judul, int $mitra, array $prodi): void
    {
        $id = $this->naskahUji(['jenis' => $jenis, 'judul' => $judul, 'mitra_id' => $mitra, 'tgl_mulai' => '2025-01-01']);
        foreach ($prodi as $prodiId) {
            DB::table('naskah_prodi')->insert(['naskah_id' => $id, 'prodi_id' => $prodiId]);
        }
    }

    private function kaprodi(?string $prodiId): string
    {
        $id = (string) Str::uuid();
        DB::table('users')->insert(['id' => $id, 'email' => "kaprodi-{$id}@uji.test", 'password_hash' => 'x', 'is_active' => true,
            'role_id' => DB::table('roles')->where('name', 'kaprodi')->value('id'), 'prodi_id' => $prodiId]);

        return $id;
    }

    private function props(string $url): array
    {
        $html = $this->get($url)->assertOk()->getContent();

        return json_decode(html_entity_decode(Str::betweenFirst($html, 'data-props="', '"')), true);
    }

    /**
     * Judul naskah pada hasil Generate tanpa filter, untuk pengguna ini (null = admin).
     *
     * @return list<string>
     */
    private function generatedTitles(?string $userId = null): array
    {
        $result = Livewire::test(AnalysisLivewire::class, ['role' => $userId === null ? 'admin' : 'user', 'title' => 'Analisis', 'actingUserId' => $userId])
            ->call('muat', [])->effects['returns'][0];
        $this->assertTrue($result['ok']);

        return array_column($result['results']['items'], 'title');
    }

    public function test_daftar_naskah_tidak_dikirim_di_halaman(): void
    {
        $this->loginAdminUji();
        $admin = $this->get('/admin/analisis')->assertOk()->getContent();
        $this->loginUji($this->kaprodi($this->if));
        $kaprodi = $this->get('/analisis')->assertOk()->getContent();

        foreach ([$admin, $kaprodi] as $html) {
            $props = json_decode(html_entity_decode(Str::betweenFirst($html, 'data-props="', '"')), true);
            $this->assertArrayNotHasKey('documents', $props);
            // Pilihan Jenis tetap dikirim, dihitung di server.
            $this->assertContains('MoU', $props['typeOptions']);
            $this->assertStringNotContainsString('MoU bersama', $html);
            $this->assertStringNotContainsString('PKS khusus SI', $html);
        }
    }

    public function test_admin_menerima_semua_prodi_aktif_dan_naskah(): void
    {
        $this->loginAdminUji();
        $props = $this->props('/admin/analisis');

        $this->assertSame(['S1 Informatika', 'S1 Sistem Informasi'], array_column($props['programs'], 'name'));
        $this->assertEqualsCanonicalizing(['MoU bersama', 'PKS khusus SI'], $this->generatedTitles());
        $this->assertSame([], $props['defaultProgramIds']);
        $this->assertNull($props['message']);
        $this->assertSame('/modul-c/ekspor/naskah', $props['exportUrl']);
    }

    public function test_kaprodi_hanya_menerima_prodi_dan_naskah_prodinya(): void
    {
        $kaprodi = $this->kaprodi($this->if);
        $this->loginUji($kaprodi);
        $html = $this->get('/analisis')->assertOk()->getContent();
        $props = json_decode(html_entity_decode(Str::betweenFirst($html, 'data-props="', '"')), true);

        $this->assertSame([$this->if], array_column($props['programs'], 'id'));
        $this->assertSame([$this->if], $props['defaultProgramIds']);
        $this->assertSame(['MoU bersama'], $this->generatedTitles($kaprodi));
        // Naskah prodi lain tidak ikut terkirim ke browser.
        $this->assertStringNotContainsString('PKS khusus SI', $html);
    }

    public function test_kaprodi_tanpa_prodi_tidak_menerima_data(): void
    {
        $this->loginUji($this->kaprodi(null));
        $props = $this->props('/analisis');

        $this->assertSame([], $props['programs']);
        $this->assertSame([], $props['partnerMap']['markers']);
        $this->assertSame('Akun kaprodi belum terhubung ke prodi.', $props['message']);
    }

    public function test_peta_sebaran_mitra_sama_dengan_beranda_dan_ikut_batas_prodi(): void
    {
        $medan = $this->mitraUji('Mitra Medan', kolom: ['provinsi_kode' => '12']);
        $tokyo = $this->mitraUji('Mitra Tokyo', kolom: ['negara' => 'Jepang', 'latitude' => 35.6762, 'longitude' => 139.6503]);
        $this->naskah('PKS', 'PKS IF Medan', $medan, [$this->if]);
        $this->naskah('PKS', 'PKS SI Tokyo', $tokyo, [$this->si]);

        // Admin: pin sama dengan Beranda (koordinat mitra, atau titik tengah provinsi bila koordinat kosong).
        // "Mitra Uji" tidak punya koordinat & provinsi, jadi tanpa pin (sama dengan Beranda).
        $this->loginAdminUji();
        $markers = collect($this->props('/admin/analisis')['partnerMap']['markers'])->keyBy('name');
        $this->assertEqualsCanonicalizing(['Mitra Medan', 'Mitra Tokyo'], $markers->keys()->all());
        $beranda = collect(app(ModuleADashboardService::class)->partnerMap()['markers'])->keyBy('name');
        foreach (['Mitra Medan', 'Mitra Tokyo'] as $name) {
            $this->assertEquals([$beranda[$name]['latitude'], $beranda[$name]['longitude'], $beranda[$name]['scope']],
                [$markers[$name]['latitude'], $markers[$name]['longitude'], $markers[$name]['scope']], $name);
        }

        // Kaprodi IF: hanya pin mitra dari naskah prodinya (mitra prodi lain tidak dikirim ke browser).
        $this->loginUji($this->kaprodi($this->if));
        $this->assertSame(['Mitra Medan'], array_column($this->props('/analisis')['partnerMap']['markers'], 'name'));
    }

    public function test_parameter_sebagai_diabaikan_identitas_dari_login_dan_terkunci(): void
    {
        $kaprodiTanpaProdi = $this->kaprodi(null);

        // Admin tidak bisa "menyamar": ?sebagai= lama tidak lagi membatasi.
        $this->loginAdminUji();
        $admin = $this->props('/admin/analisis?sebagai='.$kaprodiTanpaProdi);
        $this->assertCount(2, $admin['programs']);
        $this->assertNull($admin['message']);

        // Kaprodi tetap dibatasi prodinya sendiri walau ?sebagai= menunjuk pengguna lain.
        $this->loginUji($this->kaprodi($this->if));
        $this->assertSame([$this->if], array_column($this->props('/analisis?sebagai='.$kaprodiTanpaProdi)['programs'], 'id'));

        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::test(AnalysisLivewire::class, ['role' => 'user', 'title' => 'Analisis', 'actingUserId' => $this->kaprodi($this->if)])
            ->set('actingUserId', null);
    }
}
