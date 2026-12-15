<?php

namespace Tests\Feature\ModulB;

use App\Models\ModulB\Mitra;
use App\Models\ModulB\Naskah;
use App\Models\ModulB\VNaskah;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Audit integrasi Modul C #11: kolom AMI is_pembelajaran_luar_kampus (IND-4, mitra MBKM) diisi Modul B.
 * Naskah magang selalu dihitung MBKM (trigger database).
 */
class NaskahMbkmTest extends ModulBTestCase
{
    private function buat(array $tambahan = [])
    {
        return $this->post('/api/modul-b/naskah', array_merge([
            'jenis' => 'MoU',
            'mitra_id' => Mitra::firstOrFail()->id,
            'nomor_dokumen' => 'MBKM/'.uniqid(),
            'judul' => 'MoU MBKM '.uniqid(),
            'tgl_mulai' => now()->toDateString(),
            'tgl_berakhir' => now()->addYears(2)->toDateString(),
            'tingkat' => 'Institusi',
            'status' => 'Aktif',
            'berkas_pdf' => UploadedFile::fake()->create('naskah.pdf', 20, 'application/pdf'),
        ], $tambahan), ['Accept' => 'application/json']);
    }

    public function test_bawaan_bukan_mbkm(): void
    {
        $id = $this->buat()->assertCreated()
            ->assertJsonPath('data.is_pembelajaran_luar_kampus', false)
            ->json('data.id');

        $this->assertFalse(Naskah::findOrFail($id)->is_pembelajaran_luar_kampus);
    }

    public function test_mbkm_bisa_ditandai_dan_terbaca_di_v_naskah(): void
    {
        $id = $this->buat(['is_pembelajaran_luar_kampus' => true])->assertCreated()
            ->assertJsonPath('data.is_pembelajaran_luar_kampus', true)
            ->json('data.id');

        $this->assertTrue(Naskah::findOrFail($id)->is_pembelajaran_luar_kampus);
        $this->assertTrue(VNaskah::findOrFail($id)->is_pembelajaran_luar_kampus);
    }

    public function test_naskah_magang_otomatis_mbkm(): void
    {
        $id = $this->buat(['is_magang' => true])->assertCreated()
            ->assertJsonPath('data.is_magang', true)
            ->assertJsonPath('data.is_pembelajaran_luar_kampus', true)
            ->json('data.id');

        $this->assertTrue(Naskah::findOrFail($id)->is_pembelajaran_luar_kampus);
    }

    public function test_mbkm_tidak_bisa_dilepas_selama_masih_magang(): void
    {
        $id = $this->buat(['is_magang' => true])->assertCreated()->json('data.id');

        $this->putJson("/api/modul-b/naskah/{$id}", ['is_pembelajaran_luar_kampus' => false])
            ->assertOk()
            ->assertJsonPath('data.is_pembelajaran_luar_kampus', true);
    }

    public function test_mbkm_boleh_dikoreksi_walau_naskah_aktif(): void
    {
        $id = $this->buat()->assertCreated()->assertJsonPath('data.status', 'Aktif')->json('data.id');

        $this->putJson("/api/modul-b/naskah/{$id}", ['is_pembelajaran_luar_kampus' => true])
            ->assertOk()
            ->assertJsonPath('data.is_pembelajaran_luar_kampus', true);

        $this->putJson("/api/modul-b/naskah/{$id}", ['is_pembelajaran_luar_kampus' => false])
            ->assertOk()
            ->assertJsonPath('data.is_pembelajaran_luar_kampus', false);
    }

    public function test_perpanjangan_mewarisi_mbkm(): void
    {
        $asal = $this->buat([
            'tgl_mulai' => now()->subYears(3)->toDateString(),
            'tgl_berakhir' => now()->subDay()->toDateString(),
            'is_pembelajaran_luar_kampus' => true,
        ])->assertCreated()->json('data.id');

        $this->post("/api/modul-b/naskah/{$asal}/perpanjang", [
            'nomor_dokumen' => 'PRP/'.uniqid(),
            'tgl_mulai' => now()->toDateString(),
            'tgl_berakhir' => now()->addYears(3)->toDateString(),
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.is_pembelajaran_luar_kampus', true);
    }

    public function test_impor_membaca_kolom_mbkm(): void
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->fromArray([
            ['mitra', 'nomor_dokumen', 'judul', 'tgl_mulai', 'tgl_berakhir', 'tingkat', 'MBKM'],
            ['PT MBKM Ya', 'IMP-MBKM-1', 'Judul MBKM Ya', '2026-03-01', '2028-03-01', 'Institusi', 'ya'],
            ['PT MBKM Tidak', 'IMP-MBKM-2', 'Judul MBKM Tidak', '2026-03-01', '2028-03-01', 'Institusi', 'tidak'],
        ]);
        $tmpPath = tempnam(sys_get_temp_dir(), 'impor_mbkm_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tmpPath);

        try {
            $upload = new UploadedFile(
                $tmpPath,
                'mbkm.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            );

            $batchId = $this->post('/api/modul-b/impor/pratinjau', [
                'jenis' => 'MoU',
                'file' => $upload,
            ], ['Accept' => 'application/json'])->assertStatus(201)->json('data.id');
        } finally {
            @unlink($tmpPath);
        }

        $this->postJson("/api/modul-b/impor/{$batchId}/eksekusi", ['mode_impor' => 'Semua'])
            ->assertOk()
            ->assertJsonPath('data.status', 'Diimpor');

        $this->assertTrue(Naskah::where('nomor_dokumen', 'IMP-MBKM-1')->firstOrFail()->is_pembelajaran_luar_kampus);
        $this->assertFalse(Naskah::where('nomor_dokumen', 'IMP-MBKM-2')->firstOrFail()->is_pembelajaran_luar_kampus);
    }
}
