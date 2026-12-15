<?php

namespace Tests\Feature\ModulB;

use App\Models\ModulB\Mitra;
use App\Models\ModulB\Naskah;
use App\Models\ModulB\Pengguna;
use App\Models\ModulB\VNaskah;
use Illuminate\Http\UploadedFile;

/**
 * Audit siklus hidup #7: naskah tanpa tgl_berakhir tidak lagi dianggap Aktif selamanya.
 * tgl_berakhir wajib untuk terbit, kecuali naskah ditandai is_tanpa_batas_waktu.
 */
class NaskahTanpaBatasWaktuTest extends ModulBTestCase
{
    private function kirim(array $data, string $method = 'post', string $url = '/api/modul-b/naskah')
    {
        return $this->{$method}($url, $data, ['Accept' => 'application/json']);
    }

    private function data(array $tambahan = []): array
    {
        return array_merge([
            'jenis' => 'MoU',
            'mitra_id' => Mitra::firstOrFail()->id,
            'judul' => 'MoU Masa Berlaku '.uniqid(),
            'nomor_dokumen' => 'TBW/'.uniqid(),
            'tgl_mulai' => now()->toDateString(),
            'tingkat' => 'Institusi',
            'status' => 'Aktif',
            'berkas_pdf' => UploadedFile::fake()->create('naskah.pdf', 20, 'application/pdf'),
        ], $tambahan);
    }

    public function test_tanpa_tgl_berakhir_dan_tanpa_tanda_tidak_bisa_aktif(): void
    {
        $this->kirim($this->data())
            ->assertCreated()
            ->assertJsonPath('data.status', 'Draft')
            ->assertJsonPath('data.label_draf', 'Belum lengkap')
            ->assertJsonPath('meta.kolom_kurang', ['tgl_berakhir']);
    }

    public function test_ditandai_tanpa_batas_waktu_bisa_aktif_dan_tidak_pernah_nonaktif(): void
    {
        $res = $this->kirim($this->data(['is_tanpa_batas_waktu' => true]))
            ->assertCreated()
            ->assertJsonPath('data.status', 'Aktif')
            ->assertJsonPath('data.is_tanpa_batas_waktu', true)
            ->assertJsonPath('data.perlu_tgl_berakhir', false)
            ->assertJsonPath('data.tgl_berakhir', null);

        $view = VNaskah::findOrFail($res->json('data.id'));
        $this->assertSame('Aktif', $view->status_terkini);
        $this->assertTrue($view->is_tanpa_batas_waktu);
    }

    public function test_isi_tgl_berakhir_sekaligus_tanpa_batas_ditolak(): void
    {
        $jumlah = Naskah::count();

        $this->kirim($this->data(['is_tanpa_batas_waktu' => true, 'tgl_berakhir' => now()->addYear()->toDateString()]))
            ->assertStatus(422)
            ->assertJsonPath('message', Naskah::PESAN_TANPA_BATAS_BERTENTANGAN);

        $this->assertSame($jumlah, Naskah::count());
    }

    public function test_edit_draft_bertentangan_ditolak_dan_bisa_diperbaiki(): void
    {
        $id = $this->kirim($this->data(['status' => 'Draft', 'tgl_berakhir' => now()->addYear()->toDateString()]))
            ->json('data.id');

        // Menandai tanpa batas tanpa mengosongkan tanggal: bertentangan.
        $this->putJson("/api/modul-b/naskah/{$id}", ['is_tanpa_batas_waktu' => true])->assertStatus(422);

        // Tanggal dikosongkan sekaligus ditandai tanpa batas: boleh, lalu bisa diterbitkan.
        $this->putJson("/api/modul-b/naskah/{$id}", ['is_tanpa_batas_waktu' => true, 'tgl_berakhir' => null, 'status' => 'Aktif'])
            ->assertOk()
            ->assertJsonPath('data.status', 'Aktif')
            ->assertJsonPath('data.is_tanpa_batas_waktu', true);
    }

    public function test_tanda_tanpa_batas_naskah_aktif_terkunci_saat_edit(): void
    {
        $id = $this->kirim($this->data(['is_tanpa_batas_waktu' => true]))->json('data.id');

        $this->putJson("/api/modul-b/naskah/{$id}", ['is_tanpa_batas_waktu' => false])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Tanpa batas waktu naskah Aktif tidak dapat diubah lewat Edit. Gunakan fitur Adendum untuk perubahan dokumen.');

        // Mengirim nilai yang sama (mis. form Edit mengirim ulang semua kolom) tetap boleh.
        $this->putJson("/api/modul-b/naskah/{$id}", ['is_tanpa_batas_waktu' => '1', 'judul' => 'Judul dikoreksi'])
            ->assertOk();
        $this->assertTrue(Naskah::findOrFail($id)->is_tanpa_batas_waktu);
    }

    public function test_naskah_aktif_lama_tanpa_tgl_berakhir_ditandai_perlu_tgl_berakhir(): void
    {
        // Data lama sebelum aturan #7: Aktif tanpa tgl_berakhir dan tanpa tanda. Tidak diubah paksa.
        $lama = Naskah::create([
            'jenis' => 'MoU',
            'mitra_id' => Mitra::firstOrFail()->id,
            'nomor_dokumen' => 'LAMA/001',
            'judul' => 'MoU Lama Tanpa Tanggal Berakhir',
            'tgl_mulai' => now()->subYear()->toDateString(),
            'tingkat' => 'Institusi',
            'berkas_pdf_path' => 'modul-b/naskah/pdf/lama.pdf',
            'status' => 'Aktif',
            'dibuat_oleh' => Pengguna::firstOrFail()->id,
        ]);

        $this->getJson("/api/modul-b/naskah/{$lama->id}")
            ->assertOk()
            ->assertJsonPath('data.status', 'Aktif')
            ->assertJsonPath('data.perlu_tgl_berakhir', true);

        // Koreksi biasa tetap boleh walau tanggal berakhir masih kosong (tidak menjadi lebih kurang).
        $this->putJson("/api/modul-b/naskah/{$lama->id}", ['judul' => 'MoU Lama (koreksi)'])
            ->assertOk()
            ->assertJsonPath('data.perlu_tgl_berakhir', true);
    }
}
