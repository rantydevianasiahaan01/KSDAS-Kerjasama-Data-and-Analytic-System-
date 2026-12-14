<?php

namespace Tests\Feature\ModulB;

use App\Models\ModulB\Mitra;
use App\Models\ModulB\Naskah;
use App\Models\ModulB\Pengguna;

class FrontendIntegrationTest extends ModulBTestCase
{
    public function test_halaman_frontend_modul_b_terhubung_ke_postgresql(): void
    {
        $mitra = Mitra::firstOrFail();
        $pengguna = Pengguna::firstOrFail();

        $mou = Naskah::create([
            'jenis' => 'MoU',
            'mitra_id' => $mitra->id,
            'nomor_dokumen' => '001/ITDEL/MOU/2026',
            'judul' => 'MoU Integrasi Frontend Backend',
            'tgl_mulai' => now()->toDateString(),
            'tgl_berakhir' => now()->addYear()->toDateString(),
            'tingkat' => 'Institusi',
            'berkas_pdf_path' => 'modul-b/naskah/pdf/sample.pdf',
            'status' => 'Aktif',
            'dibuat_oleh' => $pengguna->id,
        ])->refresh();

        $this->assertSame('DOC-01', $mou->kode_dokumen);

        // Admin List MoU memuat data asli dari PostgreSQL & useApi = true
        $this->get('/admin/mou')
            ->assertStatus(200)
            ->assertSee('MoU Integrasi Frontend Backend')
            ->assertSee($mou->kode_dokumen)
            ->assertSee('&quot;useApi&quot;:true', false);

        // Admin Detail (DOC-01), Catat, Impor, dan User MoU/PKS/IA semuanya HTTP 200
        $this->get("/admin/mou/{$mou->kode_dokumen}")
            ->assertStatus(200)
            ->assertSee('MoU Integrasi Frontend Backend');
        $this->get('/admin/mou/catat')->assertStatus(200);
        $this->get('/admin/mou/impor')->assertStatus(200);
        $this->get('/admin/pks')->assertStatus(200);
        $this->get('/admin/ia')->assertStatus(200);
        $this->get('/mou?peran=dekan')
            ->assertStatus(200)
            ->assertSee('MoU Integrasi Frontend Backend');
    }
}
