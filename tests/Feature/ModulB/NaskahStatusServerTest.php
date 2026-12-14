<?php

namespace Tests\Feature\ModulB;

use App\Models\ModulB\Mitra;
use App\Models\ModulB\Naskah;
use Illuminate\Http\UploadedFile;

/**
 * Audit siklus hidup #5: status naskah ditentukan server. Klien hanya menyatakan niat
 * (Draft / Aktif); data belum lengkap tetap tersimpan sebagai Draft, bukan error.
 */
class NaskahStatusServerTest extends ModulBTestCase
{
    private function dataLengkap(array $tambahan = []): array
    {
        return array_merge([
            'jenis' => 'MoU',
            'mitra_id' => Mitra::firstOrFail()->id,
            'judul' => 'MoU Status Server',
            'nomor_dokumen' => 'STS/'.uniqid(),
            'tgl_mulai' => now()->toDateString(),
            'tgl_berakhir' => now()->addYears(2)->toDateString(),
            'tingkat' => 'Institusi',
        ], $tambahan);
    }

    private function pdf(): UploadedFile
    {
        return UploadedFile::fake()->create('naskah.pdf', 20, 'application/pdf');
    }

    public function test_minta_aktif_tanpa_pdf_disimpan_sebagai_draft_perlu_pdf(): void
    {
        $this->post('/api/modul-b/naskah', $this->dataLengkap(['status' => 'Aktif']), ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'Draft')
            ->assertJsonPath('data.label_draf', 'Perlu PDF')
            ->assertJsonPath('meta.diturunkan_ke_draf', true)
            ->assertJsonPath('meta.kolom_kurang', ['berkas_pdf'])
            ->assertJsonPath('message', 'Data belum lengkap, naskah disimpan sebagai Draft. Lengkapi: Dokumen PDF.');
    }

    public function test_minta_aktif_data_kurang_disimpan_sebagai_draft_belum_lengkap(): void
    {
        $this->postJson('/api/modul-b/naskah', [
            'jenis' => 'MoU',
            'mitra_id' => Mitra::firstOrFail()->id,
            'judul' => 'MoU Data Kurang',
            'status' => 'Aktif',
        ])->assertCreated()
            ->assertJsonPath('data.status', 'Draft')
            ->assertJsonPath('data.label_draf', 'Belum lengkap')
            ->assertJsonPath('meta.diturunkan_ke_draf', true)
            ->assertJsonPath('meta.kolom_kurang', ['nomor_dokumen', 'tgl_mulai', 'tgl_berakhir', 'tingkat', 'berkas_pdf']);
    }

    public function test_minta_aktif_lengkap_dengan_pdf_menjadi_aktif(): void
    {
        $this->post('/api/modul-b/naskah', $this->dataLengkap(['status' => 'Aktif', 'berkas_pdf' => $this->pdf()]), ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'Aktif')
            ->assertJsonPath('data.label_draf', null)
            ->assertJsonPath('meta.diturunkan_ke_draf', false)
            ->assertJsonPath('meta.kolom_kurang', [])
            ->assertJsonPath('message', 'Naskah berhasil disimpan.');
    }

    public function test_pilih_draft_atau_tanpa_status_tetap_draft_walau_lengkap(): void
    {
        $this->post('/api/modul-b/naskah', $this->dataLengkap(['status' => 'Draft', 'berkas_pdf' => $this->pdf()]), ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'Draft')
            ->assertJsonPath('data.label_draf', null)
            ->assertJsonPath('meta.diturunkan_ke_draf', false);

        $this->post('/api/modul-b/naskah', $this->dataLengkap(['judul' => 'MoU Tanpa Status', 'berkas_pdf' => $this->pdf()]), ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'Draft');
    }

    public function test_label_draf_dari_klien_diabaikan(): void
    {
        $this->postJson('/api/modul-b/naskah', $this->dataLengkap(['status' => 'Draft', 'label_draf' => 'Belum lengkap']))
            ->assertCreated()
            ->assertJsonPath('data.label_draf', 'Perlu PDF');
    }

