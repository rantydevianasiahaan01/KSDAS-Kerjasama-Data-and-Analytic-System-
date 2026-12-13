<?php

namespace Tests\Feature\ModulB;

use App\Models\ModulB\Fakultas;
use App\Models\ModulB\Mitra;
use App\Models\ModulB\Naskah;
use App\Models\ModulB\NaskahRiwayat;
use App\Models\ModulB\Pengguna;
use App\Models\ModulB\Prodi;
use App\Models\ModulB\VNaskah;
use App\Services\ModulB\FrontendDataService;
use Illuminate\Http\UploadedFile;

/**
 * Backend fitur Edit (koreksi data) naskah Aktif / Akan berakhir: PUT /api/modul-b/naskah/{id}
 * dari form Edit (Figma 594:46324): koreksi mitra, kolom terkunci, dan Riwayat "Data diedit: …".
 */
class NaskahEditApiTest extends ModulBTestCase
{
    private function buatAktif(array $attrs = []): Naskah
    {
        return Naskah::create(array_merge([
            'jenis' => 'MoU',
            'mitra_id' => Mitra::create(['nama' => 'PT Mitra Typo '.uniqid(), 'asal_mitra' => 'Nasional', 'bidang_mitra' => 'Industri'])->id,
            'nomor_dokumen' => 'EDIT/'.uniqid(),
            'judul' => 'Judul Lama',
            'tgl_mulai' => now()->subYear()->toDateString(),
            'tgl_berakhir' => now()->addYear()->toDateString(),
            'tingkat' => 'Institusi',
            'penandatangan_itdel' => 'Rektor',
            'berkas_pdf_path' => 'modul-b/naskah/pdf/asli-ttd.pdf',
            'status' => 'Aktif',
            'dibuat_oleh' => Pengguna::firstOrFail()->id,
        ], $attrs));
    }

    public function test_edit_mengoreksi_data_dan_mencatat_riwayat(): void
    {
        $naskah = $this->buatAktif();
        $fite = Fakultas::where('kode', 'FITE')->firstOrFail();
        $if = Prodi::where('kode', 'S1-IF')->firstOrFail();

        $this->putJson("/api/modul-b/naskah/{$naskah->id}", [
            'judul' => 'Judul Baru',
            'nomor_dokumen' => $naskah->nomor_dokumen,
            'tingkat' => 'Unit',
            'units' => [['fakultas_id' => $fite->id, 'prodi_id' => $if->id]],
            'tridharma' => ['Pendidikan', 'Penelitian'],
            'is_magang' => true,
            'penandatangan_itdel' => 'Rektor IT Del',
        ])->assertOk()
            ->assertJsonPath('data.judul', 'Judul Baru')
            ->assertJsonPath('data.riwayat.0.aksi', 'Edit')
            ->assertJsonPath('data.riwayat.0.ringkasan', 'Data diedit: judul dokumen, fakultas / Prodi, tri Dharma, kerjasama magang, penandatangan IT Del');

        $riwayat = NaskahRiwayat::where('naskah_id', $naskah->id)->sole();
        $judul = collect($riwayat->perubahan)->firstWhere('field', 'judul');
        $this->assertEquals(['field' => 'judul', 'label' => 'Judul dokumen', 'lama' => 'Judul Lama', 'baru' => 'Judul Baru'], $judul);
        $this->assertSame('FITE: S1 Informatika', collect($riwayat->perubahan)->firstWhere('field', 'cakupan')['baru']);
        $this->assertNotNull($riwayat->dibuat_oleh);

        // Simpan tanpa perubahan tidak menambah riwayat.
        $this->putJson("/api/modul-b/naskah/{$naskah->id}", ['judul' => 'Judul Baru'])->assertOk();
        $this->assertSame(1, NaskahRiwayat::where('naskah_id', $naskah->id)->count());
    }

    public function test_edit_nama_mitra_mengganti_data_mitra_yang_terhubung(): void
    {
        $naskah = $this->buatAktif();
        $mitraId = $naskah->mitra_id;
        $naskahLain = $this->buatAktif(['mitra_id' => $mitraId, 'judul' => 'Naskah lain mitra sama']);

        $this->putJson("/api/modul-b/naskah/{$naskah->id}", [
            'mitra_nama' => 'PT Mitra Benar',
            'asal_mitra' => 'Internasional',
            'bidang_mitra' => 'Pendidikan',
        ])->assertOk()
            ->assertJsonPath('data.mitra_id', $mitraId)
            ->assertJsonPath('data.mitra_nama', 'PT Mitra Benar');

        $this->assertDatabaseHas('mitra', ['id' => $mitraId, 'nama' => 'PT Mitra Benar', 'asal_mitra' => 'Internasional', 'bidang_mitra' => 'Pendidikan']);
        $this->assertSame($mitraId, $naskahLain->refresh()->mitra_id);
        $this->assertSame(
            'Data diedit: nama mitra, asal mitra, bidang mitra',
            NaskahRiwayat::where('naskah_id', $naskah->id)->sole()->ringkasan
        );
    }

