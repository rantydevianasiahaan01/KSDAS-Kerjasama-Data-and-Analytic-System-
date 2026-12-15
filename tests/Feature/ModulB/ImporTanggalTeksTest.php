<?php

namespace Tests\Feature\ModulB;

use App\Models\ModulB\ImporBaris;
use App\Models\ModulB\Mitra;
use App\Models\ModulB\Naskah;
use App\Models\ModulB\VNaskah;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Audit B7 (sisa): tanggal berupa teks di Excel lama.
 * - "Masih Berlaku" dkk. di tgl_berakhir = tanpa batas waktu, baris tetap Valid dengan catatan.
 * - Teks lain ("TA 2526-1 & 2", "Masa Jabatan ...") tidak ditebak: Anomali, tanggal kosong, teks disimpan.
 */
class ImporTanggalTeksTest extends ModulBTestCase
{
    private function pratinjau(string $csvRows): int
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $lines = array_values(array_filter(explode("\n", trim($csvRows)), fn (string $line) => $line !== ''));
        foreach ($lines as $rowIdx => $line) {
            foreach (str_getcsv($line) as $colIdx => $cellVal) {
                $sheet->setCellValueExplicit([$colIdx + 1, $rowIdx + 1], $cellVal, DataType::TYPE_STRING);
            }
        }

