<?php

namespace Tests\Feature\ModulB;

use App\Models\ModulB\Mitra;
use App\Models\ModulB\Naskah;
use App\Models\ModulB\Pengguna;

class MitraApiTest extends ModulBTestCase
{
    public function test_crud_master_mitra_dan_pencarian_trigram(): void
    {
        // Create
        $createRes = $this->postJson('/api/modul-b/mitra', [
            'nama' => '  PT Nusantara Teknologi Digital  ',
            'asal_mitra' => 'Nasional',
            'bidang_mitra' => 'Industri',
        ]);

        $createRes->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.nama', 'PT Nusantara Teknologi Digital')
            ->assertJsonPath('data.asal_mitra', 'Nasional');

        $mitraId = $createRes->json('data.id');

        // Duplikat normalisasi spasi & kapitalisasi ditolak (422)
        $dupRes = $this->postJson('/api/modul-b/mitra', [
            'nama' => '  pt nusantara teknologi digital ',
            'asal_mitra' => 'Nasional',
            'bidang_mitra' => 'Industri',
        ]);
        $dupRes->assertStatus(422)
            ->assertJsonPath('success', false);

        // Pencarian trigram + filter
        $listRes = $this->getJson('/api/modul-b/mitra?q=Nusantara&asal_mitra=Nasional&bidang_mitra=Industri');
        $listRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $mitraId);

        // Show
        $this->getJson("/api/modul-b/mitra/{$mitraId}")
            ->assertStatus(200)
            ->assertJsonPath('data.nama', 'PT Nusantara Teknologi Digital');

        // Update
        $this->putJson("/api/modul-b/mitra/{$mitraId}", [
            'nama' => 'PT Nusantara Digital Indonesia',
            'asal_mitra' => 'Internasional',
        ])->assertStatus(200)
            ->assertJsonPath('data.nama', 'PT Nusantara Digital Indonesia')
            ->assertJsonPath('data.asal_mitra', 'Internasional');

        // Delete
        $this->deleteJson("/api/modul-b/mitra/{$mitraId}")
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('mitra', ['id' => $mitraId]);
    }

    public function test_mitra_yang_dipakai_naskah_tidak_boleh_dihapus(): void
    {
        $mitra = Mitra::firstOrFail();
        $pengguna = Pengguna::firstOrFail();

        Naskah::create([
            'jenis' => 'MoU',
            'mitra_id' => $mitra->id,
            'judul' => 'MoU Uji Restrict',
            'status' => 'Draft',
            'label_draf' => 'Belum lengkap',
            'dibuat_oleh' => $pengguna->id,
        ]);

        $this->deleteJson("/api/modul-b/mitra/{$mitra->id}")
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_duplikat_mitra_dengan_spasi_ganda_di_tengah_ditolak_bug_003(): void
    {
        $first = $this->postJson('/api/modul-b/mitra', [
            'nama' => 'SQA Mitra 58357792',
            'asal_mitra' => 'Nasional',
            'bidang_mitra' => 'Industri',
        ]);
        $first->assertStatus(201)
            ->assertJsonPath('data.nama', 'SQA Mitra 58357792');

        // TC-MIT-04 / BUG-003: dua spasi di tengah harus dinormalisasi dan ditolak sebagai duplikat (422)
        $this->postJson('/api/modul-b/mitra', [
            'nama' => 'SQA  Mitra   58357792',
            'asal_mitra' => 'Nasional',
            'bidang_mitra' => 'Industri',
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        // Update mitra lain menjadi nama yang sama dengan spasi ganda juga ditolak (422)
        $other = Mitra::firstOrFail();
        $this->putJson("/api/modul-b/mitra/{$other->id}", [
            'nama' => 'sqa   mitra  58357792',
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        // Pencarian mitra dengan karakter '%' tidak mengembalikan semua data
        $this->getJson('/api/modul-b/mitra?q=%25&per_page=abc')
            ->assertStatus(200)
            ->assertJsonPath('meta.per_page', 15)
            ->assertJsonPath('meta.total', 0);
    }
}
