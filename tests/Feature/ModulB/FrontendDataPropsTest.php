<?php

namespace Tests\Feature\ModulB;

use App\Models\ModulB\Mitra;
use App\Models\ModulB\Naskah;
use App\Services\ModulB\FrontendDataService;
use Illuminate\Http\UploadedFile;

/**
 * Audit B12: halaman Detail/Edit/Adendum/Form hanya menerima detail naskah yang dibuka,
 * sedangkan daftar (items) tetap lengkap agar FE tidak perlu diubah.
 */
class FrontendDataPropsTest extends ModulBTestCase
{
    /** @var array<int, string> kode_dokumen */
    private array $kode = [];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['Aktif', 'Aktif', 'Draft'] as $i => $status) {
            $id = $this->post('/api/modul-b/naskah', [
                'jenis' => 'MoU',
                'mitra_id' => Mitra::firstOrFail()->id,
                'nomor_dokumen' => "PROPS/{$i}/".uniqid(),
                'judul' => "Naskah props {$i} ".uniqid(),
                'tgl_mulai' => now()->toDateString(),
                'tgl_berakhir' => now()->addYear()->toDateString(),
                'tingkat' => 'Institusi',
                'status' => $status,
                'berkas_pdf' => UploadedFile::fake()->create('n.pdf', 10, 'application/pdf'),
            ], ['Accept' => 'application/json'])->assertCreated()->json('data.id');

            $this->kode[] = Naskah::findOrFail($id)->kode_dokumen;
        }
    }

    private function svc(): FrontendDataService
    {
        return app(FrontendDataService::class);
    }

    public function test_detail_hanya_berisi_naskah_yang_dibuka(): void
    {
        $props = $this->svc()->detailProps('mou', $this->kode[1]);

        $this->assertSame($this->kode[1], $props['id']);
        $this->assertSame([$this->kode[1]], array_keys($props['details']));
        $this->assertCount(3, $props['items']);
        $this->assertArrayHasKey('history', $props['details'][$this->kode[1]]);
    }

    public function test_detail_lewat_id_angka_tetap_ditemukan(): void
    {
        $id = Naskah::where('kode_dokumen', $this->kode[0])->value('id');
        $props = $this->svc()->detailProps('mou', (string) $id);

        $this->assertSame($this->kode[0], $props['id']);
        $this->assertSame([$this->kode[0]], array_keys($props['details']));
    }

    public function test_detail_naskah_tidak_ada_mengirim_details_kosong(): void
    {
        $props = $this->svc()->detailProps('mou', 'TIDAK-ADA');

        $this->assertSame([], $props['details']);
        $this->assertCount(3, $props['items']);
    }

    public function test_form_baru_tanpa_detail(): void
    {
        $props = $this->svc()->formProps('mou');

        $this->assertSame([], $props['details']);
        $this->assertSame([], $props['draftInfo']);
        $this->assertArrayNotHasKey('id', $props);
        $this->assertCount(3, $props['items']);
    }

    public function test_form_lanjutkan_draf_hanya_draf_itu(): void
    {
        $props = $this->svc()->formProps('mou', $this->kode[2]);

        $this->assertSame($this->kode[2], $props['id']);
        $this->assertSame([$this->kode[2]], array_keys($props['details']));
        $this->assertSame([$this->kode[2]], array_keys($props['draftInfo']));
        $this->assertNotEmpty($props['draftInfo'][$this->kode[2]]['by']);
    }

    public function test_daftar_user_tetap_memuat_detail_semua_naskah_terbit(): void
    {
        $props = $this->svc()->userListProps('mou', null);

        $this->assertEqualsCanonicalizing([$this->kode[0], $this->kode[1]], array_keys($props['details']));
    }
}
