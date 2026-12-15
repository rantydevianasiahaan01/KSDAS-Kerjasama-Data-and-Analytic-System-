<?php

namespace Tests\Feature\ModulB;

use App\Models\ModulB\Mitra;
use App\Models\ModulB\Naskah;
use App\Services\ModulC\NaskahModulB;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Audit B11 / K4: tes kontrak antarmodul.
 *
 * Modul C membaca tabel naskah/mitra Modul B langsung lewat app/Services/ModulC/NaskahModulB.php.
 * Tes ini mengunci kolom, tabel, dan nilai yang dibaca Modul C: bila Modul B mengganti nama atau
 * menghapusnya, tes gagal sebelum laporan AMI/Dikti rusak. Ubah tes ini hanya bersama Modul C.
 */
class KontrakModulCTest extends ModulBTestCase
{
    /** Kolom Modul B yang dibaca Modul C (AmiCalculation, AmiAnalysis, DiktiReport, NaskahAnalytics, BenefitEvidence). */
    private const KOLOM_DIBACA_MODUL_C = [
        'naskah' => ['id', 'jenis', 'status', 'induk_id', 'mitra_id', 'judul', 'nomor_dokumen', 'tgl_mulai',
            'tgl_berakhir', 'is_tanpa_batas_waktu', 'is_magang', 'is_pembelajaran_luar_kampus'],
        'mitra' => ['id', 'nama', 'asal_mitra', 'bidang_mitra'],
        'naskah_prodi' => ['naskah_id', 'prodi_id', 'peran_prodi', 'jumlah_partisipan'],
        'naskah_tridharma' => ['naskah_id', 'tridharma'],
    ];

    /** Kolom kontrak KA-B05 (v_naskah_untuk_modul_c), termasuk tambahan audit B11. */
    private const KOLOM_VIEW_KONTRAK = [
        'id', 'kode_dokumen', 'jenis', 'induk_id', 'mou_induk_id', 'perpanjangan_dari_id', 'mitra_id', 'mitra_nama',
        'asal_mitra', 'bidang_mitra', 'nomor_dokumen', 'judul', 'tgl_mulai', 'tgl_berakhir', 'tingkat', 'is_magang',
        'status', 'status_terkini', 'akan_berakhir', 'units', 'tridharma',
        'is_pembelajaran_luar_kampus', 'is_tanpa_batas_waktu', 'keterangan_tanggal_asli', 'status_perpanjangan', 'prodi_uuid',
    ];

    private function kolom(string $tabel): array
    {
        return DB::table('information_schema.columns')
            ->where('table_schema', 'public')->where('table_name', $tabel)
            ->pluck('column_name')->all();
    }

    public function test_kolom_yang_dibaca_modul_c_tetap_ada(): void
    {
        foreach (self::KOLOM_DIBACA_MODUL_C as $tabel => $kolom) {
            $ada = $this->kolom($tabel);
            foreach ($kolom as $k) {
                $this->assertContains($k, $ada, "Kolom {$tabel}.{$k} dibaca Modul C; jangan diubah tanpa Modul C.");
            }
        }

        $this->assertSame('uuid', DB::table('information_schema.columns')
            ->where('table_name', 'naskah_prodi')->where('column_name', 'prodi_id')->value('data_type'));
    }

    public function test_nilai_yang_dipetakan_modul_c_diterima_database(): void
    {
        $mitra = Mitra::firstOrFail();

        // NaskahModulB::skala() memetakan empat nilai asal_mitra ini.
        foreach (['Internasional', 'Nasional', 'Lokal/Wilayah', 'Lokal'] as $asal) {
            $mitra->update(['asal_mitra' => $asal]);
            $skala = DB::table('mitra as m')->where('m.id', $mitra->id)->value(DB::raw(NaskahModulB::skala()));
            $this->assertNotNull($skala, "asal_mitra {$asal} harus terpetakan ke skala AMI");
        }

        // NaskahModulB::TRIDHARMA dan terbit() (status <> 'Draft').
        $this->assertSame(['Pendidikan', 'Penelitian', 'PKM'], array_keys(NaskahModulB::TRIDHARMA));
        $this->assertSame(['Pendidikan', 'Penelitian', 'PKM'], Naskah::TRIDHARMA_OPTIONS);
        $this->assertSame("n.status <> 'Draft'", NaskahModulB::terbit());
        $this->assertContains('Draft', Naskah::STATUS_OPTIONS);
    }

