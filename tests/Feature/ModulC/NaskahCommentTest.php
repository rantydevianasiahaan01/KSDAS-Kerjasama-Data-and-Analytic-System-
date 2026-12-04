<?php

namespace Tests\Feature\ModulC;

use App\Livewire\Ksdas\ModulC\NaskahCommentLivewire;
use App\Models\CommentModel;
use App\Services\ModulC\NaskahCommentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * S4-03 (US-5.4): komentar ketidaksesuaian di Detail Naskah.
 */
class NaskahCommentTest extends TestCase
{
    use RefreshDatabase;

    private int $naskah;

    private int $naskahLain;

    private string $dosen;

    private string $kaprodi;

    private string $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $mitra = DB::table('mitra')->insertGetId(['nama' => 'Mitra Uji'], 'mitra_id');
        $this->naskah = DB::table('naskah')->insertGetId(['jenis' => 'PKS', 'judul' => 'PKS uji', 'mitra_id' => $mitra, 'tgl_mulai' => '2025-01-01'], 'naskah_id');
        $this->naskahLain = DB::table('naskah')->insertGetId(['jenis' => 'IA', 'judul' => 'IA uji', 'mitra_id' => $mitra, 'tgl_mulai' => '2025-02-01'], 'naskah_id');

        $this->dosen = $this->user('dosen@uji.test', 'dosen');
        $this->kaprodi = $this->user('kaprodi@uji.test', 'kaprodi');
        $this->adminUser = $this->user('admin@uji.test', 'admin');
    }

    private function user(string $email, string $role): string
    {
        $id = (string) Str::uuid();
        DB::table('users')->insert([
            'id' => $id,
            'email' => $email,
            'password_hash' => 'x',
            'role_id' => DB::table('roles')->where('name', $role)->value('id'),
        ]);

        return $id;
    }

    private function as(?string $userId, string $role = 'user', ?int $naskahId = null)
    {
        return Livewire::test(NaskahCommentLivewire::class, [
            'role' => $role,
            'title' => 'Detail Naskah',
            'naskahId' => $naskahId ?? $this->naskah,
            'actingUserId' => $userId,
        ]);
    }

    private function admin()
    {
        return $this->as(null, 'admin');
    }

    /** Komentar milik dosen pada naskah utama. */
    private function comment(string $content = 'Tanggal berakhir salah.'): CommentModel
    {
        return app(NaskahCommentService::class)->create($this->naskah, $this->dosen, $content);
    }

    private function failsWith(string $message): callable
    {
        return fn ($result) => $result['ok'] === false && $result['message'] === $message;
    }

    public function test_user_non_admin_bisa_berkomentar(): void
    {
        $this->as($this->kaprodi)
            ->call('kirim', '  Prodi pelaksana kurang satu.  ')
            ->assertReturned(fn ($result) => $result['ok'] === true
                && $result['comment']['content'] === 'Prodi pelaksana kurang satu.'
                && $result['comment']['status'] === 'BARU'
                && $result['comment']['documentId'] === $this->naskah
                && $result['comment']['author']['email'] === 'kaprodi@uji.test'
                && $result['comment']['author']['role'] === 'kaprodi'
                && $result['comment']['canEdit'] === true
                && $result['comment']['canDelete'] === true
                && $result['comment']['canMarkRead'] === false);

        $comment = CommentModel::sole();
        $this->assertSame($this->kaprodi, $comment->user_id);
        $this->assertSame($this->naskah, $comment->naskah_id);
    }

    public function test_admin_tidak_bisa_berkomentar(): void
    {
        $this->admin()->call('kirim', 'Komentar admin')->assertReturned($this->failsWith('Admin tidak dapat menambahkan komentar.'));
        // Akun ber-peran admin juga ditolak walau membuka halaman user.
        $this->as($this->adminUser)->call('kirim', 'Komentar admin')->assertReturned($this->failsWith('Pilih pengguna yang berkomentar terlebih dahulu.'));

        $this->assertSame(0, CommentModel::count());
    }

    public function test_tanpa_pengguna_atau_naskah_tidak_ada_ditolak(): void
    {
        $this->as(null)->call('kirim', 'Isi')->assertReturned($this->failsWith('Pilih pengguna yang berkomentar terlebih dahulu.'));
        $this->as((string) Str::uuid())->call('kirim', 'Isi')->assertReturned($this->failsWith('Pilih pengguna yang berkomentar terlebih dahulu.'));
        $this->as($this->dosen, naskahId: 999999)->call('kirim', 'Isi')->assertReturned($this->failsWith('Naskah tidak ditemukan.'));

        $this->assertSame(0, CommentModel::count());
    }

    public function test_isi_komentar_divalidasi(): void
    {
        $this->as($this->dosen)->call('kirim', '   ')
            ->assertReturned(fn ($result) => $result['errors'] === ['content' => 'Komentar wajib diisi.']);
        $this->as($this->dosen)->call('kirim', str_repeat('a', NaskahCommentService::MAX_LENGTH + 1))
            ->assertReturned(fn ($result) => $result['errors'] === ['content' => 'Komentar maksimal 2000 karakter.']);
        $this->as($this->dosen)->call('kirim', ['bukan', 'teks'])
            ->assertReturned(fn ($result) => $result['errors'] === ['content' => 'Komentar wajib diisi.']);

        $this->assertSame(0, CommentModel::count());
    }

    public function test_pemilik_mengubah_komentar_selama_belum_dibaca(): void
    {
        $comment = $this->comment();
        $this->travel(5)->minutes();

        $this->as($this->dosen)
            ->call('ubah', $comment->id, 'Tanggal berakhir seharusnya 2027-03-01.')
            ->assertReturned(fn ($result) => $result['ok'] === true
                && $result['comment']['content'] === 'Tanggal berakhir seharusnya 2027-03-01.'
                && $result['comment']['isEdited'] === true);

        $this->assertSame('Tanggal berakhir seharusnya 2027-03-01.', $comment->refresh()->content);
    }

    public function test_pemilik_menghapus_komentar_selama_belum_dibaca(): void
    {
        $comment = $this->comment();

        $this->as($this->dosen)->call('hapus', $comment->id)->assertReturned(['ok' => true]);

        $this->assertSame(0, CommentModel::count());
    }

    public function test_user_lain_tidak_bisa_mengubah_atau_menghapus(): void
    {
        $comment = $this->comment();

        $this->as($this->kaprodi)->call('ubah', $comment->id, 'Diubah orang lain')
            ->assertReturned($this->failsWith('Anda hanya dapat mengubah komentar milik sendiri.'));
        $this->as($this->kaprodi)->call('hapus', $comment->id)
            ->assertReturned($this->failsWith('Anda hanya dapat menghapus komentar milik sendiri.'));

        $this->assertSame('Tanggal berakhir salah.', $comment->refresh()->content);
    }

    public function test_admin_menandai_dibaca_lalu_komentar_terkunci(): void
    {
        $comment = $this->comment();

        $this->admin()->call('tandaiDibaca', $comment->id)
            ->assertReturned(fn ($result) => $result['ok'] === true
                && $result['comment']['status'] === 'DIBACA'
                && $result['comment']['readAt'] !== null
                && $result['comment']['canMarkRead'] === false);

        $this->as($this->dosen)->call('ubah', $comment->id, 'Coba ubah')
            ->assertReturned($this->failsWith('Komentar sudah dibaca admin dan tidak dapat diubah.'));
        $this->as($this->dosen)->call('hapus', $comment->id)
            ->assertReturned($this->failsWith('Komentar sudah dibaca admin dan tidak dapat dihapus.'));

        $comment->refresh();
        $this->assertSame(CommentModel::STATUS_DIBACA, $comment->status);
        $this->assertSame('Tanggal berakhir salah.', $comment->content);
        // Menandai ulang tidak mengubah waktu dibaca.
        $readAt = $comment->dibaca_pada;
        $this->travel(1)->hours();
        $this->admin()->call('tandaiDibaca', $comment->id)->assertReturned(fn ($result) => $result['ok'] === true);
        $this->assertEquals($readAt, $comment->refresh()->dibaca_pada);
    }

    public function test_perubahan_ditolak_bila_admin_menandai_dibaca_lebih_dulu(): void
    {
        $service = app(NaskahCommentService::class);
        $comment = $this->comment();
        $stale = CommentModel::findOrFail($comment->id);   // dibuka user sebelum admin menandai

        $service->markRead($comment, null);

        $this->assertFalse($service->update($stale, 'Terlambat'));
        $this->assertFalse($service->delete($stale));
        $this->assertSame('Tanggal berakhir salah.', $comment->refresh()->content);
    }

    public function test_admin_tidak_bisa_menghapus_dan_user_tidak_bisa_menandai_dibaca(): void
    {
        $comment = $this->comment();

        $this->admin()->call('hapus', $comment->id)
            ->assertReturned($this->failsWith('Admin tidak dapat menghapus komentar. Tandai sebagai dibaca.'));
        $this->as($this->dosen)->call('tandaiDibaca', $comment->id)
            ->assertReturned($this->failsWith('Hanya admin yang dapat menandai komentar sebagai dibaca.'));

        $this->assertSame(CommentModel::STATUS_BARU, $comment->refresh()->status);
    }

    public function test_komentar_naskah_lain_tidak_bisa_disentuh(): void
    {
        $comment = $this->comment();
        $notFound = $this->failsWith('Komentar tidak ditemukan.');

        $this->as($this->dosen, naskahId: $this->naskahLain)->call('ubah', $comment->id, 'x')->assertReturned($notFound);
        $this->as($this->dosen, naskahId: $this->naskahLain)->call('hapus', $comment->id)->assertReturned($notFound);
        $this->as(null, 'admin', $this->naskahLain)->call('tandaiDibaca', $comment->id)->assertReturned($notFound);
        $this->as($this->dosen)->call('hapus', 'bukan-uuid')->assertReturned($notFound);

        $this->assertSame(CommentModel::STATUS_BARU, $comment->refresh()->status);
    }

    public function test_identitas_peran_dan_naskah_tidak_bisa_diganti_dari_browser(): void
    {
        foreach (['actingUserId' => $this->kaprodi, 'role' => 'admin', 'naskahId' => $this->naskahLain] as $property => $value) {
            try {
                $this->as($this->dosen)->set($property, $value);
                $this->fail("{$property} seharusnya terkunci.");
            } catch (CannotUpdateLockedPropertyException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_data_awal_untuk_react_sesuai_pengguna_yang_melihat(): void
    {
        $this->comment('Komentar milik dosen');

        $props = fn ($component) => json_decode(
            html_entity_decode(Str::between($component->html(), 'data-props="', '"')),
            true,
        );

        $dosen = $props($this->as($this->dosen));
        $this->assertSame('Komentar milik dosen', $dosen['comments'][0]['content']);
        $this->assertTrue($dosen['comments'][0]['canEdit']);
        $this->assertTrue($dosen['canComment']);
        $this->assertSame('dosen@uji.test', $dosen['viewer']['email']);
        $this->assertEqualsCanonicalizing(['dosen@uji.test', 'kaprodi@uji.test'], array_column($dosen['commenters'], 'email'));

        // Komentar orang lain tidak dikirim ke browser sama sekali.
        $kaprodiPage = $this->as($this->kaprodi);
        $this->assertSame([], $props($kaprodiPage)['comments']);
        $this->assertStringNotContainsString('Komentar milik dosen', $kaprodiPage->html());
        $this->assertSame([], $props($this->as(null))['comments']);

        $admin = $props($this->admin());
        $this->assertFalse($admin['canComment']);
        $this->assertTrue($admin['comments'][0]['canMarkRead']);
        $this->assertFalse($admin['comments'][0]['canDelete']);
    }
}
