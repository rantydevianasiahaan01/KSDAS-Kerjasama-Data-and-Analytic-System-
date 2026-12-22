<?php

namespace Tests\Feature\ModulC;

use App\Livewire\Ksdas\ModulC\BenefitEvidenceLivewire;
use App\Models\BenefitModel;
use App\Models\EvidenceFileModel;
use App\Services\ModulC\BenefitEvidenceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\Feature\ModulC\Concerns\BuatDataNaskah;
use Tests\Feature\ModulC\Concerns\LoginUji;
use Tests\TestCase;

/**
 * US-2.15 (S4-02): CRUD manfaat nyata & upload PDF laporan tindak lanjut.
 */
class BenefitEvidenceTest extends TestCase
{
    use BuatDataNaskah;
    use LoginUji;
    use RefreshDatabase;

    private int $ia;

    private int $mou;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(BenefitEvidenceService::DISK);

        $mitra = $this->mitraUji('Mitra Uji', 'Nasional');
        $this->mou = $this->naskahUji(['jenis' => 'MoU', 'judul' => 'MoU uji', 'mitra_id' => $mitra, 'tgl_mulai' => '2025-01-01']);
        $this->ia = $this->naskahUji(['jenis' => 'IA', 'judul' => 'IA uji', 'mitra_id' => $mitra, 'tgl_mulai' => '2025-02-01']);
    }

    private function admin()
    {
        return Livewire::test(BenefitEvidenceLivewire::class, ['role' => 'admin', 'title' => 'Bukti Manfaat']);
    }

    private function input(array $override = []): array
    {
        return [
            'documentId' => $this->ia,
            'date' => '2026-03-10',
            'type' => 'MAGANG',
            'description' => '  Lima mahasiswa magang.  ',
            'link' => 'https://example.com/bukti.pdf',
            ...$override,
        ];
    }

    private function pdf(string $name = 'laporan.pdf'): UploadedFile
    {
        return UploadedFile::fake()->create($name, 120, 'application/pdf');
    }

    /** Membuat entri lewat komponen dan mengembalikan entri hasilnya. */
    private function createEntry(array $override = [], ?UploadedFile $pdf = null): array
    {
        $component = $this->admin();
        if ($pdf) {
            $component->set('laporanPdf', $pdf);
        }
        $component->call('simpan', $this->input($override));

        return $component->effects['returns'][0]['entry'];
    }

    public function test_admin_menyimpan_entri_beserta_link(): void
    {
        $this->admin()
            ->call('simpan', $this->input())
            ->assertReturned(fn ($result) => $result['ok'] === true
                && $result['entry']['documentId'] === $this->ia
                && $result['entry']['date'] === '2026-03-10'
                && $result['entry']['type'] === 'MAGANG'
                && $result['entry']['description'] === 'Lima mahasiswa magang.'
                && $result['entry']['link'] === 'https://example.com/bukti.pdf'
                && $result['entry']['report'] === null);

        $benefit = BenefitModel::sole();
        $this->assertSame($this->ia, $benefit->naskah_id);
        $this->assertSame(1, EvidenceFileModel::where('benefit_id', $benefit->id)->where('is_tautan', true)->count());
    }

    public function test_link_kosong_tidak_membuat_bukti(): void
    {
        $entry = $this->createEntry(['link' => '   ']);

        $this->assertNull($entry['link']);
        $this->assertSame(0, EvidenceFileModel::count());
    }

    public function test_isian_tidak_valid_ditolak_dan_tidak_disimpan(): void
    {
        $this->admin()
            ->call('simpan', ['documentId' => 999999, 'date' => '10-03-2026', 'type' => 'PIKNIK', 'description' => '   ', 'link' => 'javascript:alert(1)'])
            ->assertReturned(fn ($result) => $result['ok'] === false
                && array_keys($result['errors']) == ['documentId', 'date', 'type', 'description', 'link']
                && $result['errors']['description'] === 'Deskripsi wajib diisi.'
                && $result['errors']['link'] === 'Link harus diawali http:// atau https://.');

        $this->assertSame(0, BenefitModel::count());
    }

    public function test_pengguna_non_admin_tidak_bisa_mengubah_data(): void
    {
        $entry = $this->createEntry();
        $user = Livewire::test(BenefitEvidenceLivewire::class, ['role' => 'user', 'title' => 'Bukti Manfaat']);

        $forbidden = fn ($result) => $result['ok'] === false && $result['status'] === 403 && $result['message'] === 'Hanya admin yang dapat mengubah bukti manfaat.';
        $user->call('simpan', $this->input())->assertReturned($forbidden);
        $user->call('ubah', $entry['id'], $this->input(['description' => 'Diubah']))->assertReturned($forbidden);
        $user->call('hapus', $entry['id'])->assertReturned($forbidden);

        $this->assertSame(1, BenefitModel::count());
        $this->assertSame('Lima mahasiswa magang.', BenefitModel::sole()->description);
    }

    public function test_peran_tidak_bisa_diganti_dari_browser(): void
    {
        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::test(BenefitEvidenceLivewire::class, ['role' => 'user', 'title' => 'Bukti Manfaat'])->set('role', 'admin');
    }

    public function test_pdf_laporan_disimpan_untuk_naskah_ia_dan_bisa_diunduh(): void
    {
        $entry = $this->createEntry(pdf: $this->pdf('Laporan Tindak Lanjut.pdf'));

        $this->assertSame('Laporan Tindak Lanjut.pdf', $entry['report']['name']);
        $report = EvidenceFileModel::findOrFail($entry['report']['id']);
        $this->assertSame(EvidenceFileModel::JENIS_LAPORAN_TINDAK_LANJUT, $report->jenis_bukti);
        $this->assertFalse($report->is_tautan);
        $this->assertStringStartsWith(BenefitEvidenceService::REPORT_DIRECTORY.'/', $report->file_url);
        Storage::disk(BenefitEvidenceService::DISK)->assertExists($report->file_url);

        // Pengguna tanpa akses ke prodi naskah ditolak; batas per peran diuji di ModulCAccessTest.
        $this->loginUserUji();
        $this->get($entry['report']['url'])->assertForbidden();

        $this->loginAdminUji();
        $this->get($entry['report']['url'])
            ->assertOk()
            ->assertDownload('Laporan Tindak Lanjut.pdf');
    }

    public function test_bukti_dan_pdf_ditolak_untuk_naskah_selain_ia(): void
    {
        $this->admin()
            ->set('laporanPdf', $this->pdf())
            ->call('simpan', $this->input(['documentId' => $this->mou]))
            ->assertReturned(fn ($result) => $result['ok'] === false
                && $result['errors'] === ['documentId' => 'Bukti kegiatan hanya dapat ditempatkan pada naskah IA.']);

        // S5-04: PKS juga tidak lagi menerima bukti kegiatan (sebelumnya boleh).
        $pks = $this->naskahUji(['jenis' => 'PKS', 'judul' => 'PKS uji', 'mitra_id' => DB::table('mitra')->value('id'), 'tgl_mulai' => '2025-03-01']);
        $this->admin()->call('simpan', $this->input(['documentId' => $pks]))
            ->assertReturned(fn ($result) => $result['errors'] === ['documentId' => 'Bukti kegiatan hanya dapat ditempatkan pada naskah IA.']);

        $this->assertSame(0, BenefitModel::count());
        $this->assertEmpty(Storage::disk(BenefitEvidenceService::DISK)->allFiles(BenefitEvidenceService::REPORT_DIRECTORY));
    }

    public function test_entri_lama_di_naskah_non_ia_hanya_bisa_dibaca_atau_dihapus(): void
    {
        $legacy = BenefitModel::create(['naskah_id' => $this->mou, 'benefit_type' => 'MAGANG', 'description' => 'Entri lama', 'tanggal_manfaat' => '2025-05-01']);

        $this->loginAdminUji();
        $props = json_decode(html_entity_decode(Str::betweenFirst($this->get('/admin/bukti-manfaat')->getContent(), 'data-props="', '"')), true);
        $entry = collect($props['entries'])->firstWhere('id', $legacy->id);
        $this->assertFalse($entry['editable']);
        $this->assertSame([false, true], [collect($props['documents'])->firstWhere('id', $this->mou)['canAddEvidence'], collect($props['documents'])->firstWhere('id', $this->ia)['canAddEvidence']]);

        $this->admin()->call('ubah', $legacy->id, $this->input(['description' => 'Diubah']))
            ->assertReturned(fn ($result) => $result['ok'] === false && str_starts_with($result['message'], 'Bukti kegiatan hanya dapat ditempatkan pada naskah IA.'));
        $this->assertSame('Entri lama', $legacy->refresh()->description);

        $this->admin()->call('hapus', $legacy->id)->assertReturned(['ok' => true]);
        $this->assertSame(0, BenefitModel::count());
    }

    /** Temuan H8: saat MoU/PKS dipilih, bukti semua IA turunannya ikut ditampilkan; IA hanya buktinya sendiri. */
    public function test_naskah_induk_menyertakan_bukti_ia_turunannya(): void
    {
        $pks = $this->naskahUji(['jenis' => 'PKS', 'induk_id' => $this->mou]);
        $ia = $this->naskahUji(['jenis' => 'IA', 'induk_id' => $pks]);
        $lain = $this->naskahUji(['jenis' => 'IA', 'induk_id' => $pks]);
        $draft = $this->naskahUji(['jenis' => 'IA', 'induk_id' => $pks, 'status' => 'Draft']);

        $ids = collect(app(BenefitEvidenceService::class)->documents())->pluck('evidenceDocumentIds', 'id');

        $this->assertSame($this->mou, $ids[$this->mou][0]);
        $this->assertEqualsCanonicalizing([$this->mou, $ia, $lain], $ids[$this->mou]);   // cucu ikut, Draft tidak
        $this->assertEqualsCanonicalizing([$pks, $ia, $lain], $ids[$pks]);
        $this->assertSame([$ia], $ids[$ia]);
        $this->assertSame([$this->ia], $ids[$this->ia]);
        $this->assertNotContains($draft, $ids[$pks]);
    }

    public function test_file_selain_pdf_dan_file_terlalu_besar_ditolak(): void
    {
        $this->admin()
            ->set('laporanPdf', UploadedFile::fake()->create('foto.png', 50, 'image/png'))
            ->call('simpan', $this->input())
            ->assertReturned(fn ($result) => $result['errors'] === ['report' => 'Laporan harus berupa file PDF.']);

        $this->admin()
            ->set('laporanPdf', UploadedFile::fake()->create('besar.pdf', BenefitEvidenceLivewire::MAX_REPORT_KB + 1, 'application/pdf'))
            ->call('simpan', $this->input())
            ->assertReturned(fn ($result) => $result['errors'] === ['report' => 'Ukuran laporan maksimal 10 MB.']);

        $this->assertSame(0, BenefitModel::count());
    }

    public function test_admin_mengubah_entri_dan_menghapus_link(): void
    {
        $entry = $this->createEntry();

        $this->admin()
            ->call('ubah', $entry['id'], ['date' => '2026-04-01', 'type' => 'RISET', 'description' => 'Riset bersama', 'link' => ''])
            ->assertReturned(fn ($result) => $result['ok'] === true
                && $result['entry']['id'] === $entry['id']
                && $result['entry']['date'] === '2026-04-01'
                && $result['entry']['type'] === 'RISET'
                && $result['entry']['description'] === 'Riset bersama'
                && $result['entry']['link'] === null);

        $this->assertSame(0, EvidenceFileModel::count());
    }

    public function test_mengganti_pdf_menghapus_file_lama(): void
    {
        $entry = $this->createEntry(pdf: $this->pdf('lama.pdf'));
        $oldPath = EvidenceFileModel::findOrFail($entry['report']['id'])->file_url;

        $component = $this->admin()->set('laporanPdf', $this->pdf('baru.pdf'));
        $component->call('ubah', $entry['id'], $this->input());
        $updated = $component->effects['returns'][0]['entry'];

        $this->assertSame('baru.pdf', $updated['report']['name']);
        $disk = Storage::disk(BenefitEvidenceService::DISK);
        $disk->assertMissing($oldPath);
        $disk->assertExists(EvidenceFileModel::findOrFail($updated['report']['id'])->file_url);
        $this->assertSame(1, EvidenceFileModel::where('jenis_bukti', EvidenceFileModel::JENIS_LAPORAN_TINDAK_LANJUT)->count());
    }

    public function test_remove_report_menghapus_pdf_tanpa_pengganti(): void
    {
        $entry = $this->createEntry(pdf: $this->pdf());
        $path = EvidenceFileModel::findOrFail($entry['report']['id'])->file_url;

        $this->admin()
            ->call('ubah', $entry['id'], $this->input(['removeReport' => true]))
            ->assertReturned(fn ($result) => $result['ok'] === true && $result['entry']['report'] === null);

        Storage::disk(BenefitEvidenceService::DISK)->assertMissing($path);
    }

    public function test_admin_menghapus_entri_beserta_bukti_dan_file(): void
    {
        $entry = $this->createEntry(pdf: $this->pdf());
        $path = EvidenceFileModel::findOrFail($entry['report']['id'])->file_url;

        $this->admin()->call('hapus', $entry['id'])->assertReturned(['ok' => true]);

        $this->assertSame(0, BenefitModel::count());
        $this->assertSame(0, EvidenceFileModel::count());
        Storage::disk(BenefitEvidenceService::DISK)->assertMissing($path);
    }

    public function test_entri_yang_tidak_ada_dilaporkan_tidak_ditemukan(): void
    {
        $notFound = fn ($result) => $result === ['ok' => false, 'message' => 'Entri tidak ditemukan.', 'errors' => []];

        $this->admin()->call('ubah', 'bukan-uuid', $this->input())->assertReturned($notFound);
        $this->admin()->call('hapus', '01234567-89ab-cdef-0123-456789abcdef')->assertReturned($notFound);
    }

    public function test_halaman_mengirim_data_dari_database_ke_react(): void
    {
        $this->createEntry(['description' => 'Entri dari database']);

        $this->loginAdminUji();
        $this->get('/admin/bukti-manfaat')
            ->assertOk()
            ->assertSee('Entri dari database', false)
            ->assertSee('IA uji', false)
            ->assertSee('&quot;canEdit&quot;:true', false);

        $this->loginUserUji();
        $this->get('/bukti-manfaat')
            ->assertOk()
            ->assertSee('&quot;canEdit&quot;:false', false);
    }

    /**
     * BUG-C-004: tombol Unduh PDF hanya untuk naskah yang boleh diunduh. Daftar id naskah dari BE memakai aturan yang
     * sama dengan route unduhan (ProdiScope, N22), jadi akun tanpa jabatan tidak melihat tombol yang pasti ditolak 403.
     */
    public function test_izin_unduh_pdf_dikirim_sesuai_batas_prodi(): void
    {
        $fakultas = (string) Str::uuid();
        DB::table('faculties')->insert(['id' => $fakultas, 'name' => 'FITE']);
        [$if, $si] = [(string) Str::uuid(), (string) Str::uuid()];
        DB::table('prodi')->insert([
            ['id' => $if, 'faculty_id' => $fakultas, 'name' => 'S1-IF', 'kode' => 'S1-IF'],
            ['id' => $si, 'faculty_id' => $fakultas, 'name' => 'S1-SI', 'kode' => 'S1-SI'],
        ]);
        DB::table('naskah_prodi')->insert(['naskah_id' => $this->ia, 'prodi_id' => $if]);
        $prop = fn (string $json) => '&quot;downloadableDocumentIds&quot;:'.$json;

        $this->loginAdminUji();
        $this->get('/admin/bukti-manfaat')->assertOk()->assertSee($prop('null'), false);

        $this->loginUserUji();   // login yang tidak tercatat di tabel users
        $this->get('/bukti-manfaat')->assertOk()->assertSee($prop('[]'), false);

        foreach ([
            ['kaprodi', ['prodi_id' => $if], '['.$this->ia.']'],
            ['kaprodi', ['prodi_id' => $si], '[]'],
            ['dekan', ['faculty_id' => $fakultas], '['.$this->ia.']'],
            ['dosen', ['prodi_id' => $if], '[]'],   // akun tanpa jabatan
            ['wr', [], 'null'],
        ] as [$role, $user, $expected]) {
            DB::table('roles')->insertOrIgnore(['name' => $role]);
            $id = (string) Str::uuid();
            DB::table('users')->insert(['id' => $id, 'email' => "{$id}@uji.test", 'password_hash' => 'x', 'is_active' => true,
                'role_id' => DB::table('roles')->where('name', $role)->value('id'), ...$user]);
            $this->loginUji($id);
            $this->get('/bukti-manfaat')->assertOk()->assertSee($prop($expected), false);

            DB::table('users')->where('id', $id)->update(['is_active' => false]);
            $this->get('/bukti-manfaat')->assertOk()->assertSee($prop('[]'), false);   // akun dinonaktifkan
        }
    }

    public function test_pengguna_login_tidak_bisa_diganti_dari_browser(): void
    {
        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::test(BenefitEvidenceLivewire::class, ['role' => 'user', 'title' => 'Bukti Manfaat', 'actingUserId' => (string) Str::uuid()])
            ->set('actingUserId', null);
    }
}