    public function test_ia_tanpa_induk_dan_unit_tanpa_prodi_tidak_bisa_aktif(): void
    {
        $this->post('/api/modul-b/naskah', $this->dataLengkap(['jenis' => 'IA', 'status' => 'Aktif', 'berkas_pdf' => $this->pdf()]), ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'Draft')
            ->assertJsonPath('meta.kolom_kurang', ['induk_id']);

        $this->post('/api/modul-b/naskah', $this->dataLengkap(['tingkat' => 'Unit', 'status' => 'Aktif', 'berkas_pdf' => $this->pdf()]), ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'Draft')
            ->assertJsonPath('meta.kolom_kurang', ['units']);
    }

    public function test_terbitkan_draft_lewat_edit(): void
    {
        $id = $this->postJson('/api/modul-b/naskah', $this->dataLengkap(['status' => 'Draft']))->json('data.id');

        // Belum ada PDF: tetap Draft, bukan error.
        $this->putJson("/api/modul-b/naskah/{$id}", ['status' => 'Aktif'])
            ->assertOk()
            ->assertJsonPath('data.status', 'Draft')
            ->assertJsonPath('meta.diturunkan_ke_draf', true)
            ->assertJsonPath('meta.kolom_kurang', ['berkas_pdf']);

        // PDF diunggah: Aktif.
        $this->put("/api/modul-b/naskah/{$id}", ['status' => 'Aktif', 'berkas_pdf' => $this->pdf()], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.status', 'Aktif')
            ->assertJsonPath('data.label_draf', null)
            ->assertJsonPath('meta.diturunkan_ke_draf', false);
    }

    /** Audit siklus hidup #6: Nonaktif hanya dari sistem (tgl_berakhir), tidak bisa diisi manual. */
    public function test_status_nonaktif_tidak_bisa_diisi_manual(): void
    {
        $this->post('/api/modul-b/naskah', $this->dataLengkap(['status' => 'Nonaktif', 'berkas_pdf' => $this->pdf()]), ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status' => 'Status Nonaktif tidak dapat diisi manual']);
        $this->assertDatabaseMissing('naskah', ['status' => 'Nonaktif']);

        $draftId = $this->postJson('/api/modul-b/naskah', $this->dataLengkap(['judul' => 'Draft Nonaktif Manual']))->json('data.id');
        $this->putJson("/api/modul-b/naskah/{$draftId}", ['status' => 'Nonaktif'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');
        $this->assertSame('Draft', Naskah::findOrFail($draftId)->status);

        $aktifId = $this->post('/api/modul-b/naskah', $this->dataLengkap(['judul' => 'Aktif Nonaktif Manual', 'status' => 'Aktif', 'berkas_pdf' => $this->pdf()]), ['Accept' => 'application/json'])
            ->json('data.id');
        $this->putJson("/api/modul-b/naskah/{$aktifId}", ['status' => 'Nonaktif'])->assertStatus(422);
        $this->assertSame('Aktif', Naskah::findOrFail($aktifId)->status);
    }

    public function test_edit_naskah_aktif_tidak_boleh_mengosongkan_kolom_wajib(): void
    {
        $id = $this->post('/api/modul-b/naskah', $this->dataLengkap(['status' => 'Aktif', 'berkas_pdf' => $this->pdf()]), ['Accept' => 'application/json'])
            ->assertJsonPath('data.status', 'Aktif')
            ->json('data.id');

        $this->putJson("/api/modul-b/naskah/{$id}", ['nomor_dokumen' => null])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Naskah Aktif wajib lengkap. Kolom berikut tidak boleh dikosongkan: Nomor dokumen.');

        $naskah = Naskah::findOrFail($id);
        $this->assertSame('Aktif', $naskah->status);
        $this->assertNotNull($naskah->nomor_dokumen);

        // Koreksi biasa (typo judul) tetap boleh.
        $this->putJson("/api/modul-b/naskah/{$id}", ['judul' => 'MoU Status Server (koreksi)'])
            ->assertOk()
            ->assertJsonPath('data.status', 'Aktif');
    }
}
