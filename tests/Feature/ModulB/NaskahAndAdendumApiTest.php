<?php

namespace Tests\Feature\ModulB;

use App\Models\ModulB\Fakultas;
use App\Models\ModulB\Mitra;
use App\Models\ModulB\Naskah;
use App\Models\ModulB\Pengguna;
use App\Models\ModulB\Prodi;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class NaskahAndAdendumApiTest extends ModulBTestCase
{
    public function test_aturan_edit_naskah_berdasarkan_status_draft_aktif_dan_nonaktif(): void
    {
        $mitra = Mitra::firstOrFail();
        $pengguna = Pengguna::firstOrFail();

        $buat = function (string $judul, string $status, ?string $tglBerakhir) use ($mitra, $pengguna): Naskah {
            return Naskah::create([
                'jenis' => 'MoU',
                'mitra_id' => $mitra->id,
                'nomor_dokumen' => 'UPD/'.uniqid(),
                'judul' => $judul,
                'tgl_mulai' => now()->subYears(2)->toDateString(),
                'tgl_berakhir' => $tglBerakhir,
                'tingkat' => 'Institusi',
                'berkas_pdf_path' => 'modul-b/naskah/pdf/asli-ttd.pdf',
                'status' => $status,
                'dibuat_oleh' => $pengguna->id,
            ]);
        };

        // 1. Draft: boleh diedit metadata maupun unggah/ganti PDF
        $draft = Naskah::create([
            'jenis' => 'MoU',
            'judul' => 'Judul Draft Lama',
            'status' => 'Draft',
            'label_draf' => 'Belum lengkap',
            'dibuat_oleh' => $pengguna->id,
        ]);
        $this->putJson("/api/modul-b/naskah/{$draft->id}", ['judul' => 'Judul Draft Baru'])
            ->assertStatus(200);
        $this->assertDatabaseHas('naskah', ['id' => $draft->id, 'judul' => 'Judul Draft Baru']);

        // 2. Aktif: BOLEH koreksi data entry / typo metadata di sistem (200 OK)
        $aktif = $buat('Judul Aktif Typo', 'Aktif', now()->addYear()->toDateString());
        $this->putJson("/api/modul-b/naskah/{$aktif->id}", [
            'judul' => 'Judul Aktif Sudah Dikoreksi',
            'penandatangan_itdel' => 'Rektor IT Del',
        ])->assertStatus(200)
            ->assertJsonPath('data.judul', 'Judul Aktif Sudah Dikoreksi')
            ->assertJsonPath('data.penandatangan_itdel', 'Rektor IT Del');
        $this->assertDatabaseHas('naskah', [
            'id' => $aktif->id,
            'judul' => 'Judul Aktif Sudah Dikoreksi',
            'berkas_pdf_path' => 'modul-b/naskah/pdf/asli-ttd.pdf',
        ]);

        // 3. Akan berakhir (Aktif, sisa 10 hari): BOLEH koreksi data entry / typo metadata (200 OK)
        $akanBerakhir = $buat('Judul Akan Berakhir Typo', 'Aktif', now()->addDays(10)->toDateString());
        $this->putJson("/api/modul-b/naskah/{$akanBerakhir->id}", [
            'judul' => 'Judul Akan Berakhir Dikoreksi',
        ])->assertStatus(200)
            ->assertJsonPath('data.judul', 'Judul Akan Berakhir Dikoreksi');

        // 4. Aktif mencoba mengganti dokumen PDF yang sudah TTD -> DITOLAK 422 (wajib lewat Adendum)
        $pdfBaru = UploadedFile::fake()->create('ganti-ttd.pdf', 100, 'application/pdf');
        $this->post("/api/modul-b/naskah/{$aktif->id}", [
            '_method' => 'PUT',
            'judul' => 'Coba Ganti PDF',
            'berkas_pdf' => $pdfBaru,
        ])->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonFragment([
                'message' => 'Dokumen PDF naskah Aktif yang sudah ditandatangani tidak dapat diganti lewat Edit. Gunakan fitur Adendum untuk mengunggah dokumen perubahan.',
            ]);
        $this->assertDatabaseHas('naskah', [
            'id' => $aktif->id,
            'judul' => 'Judul Aktif Sudah Dikoreksi',
            'berkas_pdf_path' => 'modul-b/naskah/pdf/asli-ttd.pdf',
        ]);

        // 5. Aktif mencoba menurunkan status kembali ke Draft -> DITOLAK 422
        $this->putJson("/api/modul-b/naskah/{$aktif->id}", [
            'status' => 'Draft',
        ])->assertStatus(422)
            ->assertJsonPath('success', false);
        $this->assertDatabaseHas('naskah', ['id' => $aktif->id, 'status' => 'Aktif']);

        // 6a. Nonaktif fisik ditolak -> Perpanjang
        $nonaktif = $buat('Judul Nonaktif', 'Nonaktif', now()->subDay()->toDateString());
        $this->putJson("/api/modul-b/naskah/{$nonaktif->id}", ['judul' => 'Diubah'])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonFragment(['message' => 'Naskah berstatus Nonaktif tidak dapat diubah. Gunakan fitur Perpanjang.']);
        $this->assertDatabaseHas('naskah', ['id' => $nonaktif->id, 'judul' => 'Judul Nonaktif']);

        // 6b. Kedaluwarsa kemarin (status fisik masih Aktif, belum kena cron) ditolak -> Perpanjang (TC-STS-12)
        $kedaluwarsa = $buat('Judul Kedaluwarsa', 'Aktif', now()->subDay()->toDateString());
        $this->putJson("/api/modul-b/naskah/{$kedaluwarsa->id}", ['judul' => 'Diubah'])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonFragment(['message' => 'Naskah berstatus Nonaktif tidak dapat diubah. Gunakan fitur Perpanjang.']);
        $this->assertDatabaseHas('naskah', ['id' => $kedaluwarsa->id, 'judul' => 'Judul Kedaluwarsa']);
    }

    public function test_siklus_hidup_naskah_mou_pks_ia_perpanjangan_dan_adendum(): void
    {
        $mitra = Mitra::firstOrFail();
        $fite = Fakultas::where('kode', 'FITE')->firstOrFail();
        $ifProdi = Prodi::where('kode', 'S1-IF')->firstOrFail();

        // 1. Buat Draft MoU belum lengkap -> label_draf otomatis 'Belum lengkap'
        $draftRes = $this->postJson('/api/modul-b/naskah', [
            'jenis' => 'MoU',
            'mitra_id' => $mitra->id,
            'judul' => 'Draft MoU Awal',
            'status' => 'Draft',
        ]);
        $draftRes->assertStatus(201)
            ->assertJsonPath('data.status', 'Draft')
            ->assertJsonPath('data.label_draf', 'Belum lengkap')
            ->assertJsonPath('data.kode_dokumen', 'DOC-01');

        $draftId = $draftRes->json('data.id');

        // Update Draft agar metadata lengkap tapi tanpa PDF -> label_draf otomatis 'Perlu PDF'
        $this->putJson("/api/modul-b/naskah/{$draftId}", [
            'nomor_dokumen' => '001/ITDEL/MOU/2026',
            'tgl_mulai' => now()->toDateString(),
            'tgl_berakhir' => now()->addDays(20)->toDateString(),
            'tingkat' => 'Institusi',
            'status' => 'Draft',
        ])->assertStatus(200)
            ->assertJsonPath('data.label_draf', 'Perlu PDF');

        // Terbitkan Draft menjadi Aktif dengan upload PDF & Lampiran
        $pdfMou = UploadedFile::fake()->create('mou.pdf', 100, 'application/pdf');
        $lampiranMou = UploadedFile::fake()->create('lampiran.docx', 50);

        $publishRes = $this->post("/api/modul-b/naskah/{$draftId}", [
            '_method' => 'PUT',
            'status' => 'Aktif',
            'berkas_pdf' => $pdfMou,
            'berkas_lampiran' => $lampiranMou,
            'tridharma' => ['Pendidikan', 'Penelitian'],
        ]);
        $publishRes->assertStatus(200)
            ->assertJsonPath('data.status', 'Aktif')
            ->assertJsonPath('data.label_draf', null)
            ->assertJsonPath('data.akan_berakhir', true)
            ->assertJsonPath('data.mou_induk_id', $draftId);

        // Unduh PDF & Lampiran
        $this->get("/api/modul-b/naskah/{$draftId}/unduh-pdf")->assertStatus(200);
        $this->get("/api/modul-b/naskah/{$draftId}/unduh-lampiran")->assertStatus(200);

        // Hapus naskah Aktif ditolak
        $this->deleteJson("/api/modul-b/naskah/{$draftId}")->assertStatus(422);

        // 2. Buat PKS Aktif tingkat Unit (dalam 1 transaksi bersama naskah_unit & tridharma)
        $pdfPks = UploadedFile::fake()->create('pks.pdf', 100, 'application/pdf');
        $pksRes = $this->post('/api/modul-b/naskah', [
            'jenis' => 'PKS',
            'induk_id' => $draftId,
            'mitra_id' => $mitra->id,
            'nomor_dokumen' => '001/ITDEL/PKS/2026',
            'judul' => 'PKS Magang Industri Informatika',
            'tgl_mulai' => now()->toDateString(),
            'tgl_berakhir' => now()->addYear()->toDateString(),
            'tingkat' => 'Unit',
            'is_magang' => 1,
            'status' => 'Aktif',
            'berkas_pdf' => $pdfPks,
            'units' => [
                ['fakultas_id' => $fite->id, 'prodi_id' => $ifProdi->id],
            ],
            'tridharma' => ['Pendidikan', 'PKM'],
        ]);
        $pksRes->assertStatus(201)
            ->assertJsonPath('data.jenis', 'PKS')
            ->assertJsonPath('data.induk_id', $draftId)
            ->assertJsonPath('data.mou_induk_id', $draftId)
            ->assertJsonPath('data.is_magang', true)
            ->assertJsonCount(1, 'data.units');

        $pksId = $pksRes->json('data.id');

        // 3. Buat IA Aktif (induk = PKS) -> mou_induk_id otomatis menunjuk MoU!
        $pdfIa = UploadedFile::fake()->create('ia.pdf', 100, 'application/pdf');
        $iaRes = $this->post('/api/modul-b/naskah', [
            'jenis' => 'IA',
            'induk_id' => $pksId,
            'mitra_id' => $mitra->id,
            'nomor_dokumen' => '001/ITDEL/IA/2026',
            'judul' => 'IA Kuliah Tamu Informatika',
            'tgl_mulai' => now()->toDateString(),
            'tgl_berakhir' => now()->addMonths(6)->toDateString(),
            'tingkat' => 'Unit',
            'status' => 'Aktif',
            'berkas_pdf' => $pdfIa,
            'units' => [
                ['fakultas_id' => $fite->id, 'prodi_id' => $ifProdi->id],
            ],
            'tridharma' => ['Pendidikan'],
        ]);
        $iaRes->assertStatus(201)
            ->assertJsonPath('data.induk_id', $pksId)
            ->assertJsonPath('data.mou_induk_id', $draftId);

        // 4. Cek duplikat berdasarkan nomor dokumen
        $this->postJson('/api/modul-b/naskah/cek-duplikat', [
            'jenis' => 'PKS',
            'nomor_dokumen' => '001/itdel/pks/2026',
        ])->assertStatus(200)
            ->assertJsonPath('data.terdeteksi_duplikat', true)
            ->assertJsonPath('data.jumlah', 1);

        // 5. Filter GET /api/modul-b/naskah
        $this->getJson("/api/modul-b/naskah?jenis=PKS&is_magang=true&fakultas_id={$fite->id}&prodi_id={$ifProdi->id}&tridharma=PKM&q=Magang")
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $pksId);

        // 6. Perpanjangan pada naskah Aktif ditolak (khusus Nonaktif sesuai aturan PM)
        $this->postJson("/api/modul-b/naskah/{$draftId}/perpanjang", [
            'nomor_dokumen' => '002/ITDEL/MOU/2027',
            'tgl_mulai' => now()->addDays(21)->toDateString(),
            'tgl_berakhir' => now()->addYears(3)->toDateString(),
            'status' => 'Draft',
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        // 7. Adendum pada naskah Aktif -> Sukses + Unduh PDF
        $pdfAdendum = UploadedFile::fake()->create('adendum-1.pdf', 80, 'application/pdf');
        $adendumRes = $this->post("/api/modul-b/naskah/{$draftId}/adendum", [
            'nomor' => 'ADD-01/ITDEL/2026',
            'tanggal' => now()->toDateString(),
            'keterangan' => 'Penambahan ruang lingkup magang.',
            'berkas_pdf' => $pdfAdendum,
        ]);
        $adendumRes->assertStatus(201)
            ->assertJsonPath('data.naskah_id', $draftId);

        $adendumId = $adendumRes->json('data.id');
        $this->getJson("/api/modul-b/naskah/{$draftId}/adendum")
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1);
        $this->get("/api/modul-b/adendum/{$adendumId}/unduh-pdf")->assertStatus(200);

        // 8. Naskah Nonaktif (habis masa berlaku) -> Adendum ditolak, Perpanjang sukses
        $pdfNonaktif = UploadedFile::fake()->create('mou-lama.pdf', 90, 'application/pdf');
        $nonaktifId = $this->post('/api/modul-b/naskah', [
            'jenis' => 'MoU',
            'mitra_id' => $mitra->id,
            'nomor_dokumen' => '000/ITDEL/MOU/2023',
            'judul' => 'MoU Lama Sudah Berakhir',
            'tgl_mulai' => now()->subYears(3)->toDateString(),
            'tgl_berakhir' => now()->subDay()->toDateString(),
            'tingkat' => 'Institusi',
            // Audit #6: Nonaktif tidak diisi manual. Naskah lama dicatat Aktif; karena tgl_berakhir sudah lewat,
            // sistem (v_naskah.status_terkini) otomatis menganggapnya Nonaktif.
            'status' => 'Aktif',
            'berkas_pdf' => $pdfNonaktif,
        ])->assertStatus(201)->json('data.id');

        $pdfAdendumNonaktif = UploadedFile::fake()->create('adendum-nonaktif.pdf', 80, 'application/pdf');
        $this->post("/api/modul-b/naskah/{$nonaktifId}/adendum", [
            'nomor' => 'ADD-ERR/2026',
            'tanggal' => now()->toDateString(),
            'berkas_pdf' => $pdfAdendumNonaktif,
        ])->assertStatus(422);

        $perpanjangRes = $this->postJson("/api/modul-b/naskah/{$nonaktifId}/perpanjang", [
            'nomor_dokumen' => '002/ITDEL/MOU/2027',
            'tgl_mulai' => now()->toDateString(),
            'tgl_berakhir' => now()->addYears(3)->toDateString(),
            'status' => 'Draft',
        ]);
        $perpanjangRes->assertStatus(201)
            ->assertJsonPath('data.perpanjangan_dari_id', $nonaktifId)
            ->assertJsonPath('data.status', 'Draft');

        $perpanjanganId = $perpanjangRes->json('data.id');

        // Adendum pada naskah Draft -> Ditolak (422)
        $pdfAdendum2 = UploadedFile::fake()->create('adendum-2.pdf', 80, 'application/pdf');
        $this->post("/api/modul-b/naskah/{$perpanjanganId}/adendum", [
            'nomor' => 'ADD-02/ITDEL/2026',
            'tanggal' => now()->toDateString(),
            'berkas_pdf' => $pdfAdendum2,
        ])->assertStatus(422);

        // Detail MoU Aktif memuat anak & adendum; Detail MoU Nonaktif memuat perpanjangan_berikutnya
        $this->getJson("/api/modul-b/naskah/{$draftId}")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data.anak')
            ->assertJsonCount(1, 'data.adendum');

        $this->getJson("/api/modul-b/naskah/{$nonaktifId}")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data.perpanjangan_berikutnya');

        // Hapus naskah Draft perpanjangan -> Sukses
        $this->deleteJson("/api/modul-b/naskah/{$perpanjanganId}")
            ->assertStatus(200)
            ->assertJsonPath('success', true);
    }

    /**
     * Audit B3 (K1): berkas hanya boleh masuk lewat unggahan. Path berkas berupa teks dari klien
     * (berkas_pdf_path / berkas_lampiran_path) diabaikan, sehingga naskah tidak bisa terbit dengan PDF naskah lain.
     */
    public function test_path_berkas_dari_klien_diabaikan_audit_b3(): void
    {
        $mitra = Mitra::create(['nama' => 'PT Uji Path Berkas']);
        $pengguna = Pengguna::firstOrFail();
        $pathKorban = 'modul-b/naskah/pdf/milik-naskah-lain.pdf';
        $lampiranKorban = 'modul-b/naskah/lampiran/milik-naskah-lain.xlsx';
        Naskah::create([
            'jenis' => 'MoU',
            'mitra_id' => $mitra->id,
            'nomor_dokumen' => 'KORBAN/001',
            'judul' => 'Naskah korban',
            'tgl_mulai' => now()->toDateString(),
            'tgl_berakhir' => now()->addYear()->toDateString(),
            'tingkat' => 'Institusi',
            'berkas_pdf_path' => $pathKorban,
            'berkas_lampiran_path' => $lampiranKorban,
            'status' => 'Aktif',
            'dibuat_oleh' => $pengguna->id,
        ]);

        // 1. Terbit Aktif tanpa unggahan PDF, hanya menempelkan path naskah lain: path diabaikan, sehingga
        //    data dianggap belum lengkap dan tersimpan sebagai Draft tanpa PDF (audit #5), bukan Aktif.
        $palsu = $this->postJson('/api/modul-b/naskah', [
            'jenis' => 'MoU',
            'mitra_id' => $mitra->id,
            'nomor_dokumen' => 'PALSU/001',
            'judul' => 'Naskah palsu',
            'tgl_mulai' => now()->toDateString(),
            'tgl_berakhir' => now()->addYear()->toDateString(),
            'tingkat' => 'Institusi',
            'status' => 'Aktif',
            'berkas_pdf_path' => $pathKorban,
        ])->assertStatus(201)
            ->assertJsonPath('data.status', 'Draft')
            ->assertJsonPath('data.label_draf', 'Perlu PDF');
        $this->assertNull(Naskah::findOrFail($palsu->json('data.id'))->berkas_pdf_path);
        $this->assertSame(1, Naskah::where('berkas_pdf_path', $pathKorban)->count());

        // 2. Draft: path teks tidak tersimpan.
        $draftId = $this->postJson('/api/modul-b/naskah', [
            'jenis' => 'MoU',
            'mitra_id' => $mitra->id,
            'judul' => 'Draft dengan path palsu',
            'status' => 'Draft',
            'berkas_pdf_path' => $pathKorban,
            'berkas_lampiran_path' => $lampiranKorban,
        ])->assertStatus(201)->json('data.id');
        $this->assertDatabaseHas('naskah', ['id' => $draftId, 'berkas_pdf_path' => null, 'berkas_lampiran_path' => null]);

        // 3. Edit Draft: path teks tidak bisa ditempelkan.
        $this->putJson("/api/modul-b/naskah/{$draftId}", [
            'judul' => 'Draft diedit',
            'berkas_pdf_path' => $pathKorban,
            'berkas_lampiran_path' => $lampiranKorban,
        ])->assertStatus(200);
        $this->assertDatabaseHas('naskah', ['id' => $draftId, 'judul' => 'Draft diedit', 'berkas_pdf_path' => null, 'berkas_lampiran_path' => null]);

        // 4. Perpanjang: path teks tidak ikut ke naskah baru.
        $kedaluwarsa = Naskah::create([
            'jenis' => 'MoU',
            'mitra_id' => $mitra->id,
            'nomor_dokumen' => 'LAMA/001',
            'judul' => 'Naskah kedaluwarsa',
            'tgl_mulai' => now()->subYears(2)->toDateString(),
            'tgl_berakhir' => now()->subDay()->toDateString(),
            'tingkat' => 'Institusi',
            'berkas_pdf_path' => 'modul-b/naskah/pdf/lama.pdf',
            'status' => 'Aktif',
            'dibuat_oleh' => $pengguna->id,
        ]);
        $baruId = $this->postJson("/api/modul-b/naskah/{$kedaluwarsa->id}/perpanjang", [
            'status' => 'Draft',
            'berkas_pdf_path' => $pathKorban,
            'berkas_lampiran_path' => $lampiranKorban,
        ])->assertStatus(201)->json('data.id');
        $this->assertDatabaseHas('naskah', ['id' => $baruId, 'berkas_pdf_path' => null, 'berkas_lampiran_path' => null]);
    }

    /**
     * Audit B14 / F12 (N3): alamat mitra dari form Catat dikirim bersama naskah (alamat_mitra) dan diterapkan
     * dalam transaksi yang sama. Simpan gagal tidak mengubah mitra; perubahan berhasil tercatat di audit log.
     */
    public function test_alamat_mitra_dari_form_catat_ikut_transaksi_naskah_audit_b14(): void
    {
        $mitra = Mitra::create(['nama' => 'PT Alamat Lama', 'alamat' => 'Jl. Lama No. 1']);

        // 1. Simpan naskah gagal di database (trigger hierarki: induk IA harus PKS, bukan MoU):
        //    alamat mitra tidak boleh berubah. (Aktif tanpa PDF kini tersimpan sebagai Draft, audit #5.)
        $indukMou = Naskah::create([
            'jenis' => 'MoU',
            'judul' => 'MoU bukan induk IA',
            'status' => 'Draft',
            'dibuat_oleh' => Pengguna::firstOrFail()->id,
        ]);
        $this->postJson('/api/modul-b/naskah', [
            'jenis' => 'IA',
            'induk_id' => $indukMou->id,
            'mitra_id' => $mitra->id,
            'alamat_mitra' => 'Jl. Baru No. 2',
            'nomor_dokumen' => 'ALAMAT/GAGAL',
            'judul' => 'Naskah gagal',
            'tgl_mulai' => now()->toDateString(),
            'tingkat' => 'Institusi',
            'status' => 'Draft',
        ])->assertStatus(422);
        $this->assertDatabaseMissing('naskah', ['nomor_dokumen' => 'ALAMAT/GAGAL']);
        $this->assertDatabaseHas('mitra', ['id' => $mitra->id, 'alamat' => 'Jl. Lama No. 1']);

        // 2. Simpan berhasil: alamat diperbarui dan tercatat (lama -> baru) di audit log.
        $this->postJson('/api/modul-b/naskah', [
            'jenis' => 'MoU',
            'mitra_id' => $mitra->id,
            'alamat_mitra' => '  Jl. Baru No. 2 ',
            'judul' => 'Draft dengan alamat baru',
            'status' => 'Draft',
        ])->assertStatus(201);
        $this->assertDatabaseHas('mitra', ['id' => $mitra->id, 'alamat' => 'Jl. Baru No. 2']);

        $log = DB::table('audit_logs')->where('action', 'UPDATE_MITRA')->where('entity_id', (string) $mitra->id)->sole();
        $this->assertSame(['alamat' => 'Jl. Lama No. 1'], json_decode($log->old_value, true));
        $this->assertSame(['alamat' => 'Jl. Baru No. 2'], json_decode($log->new_value, true));

        // 3. Alamat kosong atau sama tidak menghapus / tidak mencatat apa pun.
        $this->postJson('/api/modul-b/naskah', [
            'jenis' => 'MoU',
            'mitra_id' => $mitra->id,
            'alamat_mitra' => '',
            'judul' => 'Draft tanpa alamat',
            'status' => 'Draft',
        ])->assertStatus(201);
        $this->postJson('/api/modul-b/naskah', [
            'jenis' => 'MoU',
            'mitra_id' => $mitra->id,
            'alamat_mitra' => 'Jl. Baru No. 2',
            'judul' => 'Draft alamat sama',
            'status' => 'Draft',
        ])->assertStatus(201);
        $this->assertDatabaseHas('mitra', ['id' => $mitra->id, 'alamat' => 'Jl. Baru No. 2']);
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'UPDATE_MITRA')->count());

        // 4. Lanjutkan Draf (PUT dari saveNaskahToApi): alamat juga lewat transaksi naskah dan tercatat.
        $draftId = Naskah::where('judul', 'Draft tanpa alamat')->value('id');
        $this->post("/api/modul-b/naskah/{$draftId}", [
            '_method' => 'PUT',
            'mitra_id' => $mitra->id,
            'alamat_mitra' => 'Jl. Ketiga No. 3',
            'judul' => 'Draft dilanjutkan',
            'status' => 'Draft',
        ], ['Accept' => 'application/json'])->assertOk();
        $this->assertDatabaseHas('mitra', ['id' => $mitra->id, 'alamat' => 'Jl. Ketiga No. 3']);
        $log = DB::table('audit_logs')->where('action', 'UPDATE_MITRA')->orderByDesc('created_at')->orderByDesc('seq')->first();
        $this->assertSame(['alamat' => 'Jl. Baru No. 2'], json_decode($log->old_value, true));
        $this->assertSame(['alamat' => 'Jl. Ketiga No. 3'], json_decode($log->new_value, true));
        $this->assertSame(2, DB::table('audit_logs')->where('action', 'UPDATE_MITRA')->count());
    }

    /**
     * Audit B5 (S3) + kasus uji SQA TC-DUP-08..13 (BUG-010, BUG-012): duplikat dijaga server.
     * Simpan duplikat tanpa alasan ditolak 409 beserta daftar naskah yang mirip; alasan 5..1000 karakter.
     */
    public function test_simpan_duplikat_wajib_alasan_audit_b5(): void
    {
        $mitra = Mitra::create(['nama' => 'PT Uji Duplikat']);
        $asli = Naskah::create([
            'jenis' => 'MoU',
            'mitra_id' => $mitra->id,
            'nomor_dokumen' => 'DUP/B5/001',
            'judul' => 'MoU asli',
            'tgl_mulai' => now()->toDateString(),
            'tgl_berakhir' => now()->addYear()->toDateString(),
            'tingkat' => 'Institusi',
            'berkas_pdf_path' => 'modul-b/naskah/pdf/asli-b5.pdf',
            'status' => 'Aktif',
            'dibuat_oleh' => Pengguna::firstOrFail()->id,
        ]);
        $duplikat = fn (array $extra = []) => array_merge([
            'jenis' => 'MoU',
            'nomor_dokumen' => 'dup/b5/001', // huruf kecil tetap terdeteksi
            'judul' => 'MoU duplikat',
            'status' => 'Draft',
        ], $extra);
        $jumlahAwal = Naskah::count();

        // TC-DUP-08: tanpa alasan ditolak 409, berisi daftar naskah yang mirip, tidak ada yang tersimpan.
        $this->postJson('/api/modul-b/naskah', $duplikat())
            ->assertStatus(409)
            ->assertJsonPath('success', false)
            ->assertJsonPath('data.terdeteksi_duplikat', true)
            ->assertJsonPath('data.daftar_duplikat.0.id', $asli->id)
            ->assertJsonPath('data.daftar_duplikat.0.kode_dokumen', Naskah::findOrFail($asli->id)->kode_dokumen);
        $this->postJson('/api/modul-b/naskah', $duplikat(['alasan_tetap_simpan' => '     ']))->assertStatus(409);

        // TC-DUP-10 dan TC-DUP-13: alasan 4 dan 1001 karakter ditolak 422 pada alasan_tetap_simpan.
        $this->postJson('/api/modul-b/naskah', $duplikat(['alasan_tetap_simpan' => str_repeat('a', 4)]))
            ->assertStatus(422)->assertJsonValidationErrors('alasan_tetap_simpan');
        $this->postJson('/api/modul-b/naskah', $duplikat(['alasan_tetap_simpan' => str_repeat('a', 1001)]))
            ->assertStatus(422)->assertJsonValidationErrors('alasan_tetap_simpan');
        $this->assertSame($jumlahAwal, Naskah::count());

        // TC-DUP-09, 11, 12: dengan alasan 5 sampai 1000 karakter tersimpan dan alasannya tercatat.
        $this->postJson('/api/modul-b/naskah', $duplikat(['alasan_tetap_simpan' => 'Nomor sama dari mitra, sudah dicek Biro']))
            ->assertStatus(201)
            ->assertJsonPath('data.alasan_tetap_simpan', 'Nomor sama dari mitra, sudah dicek Biro');
        $this->postJson('/api/modul-b/naskah', $duplikat(['alasan_tetap_simpan' => str_repeat('b', 5)]))->assertStatus(201);
        $this->postJson('/api/modul-b/naskah', $duplikat(['alasan_tetap_simpan' => str_repeat('c', 1000)]))->assertStatus(201);

        // Naskah unik tetap tersimpan tanpa alasan; kombinasi mitra + judul + tanggal mulai juga terdeteksi.
        $this->postJson('/api/modul-b/naskah', $duplikat(['nomor_dokumen' => 'UNIK/B5/999']))->assertStatus(201);
        $this->postJson('/api/modul-b/naskah', [
            'jenis' => 'MoU',
            'mitra_id' => $mitra->id,
            'judul' => 'MOU ASLI',
            'tgl_mulai' => now()->toDateString(),
            'status' => 'Draft',
        ])->assertStatus(409);
    }

    public function test_pencarian_karakter_wildcard_dan_paginasi_per_page_huruf_bug_006_bug_007(): void
    {
        $mitra = Mitra::firstOrFail();
        $pengguna = Pengguna::firstOrFail();

        Naskah::create([
            'jenis' => 'MoU',
            'mitra_id' => $mitra->id,
            'nomor_dokumen' => '010/ITDEL/MOU/2026',
            'judul' => 'Kerjasama Riset Tanpa Persen',
            'status' => 'Draft',
            'label_draf' => 'Belum lengkap',
            'dibuat_oleh' => $pengguna->id,
        ]);

        $denganPersen = Naskah::create([
            'jenis' => 'MoU',
            'mitra_id' => $mitra->id,
            'nomor_dokumen' => '011/ITDEL/MOU/2026',
            'judul' => 'Beasiswa Potongan 50% Pendidikan',
            'status' => 'Draft',
            'label_draf' => 'Belum lengkap',
            'dibuat_oleh' => $pengguna->id,
        ]);

        // BUG-006 (TC-EG-07): q=%25 ('%') hanya mengembalikan data yang benar-benar mengandung '%'
        $this->getJson('/api/modul-b/naskah?q=%25&per_page=100')
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $denganPersen->id);

        // Karakter '_' juga dicari literal, bukan wildcard 1 karakter
        $this->getJson('/api/modul-b/naskah?q=_&per_page=100')
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 0);

        // BUG-007 (TC-EG-08): per_page=abc kembali ke bawaan 15 (bukan 1)
        $this->getJson('/api/modul-b/naskah?per_page=abc')
            ->assertStatus(200)
            ->assertJsonPath('meta.per_page', 15);

        // Pastikan TC-CARI-10 (per_page=0 -> 1) dan TC-CARI-12 (per_page=101 -> 100) tetap lulus
        $this->getJson('/api/modul-b/naskah?per_page=0')
            ->assertStatus(200)
            ->assertJsonPath('meta.per_page', 1);

        $this->getJson('/api/modul-b/naskah?per_page=101')
            ->assertStatus(200)
            ->assertJsonPath('meta.per_page', 100);
    }

    public function test_kode_dokumen_tidak_terpotong_untuk_id_tiga_digit_bug_017(): void
    {
        $mitra = Mitra::firstOrFail();

        // Buat naskah dengan ID 11 (DOC-11) terlebih dahulu
        \Illuminate\Support\Facades\DB::statement("SELECT setval('naskah_id_seq', 11, false)");
        $this->postJson('/api/modul-b/naskah', [
            'jenis' => 'MoU',
            'mitra_id' => $mitra->id,
            'judul' => 'MoU ID 11',
            'status' => 'Draft',
        ])->assertStatus(201)
            ->assertJsonPath('data.id', 11)
            ->assertJsonPath('data.kode_dokumen', 'DOC-11');

        // Lompat sequence ke ID 110 -> dulu lpad('110', 2, '0') memotong jadi 'DOC-11' (409 conflict!)
        \Illuminate\Support\Facades\DB::statement("SELECT setval('naskah_id_seq', 110, false)");
        $this->postJson('/api/modul-b/naskah', [
            'jenis' => 'MoU',
            'mitra_id' => $mitra->id,
            'judul' => 'MoU ID 110',
            'status' => 'Draft',
        ])->assertStatus(201)
            ->assertJsonPath('data.id', 110)
            ->assertJsonPath('data.kode_dokumen', 'DOC-110');

        // Pastikan ID 111 juga menghasilkan DOC-111 tanpa konflik
        $this->postJson('/api/modul-b/naskah', [
            'jenis' => 'MoU',
            'mitra_id' => $mitra->id,
            'judul' => 'MoU ID 111',
            'status' => 'Draft',
        ])->assertStatus(201)
            ->assertJsonPath('data.id', 111)
            ->assertJsonPath('data.kode_dokumen', 'DOC-111');
    }

    /**
     * Audit BUG-015 (TC-UND-11): respons API tidak boleh membocorkan path penyimpanan berkas di server.
     * Klien cukup memakai unduh_pdf_url / unduh_lampiran_url.
     */
    public function test_respons_tidak_membocorkan_path_berkas_audit_bug015(): void
    {
        $mitra = Mitra::create(['nama' => 'PT Uji Bocor Path']);
        $pengguna = Pengguna::firstOrFail();
        $naskah = Naskah::create([
            'jenis' => 'MoU',
            'mitra_id' => $mitra->id,
            'nomor_dokumen' => 'BOCOR/001',
            'judul' => 'Naskah uji bocor path',
            'tgl_mulai' => now()->toDateString(),
            'tgl_berakhir' => now()->addYear()->toDateString(),
            'tingkat' => 'Institusi',
            'berkas_pdf_path' => 'modul-b/naskah/pdf/rahasia.pdf',
            'berkas_lampiran_path' => 'modul-b/naskah/lampiran/rahasia.xlsx',
            'status' => 'Aktif',
            'dibuat_oleh' => $pengguna->id,
        ]);
        DB::table('adendum')->insert([
            'naskah_id' => $naskah->id,
            'tanggal' => now()->toDateString(),
            'berkas_pdf_path' => 'modul-b/adendum/pdf/rahasia.pdf',
            'dibuat_oleh' => $pengguna->id,
        ]);

        $detail = $this->getJson("/api/modul-b/naskah/{$naskah->id}")->assertStatus(200);
        $this->assertArrayNotHasKey('berkas_pdf_path', $detail->json('data'));
        $this->assertArrayNotHasKey('berkas_lampiran_path', $detail->json('data'));
        $this->assertStringEndsWith("/api/modul-b/naskah/{$naskah->id}/unduh-pdf", $detail->json('data.unduh_pdf_url'));
        $this->assertStringEndsWith("/api/modul-b/naskah/{$naskah->id}/unduh-lampiran", $detail->json('data.unduh_lampiran_url'));

        $daftar = $this->getJson('/api/modul-b/naskah?q=BOCOR/001')->assertStatus(200);
        $this->assertNotEmpty($daftar->json('data'));
        foreach ($daftar->json('data') as $item) {
            $this->assertArrayNotHasKey('berkas_pdf_path', $item);
            $this->assertArrayNotHasKey('berkas_lampiran_path', $item);
        }

        $adendum = $this->getJson("/api/modul-b/naskah/{$naskah->id}/adendum")->assertStatus(200);
        $this->assertCount(1, $adendum->json('data'));
        $this->assertArrayNotHasKey('berkas_pdf_path', $adendum->json('data.0'));
        $this->assertNotEmpty($adendum->json('data.0.unduh_pdf_url'));

        $this->assertStringNotContainsString('rahasia', $detail->getContent().$daftar->getContent().$adendum->getContent());
    }

    /**
     * Audit BUG-014 (TC-NAS-14, TC-NAS-25, US-2.1 no. 8): PDF naskah/adendum/perpanjangan maksimal 25 MB.
     * Tepat 25 MB diterima, 25 MB + 1 KB ditolak.
     */
    public function test_batas_pdf_25_mb_audit_bug014(): void
    {
        $mitra = Mitra::create(['nama' => 'PT Uji Batas PDF']);
        $pdf = fn (int $kb) => UploadedFile::fake()->create("naskah-{$kb}.pdf", $kb, 'application/pdf');

        // Catat naskah
        $this->post('/api/modul-b/naskah', [
            'jenis' => 'MoU', 'mitra_id' => $mitra->id, 'judul' => 'PDF tepat 25 MB', 'status' => 'Draft',
            'berkas_pdf' => $pdf(25600),
        ], ['Accept' => 'application/json'])->assertStatus(201);
        $this->post('/api/modul-b/naskah', [
            'jenis' => 'MoU', 'mitra_id' => $mitra->id, 'judul' => 'PDF 25 MB + 1 KB', 'status' => 'Draft',
            'berkas_pdf' => $pdf(25601),
        ], ['Accept' => 'application/json'])->assertStatus(422)->assertJsonValidationErrors('berkas_pdf');

        // Edit naskah
        $draftId = $this->postJson('/api/modul-b/naskah', [
            'jenis' => 'MoU', 'mitra_id' => $mitra->id, 'judul' => 'Draft untuk edit PDF', 'status' => 'Draft',
        ])->assertStatus(201)->json('data.id');
        $this->post("/api/modul-b/naskah/{$draftId}", [
            '_method' => 'PUT', 'berkas_pdf' => $pdf(25600),
        ], ['Accept' => 'application/json'])->assertStatus(200);
        $this->post("/api/modul-b/naskah/{$draftId}", [
            '_method' => 'PUT', 'berkas_pdf' => $pdf(25601),
        ], ['Accept' => 'application/json'])->assertStatus(422)->assertJsonValidationErrors('berkas_pdf');

        // Adendum (hanya untuk naskah Aktif)
        $aktif = Naskah::create([
            'jenis' => 'MoU', 'mitra_id' => $mitra->id, 'nomor_dokumen' => 'BATAS/001', 'judul' => 'Naskah aktif',
            'tgl_mulai' => now()->toDateString(), 'tgl_berakhir' => now()->addYear()->toDateString(),
            'tingkat' => 'Institusi', 'berkas_pdf_path' => 'modul-b/naskah/pdf/aktif.pdf', 'status' => 'Aktif',
            'dibuat_oleh' => Pengguna::firstOrFail()->id,
        ]);
        $this->post("/api/modul-b/naskah/{$aktif->id}/adendum", [
            'tanggal' => now()->toDateString(), 'berkas_pdf' => $pdf(25600),
        ], ['Accept' => 'application/json'])->assertStatus(201);
        $this->post("/api/modul-b/naskah/{$aktif->id}/adendum", [
            'tanggal' => now()->toDateString(), 'berkas_pdf' => $pdf(25601),
        ], ['Accept' => 'application/json'])->assertStatus(422)->assertJsonValidationErrors('berkas_pdf');

        // Perpanjang: ukuran 25 MB + 1 KB ditolak validasi berkas
        $this->post("/api/modul-b/naskah/{$aktif->id}/perpanjang", [
            'berkas_pdf' => $pdf(25601),
        ], ['Accept' => 'application/json'])->assertStatus(422)->assertJsonValidationErrors('berkas_pdf');
        $tepat = $this->post("/api/modul-b/naskah/{$aktif->id}/perpanjang", [
            'berkas_pdf' => $pdf(25600),
        ], ['Accept' => 'application/json']);
        $this->assertArrayNotHasKey('berkas_pdf', $tepat->json('errors') ?? []);
    }

    /**
     * Audit BUG-027 (TC-UAK-04): hapus Draft yang masih punya turunan ditolak dengan pesan ramah,
     * bukan pesan galat database mentah. Setelah turunannya dihapus, induknya bisa dihapus.
     */
    public function test_hapus_draft_yang_punya_turunan_pesan_ramah_audit_bug027(): void
    {
        $mitra = Mitra::create(['nama' => 'PT Uji Hapus Induk']);
        $penggunaId = Pengguna::firstOrFail()->id;
        $mou = Naskah::create([
            'jenis' => 'MoU', 'mitra_id' => $mitra->id, 'judul' => 'MoU Draft induk',
            'status' => 'Draft', 'dibuat_oleh' => $penggunaId,
        ]);
        $pks = Naskah::create([
            'jenis' => 'PKS', 'mitra_id' => $mitra->id, 'induk_id' => $mou->id, 'judul' => 'PKS Draft turunan',
            'status' => 'Draft', 'dibuat_oleh' => $penggunaId,
        ]);

        $res = $this->deleteJson("/api/modul-b/naskah/{$mou->id}")
            ->assertStatus(422)
            ->assertJsonPath('success', false);
        $this->assertStringContainsString('punya turunan', $res->json('message'));
        $this->assertStringContainsString($pks->fresh()->kode_dokumen, $res->json('message'));
        $this->assertStringNotContainsString('foreign key', $res->getContent());
        $this->assertStringNotContainsString('violates', $res->getContent());
        $this->assertDatabaseHas('naskah', ['id' => $mou->id]);

        // Hapus turunan dulu, lalu induknya bisa dihapus.
        $this->deleteJson("/api/modul-b/naskah/{$pks->id}")->assertStatus(200);
        $this->deleteJson("/api/modul-b/naskah/{$mou->id}")->assertStatus(200);
        $this->assertDatabaseMissing('naskah', ['id' => $mou->id]);
    }
}