    public function test_hierarki_turunan_modul_c_tetap_jalan(): void
    {
        $mitra = Mitra::firstOrFail()->id;
        $pdf = fn () => UploadedFile::fake()->create('n.pdf', 10, 'application/pdf');
        $dasar = fn (string $jenis, ?int $induk) => [
            'jenis' => $jenis, 'induk_id' => $induk, 'mitra_id' => $mitra, 'nomor_dokumen' => "{$jenis}/".uniqid(),
            'judul' => "{$jenis} kontrak ".uniqid(), 'tgl_mulai' => now()->toDateString(),
            'tgl_berakhir' => now()->addYear()->toDateString(), 'tingkat' => 'Institusi', 'status' => 'Aktif',
            'berkas_pdf' => $pdf(),
        ];

        $mou = $this->post('/api/modul-b/naskah', $dasar('MoU', null), ['Accept' => 'application/json'])->assertCreated()->json('data.id');
        $pks = $this->post('/api/modul-b/naskah', $dasar('PKS', $mou), ['Accept' => 'application/json'])->assertCreated()->json('data.id');
        $ia = $this->post('/api/modul-b/naskah', $dasar('IA', $pks), ['Accept' => 'application/json'])->assertCreated()->json('data.id');

        $turunan = NaskahModulB::turunan([$mou], ['IA']);
        $this->assertSame([$ia], $turunan->pluck('naskah_id')->map(fn ($v) => (int) $v)->all());
        $this->assertSame($mou, (int) $turunan->first()->akar_id);
    }

    public function test_view_kontrak_memuat_kolom_lengkap(): void
    {
        $ada = $this->kolom('v_naskah_untuk_modul_c');
        foreach (self::KOLOM_VIEW_KONTRAK as $k) {
            $this->assertContains($k, $ada, "Kolom kontrak v_naskah_untuk_modul_c.{$k} hilang.");
        }
    }

    public function test_endpoint_kontrak_berisi_kolom_audit(): void
    {
        $if = DB::table('modul_b_prodi')->where('kode', 'S1-IF')->first();

        $this->post('/api/modul-b/naskah', [
            'jenis' => 'MoU',
            'mitra_id' => Mitra::firstOrFail()->id,
            'nomor_dokumen' => 'KONTRAK/'.uniqid(),
            'judul' => 'MoU kontrak '.uniqid(),
            'tgl_mulai' => now()->toDateString(),
            'is_tanpa_batas_waktu' => true,
            'is_pembelajaran_luar_kampus' => true,
            'keterangan_tanggal_asli' => 'Berakhir: Masih Berlaku',
            'tingkat' => 'Unit',
            'units' => [['fakultas_id' => $if->fakultas_id, 'prodi_id' => $if->id]],
            'status' => 'Aktif',
            'berkas_pdf' => UploadedFile::fake()->create('n.pdf', 10, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('data.status', 'Aktif');

        $this->getJson('/api/modul-b/kontrak-modul-c')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.is_tanpa_batas_waktu', true)
            ->assertJsonPath('data.0.is_pembelajaran_luar_kampus', true)
            ->assertJsonPath('data.0.keterangan_tanggal_asli', 'Berakhir: Masih Berlaku')
            ->assertJsonPath('data.0.status_perpanjangan', null)
            ->assertJsonPath('data.0.prodi_uuid', [$if->prodi_uuid])
            ->assertJsonMissingPath('data.0.berkas_pdf_path');
    }

    public function test_endpoint_kontrak_hanya_admin(): void
    {
        $this->loginSebagai('user')->getJson('/api/modul-b/kontrak-modul-c')->assertStatus(403);
        $this->loginSebagai(null)->getJson('/api/modul-b/kontrak-modul-c')->assertStatus(401);
    }
}
