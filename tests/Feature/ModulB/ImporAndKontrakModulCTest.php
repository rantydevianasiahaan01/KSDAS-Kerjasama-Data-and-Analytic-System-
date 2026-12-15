<?php

namespace Tests\Feature\ModulB;

use App\Models\ModulB\Mitra;
use App\Models\ModulB\Naskah;
use App\Models\ModulB\Pengguna;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ImporAndKontrakModulCTest extends ModulBTestCase
{
    public function test_impor_excel_pratinjau_deteksi_anomali_duplikat_eksekusi_dan_batal(): void
    {
        $mitra = Mitra::firstOrFail();
        $pengguna = Pengguna::firstOrFail();

        // Naskah eksisting untuk menguji deteksi duplikat saat pratinjau
        $existing = Naskah::create([
            'jenis' => 'MoU',
            'mitra_id' => $mitra->id,
            'nomor_dokumen' => 'MOU-DUP-001',
            'judul' => 'MoU Eksisting',
            'tgl_mulai' => '2026-01-10',
            'tingkat' => 'Institusi',
            'status' => 'Draft',
            'label_draf' => 'Perlu PDF',
            'dibuat_oleh' => $pengguna->id,
        ]);

        // Buat file .xlsx asli via PhpSpreadsheet dengan 3 baris: 1 Valid, 1 Anomali (tanggal invalid), 1 Duplikat
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['mitra', 'asal_mitra', 'bidang_mitra', 'nomor_dokumen', 'judul', 'tgl_mulai', 'tgl_berakhir', 'tingkat', 'tridharma', 'is_magang'],
            ['PT Mitra Baru Valid', 'Nasional', 'Industri', 'MOU-NEW-001', 'Kerjasama Riset AI', '2026-02-01', '2029-02-01', 'Institusi', 'Pendidikan,Penelitian', 'ya'],
            ['PT Mitra Anomali', 'Nasional', 'Industri', 'MOU-ERR-002', '', 'bukan-tanggal', '', 'Institusi', 'Pendidikan', 'tidak'],
            [$mitra->nama, 'Nasional', 'Industri', 'MOU-DUP-001', 'MoU Eksisting', '2026-01-10', '2028-01-10', 'Institusi', 'Pendidikan', 'tidak'],
        ]);

        $tmpPath = tempnam(sys_get_temp_dir(), 'impor_mou_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tmpPath);

        $upload = new UploadedFile(
            $tmpPath,
            'arsip_mou.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        // 1. Pratinjau
        $previewRes = $this->post('/api/modul-b/impor/pratinjau', [
            'jenis' => 'MoU',
            'file' => $upload,
        ]);

        @unlink($tmpPath);

        $previewRes->assertStatus(201)
            ->assertJsonPath('data.status', 'Pratinjau')
            ->assertJsonPath('data.jumlah_baris', 3)
            ->assertJsonPath('data.jumlah_valid', 1)
            ->assertJsonPath('data.jumlah_anomali', 2)
            ->assertJsonPath('data.baris.0.hasil', 'Valid')
            ->assertJsonPath('data.baris.1.hasil', 'Anomali')
            ->assertJsonPath('data.baris.2.hasil', 'Anomali')
            ->assertJsonPath('data.baris.2.duplikat_naskah_id', $existing->id);

        $batchId = $previewRes->json('data.id');

        // 2. List & Show batch
        $this->getJson('/api/modul-b/impor')->assertStatus(200)->assertJsonPath('meta.total', 1);
        $this->getJson("/api/modul-b/impor/{$batchId}")->assertStatus(200)->assertJsonCount(3, 'data.baris');

        // 3. Eksekusi mode 'Valid saja'
        $execRes = $this->postJson("/api/modul-b/impor/{$batchId}/eksekusi", [
            'mode_impor' => 'Valid saja',
        ]);
        $execRes->assertStatus(200)
            ->assertJsonPath('data.status', 'Diimpor')
            ->assertJsonPath('data.mode_impor', 'Valid saja');

        $this->assertNotNull($execRes->json('data.diimpor_pada'));
        $this->assertNotNull($execRes->json('data.baris.0.naskah_id'));
        $this->assertNull($execRes->json('data.baris.1.naskah_id'));

        // Mitra baru dari baris valid ikut terbuat
        $this->assertDatabaseHas('mitra', ['nama' => 'PT Mitra Baru Valid']);

        // 4. Uji pembatalan batch baru (.xlsx)
        $batalSheet = new Spreadsheet();
        $batalSheet->getActiveSheet()->fromArray([
            ['mitra', 'nomor_dokumen', 'judul', 'tgl_mulai', 'tgl_berakhir', 'tingkat'],
            ['PT Batal', 'MOU-BATAL-1', 'Judul Batal', '2026-03-01', '2028-03-01', 'Institusi'],
        ]);
        $batalTmp = tempnam(sys_get_temp_dir(), 'impor_batal_') . '.xlsx';
        (new Xlsx($batalSheet))->save($batalTmp);
        $batalFile = new UploadedFile(
            $batalTmp,
            'batal.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $batch2Res = $this->post('/api/modul-b/impor/pratinjau', [
            'jenis' => 'MoU',
            'file' => $batalFile,
        ]);
        @unlink($batalTmp);
        $batch2Id = $batch2Res->assertStatus(201)->json('data.id');

        $this->postJson("/api/modul-b/impor/{$batch2Id}/batal")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'Dibatalkan');
    }

    public function test_kontrak_modul_c_dan_cron_perbarui_status(): void
    {
        $mitra = Mitra::firstOrFail();
        $pengguna = Pengguna::firstOrFail();

        // Draft (tidak boleh muncul di v_naskah_untuk_modul_c)
        Naskah::create([
            'jenis' => 'MoU',
            'mitra_id' => $mitra->id,
            'judul' => 'Draft Tidak Terbit',
            'status' => 'Draft',
            'label_draf' => 'Belum lengkap',
            'dibuat_oleh' => $pengguna->id,
        ]);

        // Naskah Aktif yang sudah lewat tanggal berakhir
        $expired = Naskah::create([
            'jenis' => 'MoU',
            'mitra_id' => $mitra->id,
            'nomor_dokumen' => 'MOU-EXP-001',
            'judul' => 'MoU Kedaluwarsa',
            'tgl_mulai' => now()->subYears(2)->toDateString(),
            'tgl_berakhir' => now()->subDay()->toDateString(),
            'tingkat' => 'Institusi',
            'berkas_pdf_path' => 'modul-b/naskah/pdf/dummy.pdf',
            'status' => 'Aktif',
            'dibuat_oleh' => $pengguna->id,
        ]);

        // Sebelum cron dijalankan, v_naskah_untuk_modul_c sudah melaporkan status_terkini = Nonaktif secara real-time
        $this->getJson('/api/modul-b/kontrak-modul-c')
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $expired->id)
            ->assertJsonPath('data.0.status', 'Aktif')
            ->assertJsonPath('data.0.status_terkini', 'Nonaktif');

        // Jalankan endpoint cron manual -> fn_perbarui_status_naskah() mengubah status fisik jadi Nonaktif
        $this->postJson('/api/modul-b/cron/perbarui-status')
            ->assertStatus(200)
            ->assertJsonPath('data.jumlah_diperbarui', 1);

        $this->assertDatabaseHas('naskah', [
            'id' => $expired->id,
            'status' => 'Nonaktif',
        ]);
    }

    public function test_impor_nilai_na_opsional_valid_serta_nomor_underscore_dan_tanggal_1900_anomali_bug_004(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['mitra', 'asal_mitra', 'bidang_mitra', 'nomor_dokumen', 'judul', 'tgl_mulai', 'tgl_berakhir', 'tingkat', 'tridharma', 'is_magang'],
            // Baris 2 (TC-IMP-07): nilai 'NA' / 'N/A' di kolom opsional -> harus Valid (dianggap kosong).
            // tgl_berakhir bukan kolom opsional (audit #7, temuan SQA 15/12): NA di sana = Anomali, diuji di test ..._audit_bug046.
            ['PT Mitra Opsional NA', 'NA', 'N/A', 'MOU-NA-001', 'Kerjasama Dengan Kolom Opsional NA', '2026-03-10', '2028-03-10', 'Institusi', 'NA', 'NA'],
            // Baris 3 (TC-IMP-11 / BUG-004): nomor_dokumen berisi '_' -> harus Anomali
            ['PT Mitra Underscore', 'Nasional', 'Industri', '_', 'Kerjasama Nomor Underscore', '2026-03-10', '2028-03-10', 'Institusi', 'Pendidikan', 'tidak'],
            // Baris 4 (TC-IMP-14 / BUG-004): tgl_mulai = 1900-01-01 -> harus Anomali
            ['PT Mitra Tahun 1900', 'Nasional', 'Industri', 'MOU-1900-001', 'Kerjasama Tanggal 1900', '1900-01-01', '2028-03-10', 'Institusi', 'Pendidikan', 'ya'],
        ]);

        $tmpPath = tempnam(sys_get_temp_dir(), 'impor_bug004_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tmpPath);

        $upload = new UploadedFile(
            $tmpPath,
            'impor_bug004.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $previewRes = $this->post('/api/modul-b/impor/pratinjau', [
            'jenis' => 'MoU',
            'file' => $upload,
        ]);

        @unlink($tmpPath);

        $previewRes->assertStatus(201)
            ->assertJsonPath('data.jumlah_baris', 3)
            ->assertJsonPath('data.jumlah_valid', 1)
            ->assertJsonPath('data.jumlah_anomali', 2)
            ->assertJsonPath('data.baris.0.hasil', 'Valid')
            ->assertJsonPath('data.baris.0.alasan', null)
            ->assertJsonPath('data.baris.1.hasil', 'Anomali')
            ->assertJsonPath('data.baris.2.hasil', 'Anomali');

        $batchId = $previewRes->json('data.id');

        // Eksekusi mode 'Semua' (seperti TC-IMP-29): baris NA opsional hanya kurang PDF, baris anomali jadi 'Belum lengkap' tanpa error
        $execRes = $this->postJson("/api/modul-b/impor/{$batchId}/eksekusi", [
            'mode_impor' => 'Semua',
        ]);
        $execRes->assertStatus(200)
            ->assertJsonPath('data.status', 'Diimpor');

        $naskahNaId = $execRes->json('data.baris.0.naskah_id');
        $naskahUnderscoreId = $execRes->json('data.baris.1.naskah_id');
        $naskah1900Id = $execRes->json('data.baris.2.naskah_id');

        $this->assertDatabaseHas('naskah', [
            'id' => $naskahNaId,
            'nomor_dokumen' => 'MOU-NA-001',
            'tgl_berakhir' => '2028-03-10',
            'status' => 'Draft',
            'label_draf' => 'Perlu PDF',
        ]);
        $this->assertDatabaseHas('naskah', [
            'id' => $naskahUnderscoreId,
            'nomor_dokumen' => null,
            'status' => 'Draft',
            'label_draf' => 'Belum lengkap',
        ]);
        $this->assertDatabaseHas('naskah', [
            'id' => $naskah1900Id,
            'tgl_mulai' => null,
            'status' => 'Draft',
            'label_draf' => 'Belum lengkap',
        ]);
    }

    /**
     * Audit BUG-011 (TC-IMP-37, US-2.12 no. 3): berkas impor maksimal 10 MB.
     */
    public function test_berkas_impor_lebih_dari_10_mb_ditolak_audit_bug011(): void
    {
        $this->post('/api/modul-b/impor/pratinjau', [
            'jenis' => 'MoU',
            'file' => UploadedFile::fake()->create('besar.xlsx', 10241, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
        ], ['Accept' => 'application/json'])->assertStatus(422)->assertJsonValidationErrors('file');
    }

    /**
     * Audit BUG-005 (TC-IMP-15, TC-IMP-17): pratinjau impor mendeteksi duplikat antarbaris dalam satu file
     * baik berdasarkan nomor dokumen yang sama maupun kombinasi mitra + judul + tgl_mulai yang sama.
     */
    public function test_pratinjau_impor_mendeteksi_duplikat_dalam_satu_file_audit_bug005(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['mitra', 'asal_mitra', 'bidang_mitra', 'nomor_dokumen', 'judul', 'tgl_mulai', 'tgl_berakhir', 'tingkat', 'tridharma', 'is_magang'],
            // Baris 2: baris pertama (acuan) -> Valid
            ['PT Nusantara Digital', 'Nasional', 'Industri', '001/ITDEL/MOU/2026', 'Kerja Sama Transformasi Digital', '2026-02-15', '2029-02-15', 'Institusi', 'Pendidikan', 'ya'],
            // Baris 3 (TC-IMP-15): nomor dokumen sama dengan baris 2 (beda huruf besar/kecil) -> Anomali dugaan duplikat
            ['PT Mitra Berbeda', 'Nasional', 'Industri', '001/itdel/mou/2026', 'Judul Berbeda', '2026-05-01', '2029-05-01', 'Institusi', 'Pendidikan', 'tidak'],
            // Baris 4 (TC-IMP-17): nomor dokumen beda, tetapi mitra + judul + tgl_mulai sama dengan baris 2 (termasuk spasi ganda & format tanggal d/m/Y) -> Anomali dugaan duplikat
            ['  pt   nusantara  digital ', 'Nasional', 'Industri', '002/ITDEL/MOU/2026', 'kerja  sama   transformasi digital', '15/02/2026', '2029-02-15', 'Institusi', 'Pendidikan', 'ya'],
            // Baris 5: baris unik lainnya -> Valid
            ['PT Mitra Unik Lain', 'Nasional', 'Pendidikan', '003/ITDEL/MOU/2026', 'Kerja Sama Riset Kampus', '2026-04-10', '2029-04-10', 'Institusi', 'Penelitian', 'tidak'],
        ]);

        $tmpPath = tempnam(sys_get_temp_dir(), 'impor_bug005_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tmpPath);

        $upload = new UploadedFile(
            $tmpPath,
            'impor_bug005.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $previewRes = $this->post('/api/modul-b/impor/pratinjau', [
            'jenis' => 'MoU',
            'file' => $upload,
        ], ['Accept' => 'application/json']);

        @unlink($tmpPath);

        $previewRes->assertStatus(201)
            ->assertJsonPath('data.jumlah_baris', 4)
            ->assertJsonPath('data.jumlah_valid', 2)
            ->assertJsonPath('data.jumlah_anomali', 2)
            ->assertJsonPath('data.baris.0.nomor_baris_excel', 2)
            ->assertJsonPath('data.baris.0.hasil', 'Valid')
            ->assertJsonPath('data.baris.1.nomor_baris_excel', 3)
            ->assertJsonPath('data.baris.1.hasil', 'Anomali')
            ->assertJsonPath('data.baris.2.nomor_baris_excel', 4)
            ->assertJsonPath('data.baris.2.hasil', 'Anomali')
            ->assertJsonPath('data.baris.3.nomor_baris_excel', 5)
            ->assertJsonPath('data.baris.3.hasil', 'Valid');

        $alasanBaris3 = implode(' ', $previewRes->json('data.baris.1.alasan') ?? []);
        $alasanBaris4 = implode(' ', $previewRes->json('data.baris.2.alasan') ?? []);

        $this->assertStringContainsString('dugaan duplikat', mb_strtolower($alasanBaris3));
        $this->assertStringContainsString('baris 2', mb_strtolower($alasanBaris3));
        $this->assertStringContainsString('dugaan duplikat', mb_strtolower($alasanBaris4));
        $this->assertStringContainsString('baris 2', mb_strtolower($alasanBaris4));
    }

    /**
     * Temuan baru SQA 15/12 + BUG-046 (TC-UIM-07): hasil pratinjau harus konsisten dengan hasil impor.
     * - tgl_berakhir kosong/"NA" (bukan tanpa batas waktu) dan tingkat kosong = Anomali di pratinjau,
     *   karena setelah diimpor naskahnya pasti "Belum lengkap".
     * - Baris Anomali yang ikut "Impor semua" disimpan sebagai Draft "Belum lengkap", bukan "Perlu PDF".
     */
    public function test_pratinjau_konsisten_dengan_hasil_impor_tgl_berakhir_dan_anomali_belum_lengkap_audit_bug046(): void
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->fromArray([
            ['mitra', 'asal_mitra', 'bidang_mitra', 'nomor_dokumen', 'judul', 'tgl_mulai', 'tgl_berakhir', 'tingkat', 'tridharma', 'induk_nomor'],
            // Baris 2: lengkap -> Valid, setelah impor "Perlu PDF"
            ['PT Konsisten Satu', 'Nasional', 'Industri', 'KONS/001', 'Kerja Sama Lengkap', '2026-01-10', '2029-01-10', 'Institusi', 'Pendidikan', ''],
            // Baris 3: berlaku s.d. "NA" -> Anomali (tanggal berakhir wajib)
            ['PT Konsisten Dua', 'Nasional', 'Industri', 'KONS/002', 'Kerja Sama Berakhir NA', '2026-01-10', 'NA', 'Institusi', 'Pendidikan', ''],
            // Baris 4: "Masih Berlaku" = tanpa batas waktu -> tetap Valid
            ['PT Konsisten Tiga', 'Nasional', 'Industri', 'KONS/003', 'Kerja Sama Tanpa Batas', '2026-01-10', 'Masih Berlaku', 'Institusi', 'Pendidikan', ''],
            // Baris 5: tingkat kosong -> Anomali (tingkat wajib)
            ['PT Konsisten Empat', 'Nasional', 'Industri', 'KONS/004', 'Kerja Sama Tanpa Tingkat', '2026-01-10', '2029-01-10', '', 'Pendidikan', ''],
            // Baris 6: MoU dengan induk -> Anomali; setelah "Impor semua" harus "Belum lengkap" (BUG-046)
            ['PT Konsisten Lima', 'Nasional', 'Industri', 'KONS/005', 'Kerja Sama Berinduk', '2026-01-10', '2029-01-10', 'Institusi', 'Pendidikan', 'KONS/001'],
        ]);
        $tmpPath = tempnam(sys_get_temp_dir(), 'impor_konsisten_').'.xlsx';
        (new Xlsx($spreadsheet))->save($tmpPath);
        $upload = new UploadedFile($tmpPath, 'impor_konsisten.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $preview = $this->post('/api/modul-b/impor/pratinjau', ['jenis' => 'MoU', 'file' => $upload], ['Accept' => 'application/json']);
        @unlink($tmpPath);

        $preview->assertStatus(201)
            ->assertJsonPath('data.jumlah_baris', 5)
            ->assertJsonPath('data.jumlah_valid', 2)
            ->assertJsonPath('data.jumlah_anomali', 3)
            ->assertJsonPath('data.baris.0.hasil', 'Valid')
            ->assertJsonPath('data.baris.1.hasil', 'Anomali')
            ->assertJsonPath('data.baris.2.hasil', 'Valid')
            ->assertJsonPath('data.baris.3.hasil', 'Anomali')
            ->assertJsonPath('data.baris.4.hasil', 'Anomali');
        $this->assertStringContainsString('Tanggal berakhir wajib diisi', implode(' ', $preview->json('data.baris.1.alasan')));
        $this->assertStringContainsString('Tingkat wajib diisi', implode(' ', $preview->json('data.baris.3.alasan')));
        $this->assertStringContainsString('MoU tidak boleh memiliki induk', implode(' ', $preview->json('data.baris.4.alasan')));

        $this->postJson('/api/modul-b/impor/'.$preview->json('data.id').'/eksekusi', ['mode_impor' => 'Semua'])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'Diimpor');

        $label = fn (string $nomor) => Naskah::where('nomor_dokumen', $nomor)->firstOrFail()->label_draf;
        // Valid -> hanya kurang PDF
        $this->assertSame('Perlu PDF', $label('KONS/001'));
        $this->assertSame('Perlu PDF', $label('KONS/003'));
        // Anomali -> Belum lengkap, sama dengan yang dijanjikan pratinjau
        $this->assertSame('Belum lengkap', $label('KONS/002'));
        $this->assertSame('Belum lengkap', $label('KONS/004'));
        $this->assertSame('Belum lengkap', $label('KONS/005'));
        $this->assertNull(Naskah::where('nomor_dokumen', 'KONS/005')->firstOrFail()->induk_id);
    }

    /**
     * Audit BUG-042 (TC-UIM-11): impor hanya menerima berkas .xlsx; berkas .csv, .xls, dan .txt ditolak 422.
     */
    public function test_berkas_impor_selain_xlsx_seperti_csv_dan_xls_ditolak_audit_bug042(): void
    {
        $csvFile = UploadedFile::fake()->createWithContent(
            'impor.csv',
            "mitra,nomor_dokumen,judul,tgl_mulai,tgl_berakhir,tingkat\nPT CSV,MOU-CSV-1,Judul CSV,2026-01-10,2028-01-10,Institusi\n"
        );
        $this->post('/api/modul-b/impor/pratinjau', [
            'jenis' => 'MoU',
            'file' => $csvFile,
        ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors('file');

        $xlsFile = UploadedFile::fake()->create('impor.xls', 16, 'application/vnd.ms-excel');
        $this->post('/api/modul-b/impor/pratinjau', [
            'jenis' => 'MoU',
            'file' => $xlsFile,
        ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');

        $txtFile = UploadedFile::fake()->createWithContent('impor.txt', 'data teks');
        $this->post('/api/modul-b/impor/pratinjau', [
            'jenis' => 'MoU',
            'file' => $txtFile,
        ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');
    }
}
