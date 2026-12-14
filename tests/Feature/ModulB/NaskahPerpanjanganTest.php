<?php

namespace Tests\Feature\ModulB;

use App\Models\ModulB\Mitra;
use App\Models\ModulB\Naskah;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;

/**
 * Audit siklus hidup #8: penanda "Diperpanjang" dan satu naskah hanya bisa diperpanjang sekali.
 */
class NaskahPerpanjanganTest extends ModulBTestCase
{
    private function pdf(): UploadedFile
    {
        return UploadedFile::fake()->create('naskah.pdf', 20, 'application/pdf');
    }

    /** MoU Aktif yang tgl_berakhir-nya sudah lewat (status_terkini = Nonaktif). */
    private function mouHabis(string $judul = 'MoU Habis'): int
    {
        return $this->post('/api/modul-b/naskah', [
            'jenis' => 'MoU',
            'mitra_id' => Mitra::firstOrFail()->id,
            'nomor_dokumen' => 'HABIS/'.uniqid(),
            'judul' => $judul,
            'tgl_mulai' => now()->subYears(3)->toDateString(),
            'tgl_berakhir' => now()->subDay()->toDateString(),
            'tingkat' => 'Institusi',
            'status' => 'Aktif',
            'berkas_pdf' => $this->pdf(),
        ], ['Accept' => 'application/json'])->assertCreated()->json('data.id');
    }

    private function perpanjang(int $id, array $data = [])
    {
        return $this->post("/api/modul-b/naskah/{$id}/perpanjang", array_merge([
            'nomor_dokumen' => 'PRP/'.uniqid(),
            'tgl_mulai' => now()->toDateString(),
            'tgl_berakhir' => now()->addYears(3)->toDateString(),
        ], $data), ['Accept' => 'application/json']);
    }

    public function test_penanda_dua_tahap_proses_lalu_diperpanjang(): void
    {
        $asal = $this->mouHabis();

        $this->getJson("/api/modul-b/naskah/{$asal}")
            ->assertJsonPath('data.status_perpanjangan', null)
            ->assertJsonPath('data.perpanjangan_id', null);

        $baru = $this->perpanjang($asal)->assertCreated()
            ->assertJsonPath('data.perpanjangan_dari_id', $asal)
            ->assertJsonPath('data.status', 'Draft')
            ->json('data.id');

        $this->getJson("/api/modul-b/naskah/{$asal}")
            ->assertJsonPath('data.status_terkini', 'Nonaktif')
            ->assertJsonPath('data.status_perpanjangan', 'Proses perpanjangan')
            ->assertJsonPath('data.perpanjangan_id', $baru);

        // Perpanjangan diterbitkan: naskah asal menjadi "Diperpanjang", status_terkini tetap Nonaktif.
        $this->put("/api/modul-b/naskah/{$baru}", ['status' => 'Aktif', 'berkas_pdf' => $this->pdf()], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.status', 'Aktif');

        $this->getJson("/api/modul-b/naskah/{$asal}")
            ->assertJsonPath('data.status_terkini', 'Nonaktif')
            ->assertJsonPath('data.status_perpanjangan', 'Diperpanjang');

        // Penanda juga muncul di daftar naskah.
        $baris = collect($this->getJson('/api/modul-b/naskah?per_page=100')->json('data'))->firstWhere('id', $asal);
        $this->assertSame('Diperpanjang', $baris['status_perpanjangan']);
    }

    public function test_perpanjang_kedua_kali_ditolak_409(): void
    {
        $asal = $this->mouHabis();
        $baru = $this->perpanjang($asal)->assertCreated()->json('data.id');
        $jumlah = Naskah::count();

        $this->perpanjang($asal)
            ->assertStatus(409)
            ->assertJsonPath('data.sudah_diperpanjang', true)
            ->assertJsonPath('data.perpanjangan.id', $baru);

        $this->assertSame($jumlah, Naskah::count());
    }

    public function test_draft_perpanjangan_dihapus_penanda_hilang_dan_bisa_diperpanjang_lagi(): void
    {
        $asal = $this->mouHabis();
        $baru = $this->perpanjang($asal)->json('data.id');

        $this->deleteJson("/api/modul-b/naskah/{$baru}")->assertOk();

        $this->getJson("/api/modul-b/naskah/{$asal}")
            ->assertJsonPath('data.status_perpanjangan', null);
        $this->perpanjang($asal)->assertCreated();
    }

    public function test_rantai_perpanjangan_penanda_di_masing_masing_naskah(): void
    {
        $a = $this->mouHabis('MoU A');
        $b = $this->perpanjang($a, [
            'tgl_mulai' => now()->subYear()->toDateString(),
            'tgl_berakhir' => now()->subDay()->toDateString(),
        ])->json('data.id');
        $this->put("/api/modul-b/naskah/{$b}", ['status' => 'Aktif', 'berkas_pdf' => $this->pdf()], ['Accept' => 'application/json'])
            ->assertJsonPath('data.status_terkini', 'Nonaktif');

        $c = $this->perpanjang($b)->assertCreated()->json('data.id');

        $this->getJson("/api/modul-b/naskah/{$a}")->assertJsonPath('data.status_perpanjangan', 'Diperpanjang');
        $this->getJson("/api/modul-b/naskah/{$b}")
            ->assertJsonPath('data.status_perpanjangan', 'Proses perpanjangan')
            ->assertJsonPath('data.perpanjangan_id', $c);
    }

    public function test_perpanjangan_dari_id_tidak_bisa_diisi_lewat_simpan_dan_edit(): void
    {
        $asal = $this->mouHabis();

        $id = $this->postJson('/api/modul-b/naskah', [
            'jenis' => 'MoU',
            'judul' => 'Tautan palsu',
            'perpanjangan_dari_id' => $asal,
        ])->assertCreated()->json('data.id');
        $this->assertNull(Naskah::findOrFail($id)->perpanjangan_dari_id);

        $this->putJson("/api/modul-b/naskah/{$id}", ['perpanjangan_dari_id' => $asal])->assertOk();
        $this->assertNull(Naskah::findOrFail($id)->perpanjangan_dari_id);

        $this->getJson("/api/modul-b/naskah/{$asal}")->assertJsonPath('data.status_perpanjangan', null);
    }

    public function test_perpanjang_tidak_bisa_meminta_status_nonaktif(): void
    {
        $asal = $this->mouHabis();

        $this->perpanjang($asal, ['status' => 'Nonaktif'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');
    }

    public function test_database_menolak_dua_perpanjangan_untuk_satu_naskah(): void
    {
        $asal = $this->mouHabis();
        $this->perpanjang($asal)->assertCreated();

        $this->expectException(QueryException::class);
        Naskah::create([
            'jenis' => 'MoU',
            'judul' => 'Perpanjangan ganda langsung ke DB',
            'status' => 'Draft',
            'perpanjangan_dari_id' => $asal,
            'dibuat_oleh' => Naskah::findOrFail($asal)->dibuat_oleh,
        ]);
    }
}
