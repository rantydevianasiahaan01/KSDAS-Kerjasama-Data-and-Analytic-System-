<?php

namespace Tests\Feature\ModulB;

use App\Models\ModulB\Fakultas;
use App\Models\ModulB\Mitra;
use App\Models\ModulB\Naskah;
use App\Models\ModulB\Pengguna;
use App\Models\ModulB\Prodi;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class PostgreSqlTriggersAndConstraintsTest extends ModulBTestCase
{
    public function test_trigger_jenis_immutable(): void
    {
        $pengguna = Pengguna::firstOrFail();
        $naskah = Naskah::create([
            'jenis' => 'MoU',
            'judul' => 'Uji Immutable Jenis',
            'status' => 'Draft',
            'label_draf' => 'Belum lengkap',
            'dibuat_oleh' => $pengguna->id,
        ]);

        $this->expectException(QueryException::class);
        DB::table('naskah')->where('id', $naskah->id)->update(['jenis' => 'PKS']);
    }

    public function test_trigger_hierarki_pks_harus_mou_dan_ia_harus_pks(): void
    {
        $pengguna = Pengguna::firstOrFail();
        $mou = Naskah::create([
            'jenis' => 'MoU',
            'judul' => 'MoU Induk',
            'status' => 'Draft',
            'label_draf' => 'Belum lengkap',
            'dibuat_oleh' => $pengguna->id,
        ]);

        // IA langsung menunjuk MoU harus ditolak trigger
        $this->expectException(QueryException::class);
        Naskah::create([
            'jenis' => 'IA',
            'induk_id' => $mou->id,
            'judul' => 'IA Salah Induk',
            'status' => 'Draft',
            'label_draf' => 'Belum lengkap',
            'dibuat_oleh' => $pengguna->id,
        ]);
    }

    public function test_trigger_anti_siklus_perpanjangan(): void
    {
        $pengguna = Pengguna::firstOrFail();
        $a = Naskah::create([
            'jenis' => 'MoU',
            'judul' => 'MoU A',
            'status' => 'Draft',
            'label_draf' => 'Belum lengkap',
            'dibuat_oleh' => $pengguna->id,
        ]);
        $b = Naskah::create([
            'jenis' => 'MoU',
            'perpanjangan_dari_id' => $a->id,
            'judul' => 'MoU B',
            'status' => 'Draft',
            'label_draf' => 'Belum lengkap',
            'dibuat_oleh' => $pengguna->id,
        ]);

        // Membuat siklus A -> B -> A harus ditolak
        $this->expectException(QueryException::class);
        DB::table('naskah')->where('id', $a->id)->update(['perpanjangan_dari_id' => $b->id]);
    }

    public function test_trigger_hapus_hanya_draft(): void
    {
        $mitra = Mitra::firstOrFail();
        $pengguna = Pengguna::firstOrFail();

        $aktif = Naskah::create([
            'jenis' => 'MoU',
            'mitra_id' => $mitra->id,
            'nomor_dokumen' => 'MOU-DEL-01',
            'judul' => 'MoU Aktif',
            'tgl_mulai' => now()->toDateString(),
            'tingkat' => 'Institusi',
            'berkas_pdf_path' => 'dummy.pdf',
            'status' => 'Aktif',
            'dibuat_oleh' => $pengguna->id,
        ]);

        $this->expectException(QueryException::class);
        DB::table('naskah')->where('id', $aktif->id)->delete();
    }

    public function test_trigger_adendum_hanya_untuk_naskah_aktif(): void
    {
        $pengguna = Pengguna::firstOrFail();
        $draft = Naskah::create([
            'jenis' => 'MoU',
            'judul' => 'MoU Draft',
            'status' => 'Draft',
            'label_draf' => 'Belum lengkap',
            'dibuat_oleh' => $pengguna->id,
        ]);

        $this->expectException(QueryException::class);
        DB::table('adendum')->insert([
            'naskah_id' => $draft->id,
            'tanggal' => now()->toDateString(),
            'berkas_pdf_path' => 'adendum.pdf',
            'dibuat_oleh' => $pengguna->id,
        ]);
    }

    public function test_trigger_konsistensi_prodi_fakultas(): void
    {
        $pengguna = Pengguna::firstOrFail();
        $fite = Fakultas::where('kode', 'FITE')->firstOrFail();
        $prodiVokasi = Prodi::where('kode', 'D3-TI')->firstOrFail();

        $draft = Naskah::create([
            'jenis' => 'PKS',
            'judul' => 'PKS Uji Prodi',
            'tingkat' => 'Unit',
            'status' => 'Draft',
            'label_draf' => 'Belum lengkap',
            'dibuat_oleh' => $pengguna->id,
        ]);

        $this->expectException(QueryException::class);
        DB::table('naskah_unit')->insert([
            'naskah_id' => $draft->id,
            'fakultas_id' => $fite->id,
            'prodi_id' => $prodiVokasi->id,
        ]);
    }

    public function test_deferred_trigger_naskah_unit_wajib_untuk_unit_terbit(): void
    {
        $mitra = Mitra::firstOrFail();
        $pengguna = Pengguna::firstOrFail();

        $this->expectException(\PDOException::class);
        $this->expectExceptionMessage('wajib memiliki minimal 1 data naskah_unit');
        DB::transaction(function () use ($mitra, $pengguna): void {
            Naskah::create([
                'jenis' => 'PKS',
                'mitra_id' => $mitra->id,
                'nomor_dokumen' => 'PKS-NOUNIT-01',
                'judul' => 'PKS Tanpa Unit',
                'tgl_mulai' => now()->toDateString(),
                'tingkat' => 'Unit',
                'berkas_pdf_path' => 'dummy.pdf',
                'status' => 'Aktif',
                'dibuat_oleh' => $pengguna->id,
            ]);
            // Tidak insert naskah_unit -> harus gagal saat COMMIT!
        });
    }

    public function test_deferred_trigger_institusi_tidak_boleh_punya_naskah_unit(): void
    {
        $mitra = Mitra::firstOrFail();
        $pengguna = Pengguna::firstOrFail();
        $fite = Fakultas::where('kode', 'FITE')->firstOrFail();

        $this->expectException(\PDOException::class);
        $this->expectExceptionMessage('tidak boleh memiliki data naskah_unit');
        DB::transaction(function () use ($mitra, $pengguna, $fite): void {
            $mou = Naskah::create([
                'jenis' => 'MoU',
                'mitra_id' => $mitra->id,
                'nomor_dokumen' => 'MOU-INST-01',
                'judul' => 'MoU Institusi Salah Unit',
                'tgl_mulai' => now()->toDateString(),
                'tingkat' => 'Institusi',
                'berkas_pdf_path' => 'dummy.pdf',
                'status' => 'Aktif',
                'dibuat_oleh' => $pengguna->id,
            ]);

            DB::table('naskah_unit')->insert([
                'naskah_id' => $mou->id,
                'fakultas_id' => $fite->id,
                'prodi_id' => null,
            ]);
        });
    }
}