        $tmpPath = tempnam(sys_get_temp_dir(), 'impor_tgl_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tmpPath);

        try {
            $upload = new UploadedFile(
                $tmpPath,
                'tanggal.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            );

            return $this->post('/api/modul-b/impor/pratinjau', [
                'jenis' => 'MoU',
                'file' => $upload,
            ], ['Accept' => 'application/json'])->assertStatus(201)->json('data.id');
        } finally {
            @unlink($tmpPath);
        }
    }

    private function eksekusi(int $batchId, string $mode = 'Semua'): void
    {
        $this->postJson("/api/modul-b/impor/{$batchId}/eksekusi", ['mode_impor' => $mode])
            ->assertOk()
            ->assertJsonPath('data.status', 'Diimpor');
    }

    private function baris(int $batchId, int $urutan): ImporBaris
    {
        return ImporBaris::where('impor_batch_id', $batchId)->orderBy('nomor_baris_excel')->get()[$urutan];
    }

    public function test_masih_berlaku_menjadi_tanpa_batas_waktu_dan_valid(): void
    {
        $batchId = $this->pratinjau("mitra,nomor_dokumen,judul,tgl_mulai,tgl_berakhir,tingkat\n"
            ."PT Tanpa Batas,TB-1,Judul Tanpa Batas,2024-01-10,Masih Berlaku,Institusi\n");

        $baris = $this->baris($batchId, 0);
        $this->assertSame(ImporBaris::HASIL_VALID, $baris->hasil);
        $this->assertStringContainsString('tanpa batas waktu', implode(' ', $baris->alasan ?? []));

        $this->eksekusi($batchId, 'Valid saja');

        $naskah = Naskah::where('nomor_dokumen', 'TB-1')->firstOrFail();
        $this->assertTrue($naskah->is_tanpa_batas_waktu);
        $this->assertNull($naskah->tgl_berakhir);
        $this->assertSame('Berakhir: Masih Berlaku', $naskah->keterangan_tanggal_asli);
        $this->assertSame('Berakhir: Masih Berlaku', VNaskah::findOrFail($naskah->id)->keterangan_tanggal_asli);
    }

    public function test_variasi_penulisan_tanpa_batas_dikenali(): void
    {
        $batchId = $this->pratinjau("mitra,nomor_dokumen,judul,tgl_mulai,tgl_berakhir,tingkat\n"
            ."PT Var A,TB-2,Judul Var A,2024-01-10,  tidak   TERBATAS ,Institusi\n"
            ."PT Var B,TB-3,Judul Var B,2024-01-10,Tanpa batas waktu.,Institusi\n");

        $this->assertSame(ImporBaris::HASIL_VALID, $this->baris($batchId, 0)->hasil);
        $this->assertSame(ImporBaris::HASIL_VALID, $this->baris($batchId, 1)->hasil);

        $this->eksekusi($batchId);

        $this->assertTrue(Naskah::where('nomor_dokumen', 'TB-2')->firstOrFail()->is_tanpa_batas_waktu);
        $this->assertTrue(Naskah::where('nomor_dokumen', 'TB-3')->firstOrFail()->is_tanpa_batas_waktu);
    }

    public function test_teks_tahun_akademik_tidak_ditebak_dan_teksnya_disimpan(): void
    {
        $batchId = $this->pratinjau("mitra,nomor_dokumen,judul,tgl_mulai,tgl_berakhir,tingkat\n"
            ."PT TA,TA-1,Judul TA,TA 2526-1 & 2,Masa Jabatan Pak Arnaldo,Institusi\n");

        $baris = $this->baris($batchId, 0);
        $this->assertSame(ImporBaris::HASIL_ANOMALI, $baris->hasil);
        $alasan = implode(' ', $baris->alasan);
        $this->assertStringContainsString("'TA 2526-1 & 2'", $alasan);
        $this->assertStringContainsString("'Masa Jabatan Pak Arnaldo'", $alasan);

        $this->eksekusi($batchId);

        $naskah = Naskah::where('nomor_dokumen', 'TA-1')->firstOrFail();
        $this->assertSame('Draft', $naskah->status);
        $this->assertNull($naskah->tgl_mulai);
        $this->assertNull($naskah->tgl_berakhir);
        $this->assertFalse($naskah->is_tanpa_batas_waktu);
        $this->assertSame('Mulai: TA 2526-1 & 2; Berakhir: Masa Jabatan Pak Arnaldo', $naskah->keterangan_tanggal_asli);
    }

    public function test_tanggal_normal_tidak_punya_keterangan(): void
    {
        $batchId = $this->pratinjau("mitra,nomor_dokumen,judul,tgl_mulai,tgl_berakhir,tingkat\n"
            ."PT Normal,NR-1,Judul Normal,2024-01-10,2027-01-10,Institusi\n");

        $this->assertNull($this->baris($batchId, 0)->alasan);
        $this->eksekusi($batchId);

        $naskah = Naskah::where('nomor_dokumen', 'NR-1')->firstOrFail();
        $this->assertNull($naskah->keterangan_tanggal_asli);
        $this->assertFalse($naskah->is_tanpa_batas_waktu);
    }

    public function test_keterangan_tampil_di_api_dan_bisa_dikosongkan_admin(): void
    {
        $id = $this->post('/api/modul-b/naskah', [
            'jenis' => 'MoU',
            'mitra_id' => Mitra::firstOrFail()->id,
            'nomor_dokumen' => 'KET/'.uniqid(),
            'judul' => 'Naskah keterangan '.uniqid(),
            'tingkat' => 'Institusi',
            'keterangan_tanggal_asli' => '  Mulai: TA 2526-1  ',
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.keterangan_tanggal_asli', 'Mulai: TA 2526-1')
            ->json('data.id');

        $this->getJson("/api/modul-b/naskah/{$id}")
            ->assertOk()
            ->assertJsonPath('data.keterangan_tanggal_asli', 'Mulai: TA 2526-1');

        $this->putJson("/api/modul-b/naskah/{$id}", ['keterangan_tanggal_asli' => ''])
            ->assertOk()
            ->assertJsonPath('data.keterangan_tanggal_asli', null);

        $this->assertNull(Naskah::findOrFail($id)->keterangan_tanggal_asli);
    }

    public function test_keterangan_maksimal_255_karakter(): void
    {
        $this->post('/api/modul-b/naskah', [
            'jenis' => 'MoU',
            'mitra_id' => Mitra::firstOrFail()->id,
            'judul' => 'Naskah panjang',
            'keterangan_tanggal_asli' => str_repeat('x', 256),
        ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('keterangan_tanggal_asli');
    }
}