    public function test_edit_nama_mitra_yang_sudah_ada_memindah_naskah_ke_mitra_tersebut(): void
    {
        $tujuan = Mitra::create(['nama' => 'Universitas Sudah Ada', 'asal_mitra' => 'Nasional']);
        $naskah = $this->buatAktif();
        $mitraLama = $naskah->mitra_id;

        $this->putJson("/api/modul-b/naskah/{$naskah->id}", ['mitra_nama' => '  universitas sudah ada '])
            ->assertOk()
            ->assertJsonPath('data.mitra_id', $tujuan->id);

        $this->assertDatabaseHas('mitra', ['id' => $mitraLama]); // mitra lama tidak dihapus / diganti nama
        $this->assertSame(1, Mitra::whereRaw('lower(nama) = ?', ['universitas sudah ada'])->count());
    }

    /**
     * Audit N2 / B13: form Edit masih berisi asal, bidang, dan alamat mitra lama. Bila nama dikoreksi menjadi
     * mitra yang sudah ada, naskah dipindah ke mitra itu tanpa menimpa data mitra tujuan maupun mitra lama.
     */
    public function test_pindah_ke_mitra_yang_sudah_ada_tidak_menimpa_data_mitra_tujuan(): void
    {
        $tujuan = Mitra::create(['nama' => 'PT B Sudah Ada', 'asal_mitra' => 'Internasional', 'bidang_mitra' => 'Pendidikan', 'alamat' => 'Jl. B']);
        $naskahTujuan = $this->buatAktif(['mitra_id' => $tujuan->id, 'judul' => 'Naskah milik PT B']);
        $asal = Mitra::create(['nama' => 'PT A Typo', 'asal_mitra' => 'Nasional', 'bidang_mitra' => 'Industri', 'alamat' => 'Jl. A']);
        $naskah = $this->buatAktif(['mitra_id' => $asal->id]);

        // Payload seperti dikirim updateNaskahToApi(): nama baru, tetapi asal/bidang/alamat masih milik PT A.
        $this->putJson("/api/modul-b/naskah/{$naskah->id}", [
            'mitra_nama' => 'PT B Sudah Ada',
            'asal_mitra' => 'Nasional',
            'bidang_mitra' => 'Industri',
            'alamat_mitra' => 'Jl. A',
        ])->assertOk()
            ->assertJsonPath('data.mitra_id', $tujuan->id)
            ->assertJsonPath('data.mitra_nama', 'PT B Sudah Ada')
            ->assertJsonPath('data.asal_mitra', 'Internasional')
            ->assertJsonPath('data.bidang_mitra', 'Pendidikan');

        $this->assertDatabaseHas('mitra', ['id' => $tujuan->id, 'nama' => 'PT B Sudah Ada', 'asal_mitra' => 'Internasional', 'bidang_mitra' => 'Pendidikan', 'alamat' => 'Jl. B']);
        $this->assertDatabaseHas('mitra', ['id' => $asal->id, 'nama' => 'PT A Typo', 'asal_mitra' => 'Nasional', 'bidang_mitra' => 'Industri', 'alamat' => 'Jl. A']);
        $this->assertSame($tujuan->id, $naskahTujuan->refresh()->mitra_id);
    }

