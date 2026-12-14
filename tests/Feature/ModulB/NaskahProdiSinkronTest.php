<?php

namespace Tests\Feature\ModulB;

use App\Models\ModulB\Mitra;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Audit integrasi Modul C #10: naskah_prodi (sumber laporan per prodi Modul C) dihitung ulang dari naskah_unit.
 *  - unit prodi      → prodi itu
 *  - unit fakultas   → semua prodi di fakultas itu
 *  - Institusi       → tidak disebar ke prodi (dihitung di laporan Institusi)
 *  - prodi yang ditautkan / ditambahkan belakangan ikut menyusul
 */
class NaskahProdiSinkronTest extends ModulBTestCase
{
    private function buatNaskah(string $tingkat, array $units = []): int
    {
        return $this->postJson('/api/modul-b/naskah', [
            'jenis' => 'MoU',
            'mitra_id' => Mitra::firstOrFail()->id,
            'judul' => 'MoU Sinkron Prodi '.uniqid(),
            'tgl_mulai' => now()->toDateString(),
            'tingkat' => $tingkat,
            'units' => $units,
            'status' => 'Draft',
        ])->assertCreated()->json('data.id');
    }

    private function fakultas(string $kode): int
    {
        return (int) DB::table('fakultas')->where('kode', $kode)->value('id');
    }

    private function prodi(string $kode): object
    {
        return DB::table('modul_b_prodi')->where('kode', $kode)->first();
    }

    /** @return list<string> UUID prodi Modul A yang tercatat untuk naskah, terurut */
    private function prodiTercatat(int $naskahId): array
    {
        return DB::table('naskah_prodi')->where('naskah_id', $naskahId)->orderBy('prodi_id')->pluck('prodi_id')->all();
    }

    /** @return list<string> */
    private function uuidProdiFakultas(string $kodeFakultas): array
    {
        return DB::table('modul_b_prodi')->where('fakultas_id', $this->fakultas($kodeFakultas))
            ->whereNotNull('prodi_uuid')->orderBy('prodi_uuid')->pluck('prodi_uuid')->all();
    }

    public function test_unit_prodi_tercatat_untuk_prodi_itu(): void
    {
        $if = $this->prodi('S1-IF');
        $id = $this->buatNaskah('Unit', [['fakultas_id' => $if->fakultas_id, 'prodi_id' => $if->id]]);

        $this->assertSame([$if->prodi_uuid], $this->prodiTercatat($id));
    }

    public function test_unit_fakultas_tercatat_untuk_semua_prodi_di_fakultas(): void
    {
        $id = $this->buatNaskah('Unit', [['fakultas_id' => $this->fakultas('VOKASI'), 'prodi_id' => null]]);

        $harapan = $this->uuidProdiFakultas('VOKASI');
        $this->assertCount(3, $harapan);
        $this->assertSame($harapan, $this->prodiTercatat($id));
    }

    public function test_naskah_institusi_tidak_disebar_ke_prodi(): void
    {
        $id = $this->buatNaskah('Institusi');

        $this->assertSame([], $this->prodiTercatat($id));
    }

    public function test_ubah_unit_dari_fakultas_ke_satu_prodi_menghapus_prodi_lain(): void
    {
        $id = $this->buatNaskah('Unit', [['fakultas_id' => $this->fakultas('VOKASI'), 'prodi_id' => null]]);
        $ti = $this->prodi('D3-TI');

        $this->putJson("/api/modul-b/naskah/{$id}", ['units' => [['fakultas_id' => $ti->fakultas_id, 'prodi_id' => $ti->id]]])
            ->assertOk();

        $this->assertSame([$ti->prodi_uuid], $this->prodiTercatat($id));
    }

    public function test_ubah_ke_institusi_mengosongkan_naskah_prodi(): void
    {
        $if = $this->prodi('S1-IF');
        $id = $this->buatNaskah('Unit', [['fakultas_id' => $if->fakultas_id, 'prodi_id' => $if->id]]);

        $this->putJson("/api/modul-b/naskah/{$id}", ['tingkat' => 'Institusi'])->assertOk();

        $this->assertSame([], $this->prodiTercatat($id));
    }

    public function test_prodi_yang_ditautkan_belakangan_ikut_menyusul(): void
    {
        $if = $this->prodi('S1-IF');
        DB::table('modul_b_prodi')->where('id', $if->id)->update(['prodi_uuid' => null]);

        $id = $this->buatNaskah('Unit', [['fakultas_id' => $if->fakultas_id, 'prodi_id' => $if->id]]);
        $this->assertSame([], $this->prodiTercatat($id), 'Belum tertaut: belum bisa dicatat');

        DB::table('modul_b_prodi')->where('id', $if->id)->update(['prodi_uuid' => $if->prodi_uuid]);

        $this->assertSame([$if->prodi_uuid], $this->prodiTercatat($id));
    }

    public function test_prodi_baru_di_fakultas_ikut_naskah_tingkat_fakultas(): void
    {
        $fakultasId = $this->fakultas('VOKASI');
        $id = $this->buatNaskah('Unit', [['fakultas_id' => $fakultasId, 'prodi_id' => null]]);

        $uuidBaru = (string) Str::uuid();
        DB::table('prodi')->insert([
            'id' => $uuidBaru,
            'faculty_id' => DB::table('fakultas')->where('id', $fakultasId)->value('faculty_uuid'),
            'name' => 'D4 Prodi Baru Uji',
        ]);
        DB::table('modul_b_prodi')->insert(['fakultas_id' => $fakultasId, 'kode' => 'D4-BARU', 'nama' => 'D4 Prodi Baru Uji', 'prodi_uuid' => $uuidBaru]);

        $this->assertContains($uuidBaru, $this->prodiTercatat($id));
        $this->assertCount(4, $this->prodiTercatat($id));
    }

    public function test_prodi_pindah_fakultas_keluar_dari_naskah_fakultas_lama(): void
    {
        $id = $this->buatNaskah('Unit', [['fakultas_id' => $this->fakultas('VOKASI'), 'prodi_id' => null]]);
        $tk = $this->prodi('D3-TK');

        DB::table('modul_b_prodi')->where('id', $tk->id)->update(['fakultas_id' => $this->fakultas('FITE')]);

        $this->assertNotContains($tk->prodi_uuid, $this->prodiTercatat($id));
        $this->assertCount(2, $this->prodiTercatat($id));
    }
}