    /**
     * Audit F11 (N1): halaman Adendum menyimpan lewat API dengan urutan yang sama seperti NaskahAdendumForm.save():
     * PUT data naskah (hanya bila ada perubahan, FormData + _method), lalu POST adendum dengan PDF.
     * Setelah halaman Detail dimuat ulang, adendum tetap tampil dari database.
     */
    public function test_adendum_dari_halaman_tersimpan_dan_tampil_di_detail_audit_f11(): void
    {
        $naskah = $this->buatAktif(['judul' => 'Judul Sebelum Adendum']);
        $kode = Naskah::findOrFail($naskah->id)->kode_dokumen;
        $tanggal = now()->toDateString();

        // 1. Data naskah yang diubah di form Adendum (dikirim seperti updateNaskahToApi()).
        $this->post("/api/modul-b/naskah/{$naskah->id}", [
            '_method' => 'PUT',
            'judul' => 'Judul Setelah Adendum',
            'nomor_dokumen' => $naskah->nomor_dokumen,
        ], ['Accept' => 'application/json'])->assertOk();

        // 2. Adendum (dikirim seperti createAdendumToApi()).
        $this->post("/api/modul-b/naskah/{$naskah->id}/adendum", [
            'tanggal' => $tanggal,
            'keterangan' => 'Perubahan judul kegiatan',
            'berkas_pdf' => UploadedFile::fake()->create('adendum-ttd.pdf', 120, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertStatus(201);

        // 3. Detail dimuat ulang dari database.
        $detail = app(FrontendDataService::class)->detailProps('mou', $kode)['details'][$kode];

        $this->assertCount(1, $detail['addenda']);
        $adendum = $detail['addenda'][0];
        $this->assertSame(1, $adendum['number']);
        $this->assertSame($tanggal, $adendum['date']);
        $this->assertSame('Perubahan judul kegiatan', $adendum['reason']);
        $this->assertNotNull($adendum['pdf']);
        $this->assertStringEndsWith("/api/modul-b/adendum/{$adendum['dbId']}/unduh-pdf", $adendum['pdf']['downloadUrl']);

        $judulRiwayat = array_column($detail['history'], 'title');
        $this->assertContains('Adendum ke-1 disimpan', $judulRiwayat);
        $this->assertContains('Data diedit: judul dokumen', $judulRiwayat);
        $this->assertDatabaseHas('naskah', ['id' => $naskah->id, 'judul' => 'Judul Setelah Adendum', 'status' => 'Aktif']);

        // 4. Adendum kedua tampil di atas sebagai Adendum ke-2.
        $this->post("/api/modul-b/naskah/{$naskah->id}/adendum", [
            'tanggal' => $tanggal,
            'keterangan' => 'Adendum kedua',
            'berkas_pdf' => UploadedFile::fake()->create('adendum-2.pdf', 80, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertStatus(201);

        $detail = app(FrontendDataService::class)->detailProps('mou', $kode)['details'][$kode];
        $this->assertSame([2, 1], array_column($detail['addenda'], 'number'));
        $this->assertSame('Adendum kedua', $detail['addenda'][0]['reason']);
    }

    public function test_edit_asal_lokal_tidak_tertimpa_lokal_wilayah(): void
    {
        $mitra = Mitra::create(['nama' => 'Pemkab Toba', 'asal_mitra' => 'Lokal']);
        $naskah = $this->buatAktif(['mitra_id' => $mitra->id]);

        $this->putJson("/api/modul-b/naskah/{$naskah->id}", [
            'mitra_nama' => 'Pemkab Toba',
            'asal_mitra' => 'Lokal/Wilayah',
        ])->assertOk();

        $this->assertDatabaseHas('mitra', ['id' => $mitra->id, 'asal_mitra' => 'Lokal']);
        $this->assertSame(0, NaskahRiwayat::where('naskah_id', $naskah->id)->count());
    }

    public function test_edit_menolak_perubahan_kolom_terkunci_naskah_aktif(): void
    {
        $naskah = $this->buatAktif();
        $mou = $this->buatAktif(['judul' => 'MoU lain']);

        $this->putJson("/api/modul-b/naskah/{$naskah->id}", ['tgl_berakhir' => now()->addYears(3)->toDateString()])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Tanggal berakhir naskah Aktif tidak dapat diubah lewat Edit. Masa berlaku hanya bisa diubah lewat Perpanjang.');

        $this->putJson("/api/modul-b/naskah/{$naskah->id}", ['induk_id' => $mou->id])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        // Nilai sama dengan data sekarang tetap diterima.
        $this->putJson("/api/modul-b/naskah/{$naskah->id}", [
            'tgl_mulai' => $naskah->tgl_mulai->format('Y-m-d'),
            'judul' => 'Judul Dikoreksi',
        ])->assertOk();

        $this->assertDatabaseHas('naskah', ['id' => $naskah->id, 'judul' => 'Judul Dikoreksi', 'induk_id' => null]);
    }

    public function test_draft_tidak_mencatat_riwayat_dan_tanggal_tetap_bisa_diubah(): void
    {
        $draft = Naskah::create([
            'jenis' => 'MoU',
            'judul' => 'Draft',
            'status' => 'Draft',
            'dibuat_oleh' => Pengguna::firstOrFail()->id,
        ]);

        $this->putJson("/api/modul-b/naskah/{$draft->id}", [
            'judul' => 'Draft Baru',
            'tgl_mulai' => now()->toDateString(),
            'mitra_nama' => 'Mitra Draft Baru',
        ])->assertOk()
            ->assertJsonPath('data.mitra_nama', 'Mitra Draft Baru');

        $this->assertSame(0, NaskahRiwayat::where('naskah_id', $draft->id)->count());
    }

    public function test_riwayat_edit_tampil_di_riwayat_detail_frontend(): void
    {
        $naskah = $this->buatAktif();
        $this->putJson("/api/modul-b/naskah/{$naskah->id}", ['penandatangan_mitra' => 'Direktur Utama'])->assertOk();

        $kode = VNaskah::findOrFail($naskah->id)->kode_dokumen;
        $props = app(FrontendDataService::class)->detailProps('mou', $kode);

        $this->assertSame('Data diedit: penandatangan mitra', $props['details'][$kode]['history'][0]['title']);
    }
}
