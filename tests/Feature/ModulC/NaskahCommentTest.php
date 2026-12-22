<?php

namespace Tests\Feature\ModulC;

use App\Livewire\Ksdas\ModulC\NaskahCommentLivewire;
use App\Models\CommentModel;
use App\Services\ModulC\NaskahCommentService;
use App\Services\ModuleADashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\Feature\ModulC\Concerns\BuatDataNaskah;
use Tests\TestCase;

/**
 * S4-03 (US-5.4, Modul C #7): komentar ketidaksesuaian di Detail Naskah MoU/PKS/IA,
 * notifikasi ke admin, lalu "Tandai dibaca" / "Ditindaklanjuti" dengan notifikasi ke pelapor.
 */
class NaskahCommentTest extends TestCase
{
    use BuatDataNaskah;
    use RefreshDatabase;

    private int $naskah;

    private int $naskahLain;

    private string $dosen;

    private string $kaprodi;

    private string $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $mitra = $this->mitraUji('Mitra Uji');
        $this->naskah = $this->naskahUji(['jenis' => 'PKS', 'judul' => 'PKS uji', 'mitra_id' => $mitra, 'tgl_mulai' => '2025-01-01']);
        // Modul B: IA terbit berinduk PKS.
        $this->naskahLain = $this->naskahUji(['jenis' => 'IA', 'judul' => 'IA uji', 'mitra_id' => $mitra, 'tgl_mulai' => '2025-02-01', 'induk_id' => $this->naskah]);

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
            'password_hash' => 'x', 'is_active' => true,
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
        return fn ($result) => $result['ok'] === false && $result['message'] === $message && ! isset($result['status']);
    }

    /** Komentar sudah berubah: tetap berupa pesan (bukan HTTP 409), dengan status 409 untuk React (H9). */
    private function conflict(string $message): callable
    {
        return fn ($result) => $result['ok'] === false && $result['status'] === 409 && $result['message'] === $message;
    }

    private function forbidden(string $message): callable
    {
        return fn ($result) => $result['ok'] === false && $result['status'] === 403 && $result['message'] === $message;
    }

    /** @return list<object> */
    private function notificationsFor(string $userId): array
    {
        return DB::table('notifications')->where('user_id', $userId)->orderBy('created_at')->orderBy('type')->get()->all();
    }

    public function test_user_non_admin_bisa_berkomentar(): void
    {
        $this->as($this->kaprodi)
            ->call('kirim', '  Prodi pelaksana kurang satu.  ')
            ->assertReturned(fn ($result) => $result['ok'] === true
                && $result['comment']['content'] === 'Prodi pelaksana kurang satu.'
                && $result['comment']['status'] === 'MENUNGGU'
                && $result['comment']['statusLabel'] === 'Menunggu Konfirmasi'
                && $result['comment']['jenis'] === null
                && $result['comment']['bagian'] === null
                && $result['comment']['readAt'] === null
                && $result['comment']['followedUpAt'] === null
                && $result['comment']['documentId'] === $this->naskah
                && $result['comment']['author']['email'] === 'kaprodi@uji.test'
                && $result['comment']['author']['role'] === 'kaprodi'
                && $result['comment']['canEdit'] === true
                && $result['comment']['canDelete'] === true
                && $result['comment']['canFollowUp'] === false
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

    public function test_pemilik_mengubah_komentar_selama_menunggu(): void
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

    public function test_pemilik_menghapus_komentar_selama_menunggu(): void
    {
        $comment = $this->comment();

        $this->as($this->dosen)->call('hapus', $comment->id)->assertReturned(['ok' => true]);

        $this->assertSame(0, CommentModel::count());
    }

    public function test_user_lain_tidak_bisa_mengubah_atau_menghapus(): void
    {
        $comment = $this->comment();

        $this->as($this->kaprodi)->call('ubah', $comment->id, 'Diubah orang lain')
            ->assertReturned($this->forbidden('Anda hanya dapat mengubah komentar milik sendiri.'));
        $this->as($this->kaprodi)->call('hapus', $comment->id)
            ->assertReturned($this->forbidden('Anda hanya dapat menghapus komentar milik sendiri.'));

        $this->assertSame('Tanggal berakhir salah.', $comment->refresh()->content);
    }

    public function test_jenis_dan_bagian_naskah_disimpan_dan_bisa_diubah(): void
    {
        $this->as($this->dosen)
            ->call('kirim', 'Nama mitra tertulis PT Contoh, seharusnya CV Contoh.', 'Nama mitra / pihak keliru', ' Para pihak ')
            ->assertReturned(fn ($result) => $result['ok'] === true
                && $result['comment']['jenis'] === 'Nama mitra / pihak keliru'
                && $result['comment']['bagian'] === 'Para pihak');

        $comment = CommentModel::sole();
        $this->assertSame('Nama mitra / pihak keliru', $comment->jenis_ketidaksesuaian);
        $this->assertSame('Para pihak', $comment->bagian_naskah);

        $this->as($this->dosen)
            ->call('ubah', $comment->id, 'Masa berlaku keliru.', 'Tanggal berlaku / berakhir keliru', '')
            ->assertReturned(fn ($result) => $result['ok'] === true
                && $result['comment']['jenis'] === 'Tanggal berlaku / berakhir keliru'
                && $result['comment']['bagian'] === null);
    }

    public function test_nilai_seharusnya_opsional_disimpan_dan_bisa_diubah(): void
    {
        $this->as($this->dosen)->call('kirim', 'Nama mitra keliru', null, null, ' CV Contoh ')
            ->assertReturned(fn ($result) => $result['ok'] === true && $result['comment']['nilaiSeharusnya'] === 'CV Contoh');
        $comment = CommentModel::sole();

        $this->as($this->dosen)->call('ubah', $comment->id, 'Nama mitra keliru', null, null, 'PT Contoh')
            ->assertReturned(fn ($result) => $result['comment']['nilaiSeharusnya'] === 'PT Contoh');
        $this->as($this->dosen)->call('ubah', $comment->id, 'Isi', null, null, str_repeat('a', NaskahCommentService::MAX_NILAI_LENGTH + 1))
            ->assertReturned(fn ($result) => $result['ok'] === false && $result['errors'] === ['nilaiSeharusnya' => 'Nilai seharusnya maksimal 500 karakter.']);
        $this->assertSame('PT Contoh', $comment->refresh()->nilai_seharusnya);
    }

    public function test_jenis_dan_bagian_di_luar_daftar_ditolak(): void
    {
        $this->as($this->dosen)->call('kirim', 'Isi', 'Jenis karangan', 'Bagian karangan')
            ->assertReturned(fn ($result) => $result['ok'] === false && $result['errors'] === [
                'jenis' => 'Pilih jenis ketidaksesuaian dari daftar.',
                'bagian' => 'Pilih bagian naskah dari daftar.',
            ]);
        $this->as($this->dosen)->call('kirim', 'Isi', ['bukan teks'])
            ->assertReturned(fn ($result) => $result['errors'] === ['jenis' => 'Pilih jenis ketidaksesuaian dari daftar.']);

        $comment = $this->comment();
        $this->as($this->dosen)->call('ubah', $comment->id, 'Isi baru', 'Jenis karangan')
            ->assertReturned(fn ($result) => $result['errors'] === ['jenis' => 'Pilih jenis ketidaksesuaian dari daftar.']);

        $this->assertSame(1, CommentModel::count());
        $this->assertSame('Tanggal berakhir salah.', $comment->refresh()->content);
    }

    public function test_komentar_hanya_untuk_naskah_mou_pks_ia(): void
    {
        // Jenis lain (mis. MoA) tidak bisa tersimpan: tabel naskah Modul B hanya menerima MoU/PKS/IA.
        $this->assertJenisNaskahDitolak('MoA');
        $this->assertSame(0, CommentModel::count());

        $mou = $this->naskahUji(['jenis' => 'MoU', 'judul' => 'MoU uji', 'tgl_mulai' => '2025-04-01']);
        foreach ([$mou, $this->naskah, $this->naskahLain] as $naskahId) {
            $this->as($this->dosen, naskahId: $naskahId)->call('kirim', 'Isi')->assertReturned(fn ($result) => $result['ok'] === true);
        }
        $this->assertSame(3, CommentModel::count());
    }

    public function test_komentar_baru_memberi_notifikasi_ke_semua_admin(): void
    {
        $adminKedua = $this->user('admin2@uji.test', 'admin');

        $this->as($this->dosen)->call('kirim', 'Nama mitra keliru.', 'Nama mitra / pihak keliru', 'Para pihak')
            ->assertReturned(fn ($result) => $result['ok'] === true);

        foreach ([$this->adminUser, $adminKedua] as $admin) {
            $notifications = $this->notificationsFor($admin);
            $this->assertCount(1, $notifications);
            $this->assertSame('Komentar ketidaksesuaian baru', $notifications[0]->title);
            $this->assertSame(NaskahCommentService::NOTIFY_NEW, $notifications[0]->type);
            $this->assertSame('dosen@uji.test melaporkan ketidaksesuaian pada PKS "PKS uji": Nama mitra keliru.', $notifications[0]->message);
            $this->assertFalse((bool) $notifications[0]->is_read);
            // Lonceng admin butuh comment_id untuk tombol centang "Ditindaklanjuti".
            $this->assertSame(CommentModel::sole()->id, $notifications[0]->comment_id);
        }
        // Pelapor dan pengguna lain tidak ikut diberi tahu.
        $this->assertSame(2, DB::table('notifications')->count());
    }

    /** Audit N35: admin yang akunnya dinonaktifkan (atau belum diaktifkan, is_active NULL) tidak diberi notifikasi. */
    public function test_komentar_baru_tidak_memberi_notifikasi_ke_admin_nonaktif(): void
    {
        $adminNonaktif = $this->user('admin-nonaktif@uji.test', 'admin');
        $adminTanpaStatus = $this->user('admin-null@uji.test', 'admin');
        DB::table('users')->where('id', $adminNonaktif)->update(['is_active' => false]);
        DB::table('users')->where('id', $adminTanpaStatus)->update(['is_active' => null]);

        $this->as($this->dosen)->call('kirim', 'Nama mitra keliru.', 'Nama mitra / pihak keliru', 'Para pihak')
            ->assertReturned(fn ($result) => $result['ok'] === true);

        $this->assertCount(1, $this->notificationsFor($this->adminUser));
        $this->assertCount(0, $this->notificationsFor($adminNonaktif));
        $this->assertCount(0, $this->notificationsFor($adminTanpaStatus));
    }

    public function test_admin_menandai_dibaca_pelapor_dapat_notifikasi_dan_komentar_terkunci(): void
    {
        $comment = $this->comment();

        $this->admin()->call('tandaiDibaca', $comment->id)
            ->assertReturned(fn ($result) => $result['ok'] === true
                && $result['comment']['status'] === 'DIBACA'
                && $result['comment']['statusLabel'] === 'Dibaca'
                && $result['comment']['readAt'] !== null
                && $result['comment']['followedUpAt'] === null
                && $result['comment']['canMarkRead'] === false
                && $result['comment']['canFollowUp'] === true);

        $notifications = $this->notificationsFor($this->dosen);
        $this->assertCount(1, $notifications);
        $this->assertSame('Komentar Anda sudah dibaca', $notifications[0]->title);
        $this->assertSame(NaskahCommentService::NOTIFY_READ, $notifications[0]->type);
        $this->assertSame('Komentar Anda pada PKS "PKS uji" sudah dibaca admin.', $notifications[0]->message);

        // Keputusan PM (audit M7): ubah/hapus hanya selama Menunggu Konfirmasi; setelah dibaca admin terkunci.
        $owner = app(NaskahCommentService::class)->list($this->naskah, $this->dosen, false)[0];
        $this->assertFalse($owner['canEdit']);
        $this->assertFalse($owner['canDelete']);
        $this->assertFalse($owner['canFollowUp'], 'pemilik bukan admin');
        $this->as($this->dosen)->call('ubah', $comment->id, 'Diperjelas.')
            ->assertReturned($this->conflict('Komentar sudah dibaca admin dan tidak dapat diubah.'));
        $this->as($this->dosen)->call('hapus', $comment->id)
            ->assertReturned($this->conflict('Komentar sudah dibaca admin dan tidak dapat dihapus.'));
        $this->assertFalse(app(NaskahCommentService::class)->update($comment->refresh(), 'Lewat service.'));
        $this->assertFalse(app(NaskahCommentService::class)->delete($comment));
        $this->assertSame('DIBACA', $comment->refresh()->status);
        $this->assertNotSame('Lewat service.', $comment->content);

        // Admin tetap bisa menindaklanjuti komentar yang sudah dibaca.
        $this->assertTrue(app(NaskahCommentService::class)->list($this->naskah, null, true)[0]['canFollowUp']);

        // Menandai ulang ditolak dan tidak mengirim notifikasi lagi.
        $this->admin()->call('tandaiDibaca', $comment->id)
            ->assertReturned($this->conflict('Komentar sudah dibaca atau sudah ditindaklanjuti.'));
        $this->assertCount(1, $this->notificationsFor($this->dosen));
    }

    /** Audit N8: komentar lama yang belum ditindaklanjuti tetap ada di lonceng admin walau ada banyak notifikasi baru. */
    public function test_lonceng_admin_selalu_memuat_komentar_yang_belum_ditindaklanjuti(): void
    {
        $comment = $this->comment();
        DB::table('notifications')->where('comment_id', $comment->id)->update(['created_at' => now()->subMonths(2)]);
        foreach (range(1, 25) as $i) {
            DB::table('notifications')->insert([
                'user_id' => $this->adminUser, 'title' => "Pengingat {$i}", 'message' => 'Naskah segera berakhir.',
                'type' => 'agreement_expiring', 'is_read' => false, 'created_at' => now()->subMinutes($i),
            ]);
        }

        $bell = fn () => app(ModuleADashboardService::class)->notificationsForUser($this->adminUser);
        $this->assertCount(20, $bell(), '1 komentar yang belum ditindaklanjuti + 19 notifikasi terbaru');
        $this->assertContains($comment->id, array_column($bell(), 'commentId'));
        $this->assertSame('Pengingat 1', $bell()[0]['target'], 'urutan tetap dari yang terbaru');

        // Sudah dibaca tetapi belum ditindaklanjuti: tetap dimuat.
        $this->admin()->call('tandaiDibaca', $comment->id);
        $this->assertContains($comment->id, array_column($bell(), 'commentId'));

        // Setelah ditindaklanjuti, lonceng kembali berisi 20 notifikasi terbaru saja.
        $this->admin()->call('tindaklanjuti', $comment->id);
        $this->assertCount(20, $bell());
        $this->assertSame('Pengingat 20', $bell()[19]['target']);
        $this->assertNotContains($comment->id, array_column($bell(), 'commentId'));
    }

    public function test_admin_menindaklanjuti_lalu_komentar_terkunci_dan_pelapor_dapat_notifikasi(): void
    {
        $comment = $this->comment();
        $this->admin()->call('tandaiDibaca', $comment->id);
        $readAt = $comment->refresh()->dibaca_pada;
        $this->travel(1)->hours();

        $this->admin()->call('tindaklanjuti', $comment->id)
            ->assertReturned(fn ($result) => $result['ok'] === true
                && $result['comment']['status'] === 'DITINDAKLANJUTI'
                && $result['comment']['statusLabel'] === 'Sudah Ditindaklanjuti'
                && $result['comment']['followedUpAt'] !== null
                && $result['comment']['canMarkRead'] === false
                && $result['comment']['canFollowUp'] === false);

        $comment->refresh();
        $this->assertEquals($readAt, $comment->dibaca_pada);   // waktu dibaca tidak tertimpa
        $this->assertNotNull($comment->ditindaklanjuti_pada);

        $notifications = $this->notificationsFor($this->dosen);
        $this->assertCount(2, $notifications);
        $this->assertSame('Komentar Anda sudah ditindaklanjuti', $notifications[1]->title);
        $this->assertSame(NaskahCommentService::NOTIFY_FOLLOWED_UP, $notifications[1]->type);
        $this->assertSame('Komentar Anda pada PKS "PKS uji" sudah ditindaklanjuti admin.', $notifications[1]->message);
        $this->assertSame([$comment->id, $comment->id], array_column($notifications, 'comment_id'));

        $owner = app(NaskahCommentService::class)->list($this->naskah, $this->dosen, false)[0];
        $this->assertFalse($owner['canEdit']);
        $this->assertFalse($owner['canDelete']);
        $this->as($this->dosen)->call('ubah', $comment->id, 'Coba ubah')
            ->assertReturned($this->conflict('Komentar sudah ditindaklanjuti admin dan tidak dapat diubah.'));
        $this->as($this->dosen)->call('hapus', $comment->id)
            ->assertReturned($this->conflict('Komentar sudah ditindaklanjuti admin dan tidak dapat dihapus.'));
        $this->assertSame('Tanggal berakhir salah.', $comment->refresh()->content);

        // Tidak bisa ditindaklanjuti / ditandai dibaca lagi, dan tidak ada notifikasi tambahan.
        $this->admin()->call('tindaklanjuti', $comment->id)->assertReturned($this->conflict('Komentar sudah ditindaklanjuti.'));
        $this->admin()->call('tandaiDibaca', $comment->id)->assertReturned($this->conflict('Komentar sudah dibaca atau sudah ditindaklanjuti.'));
        $this->assertCount(2, $this->notificationsFor($this->dosen));
    }

    public function test_ditindaklanjuti_menandai_terbaca_notifikasi_komentar_itu_di_semua_admin(): void
    {
        $adminKedua = $this->user('admin2@uji.test', 'admin');
        $this->as($this->dosen)->call('kirim', 'Komentar pertama');
        $this->as($this->kaprodi)->call('kirim', 'Komentar kedua');
        [$pertama, $kedua] = CommentModel::orderBy('created_at')->orderBy('content')->get()->all();
        DB::table('notifications')->where('comment_id', $kedua->id)->where('user_id', $adminKedua)->update(['is_read' => true]);

        $this->admin()->call('tindaklanjuti', $pertama->id);

        $unread = fn (string $commentId) => DB::table('notifications')
            ->where('comment_id', $commentId)->where('type', NaskahCommentService::NOTIFY_NEW)->where('is_read', false)->count();
        $this->assertSame(0, $unread($pertama->id));
        $this->assertSame(1, $unread($kedua->id));   // komentar lain tidak tersentuh
        // Notifikasi untuk pelapor tetap belum terbaca.
        $this->assertFalse((bool) DB::table('notifications')->where('user_id', $this->dosen)->value('is_read'));
    }

    public function test_komentar_dihapus_pemilik_menutup_notifikasi_admin(): void
    {
        $this->as($this->dosen)->call('kirim', 'Salah ketik, akan dihapus');
        $comment = CommentModel::sole();

        $this->as($this->dosen)->call('hapus', $comment->id)->assertReturned(['ok' => true]);

        $this->assertSame(1, DB::table('notifications')->where('comment_id', $comment->id)->count());
        $this->assertSame(0, DB::table('notifications')->where('comment_id', $comment->id)->where('is_read', false)->count());
    }

    public function test_langsung_ditindaklanjuti_mengisi_waktu_dibaca(): void
    {
        $comment = $this->comment();

        $this->admin()->call('tindaklanjuti', $comment->id)
            ->assertReturned(fn ($result) => $result['ok'] === true && $result['comment']['readAt'] !== null);

        $comment->refresh();
        $this->assertSame(CommentModel::STATUS_DITINDAKLANJUTI, $comment->status);
        $this->assertEquals($comment->ditindaklanjuti_pada, $comment->dibaca_pada);
        $this->assertSame([NaskahCommentService::NOTIFY_FOLLOWED_UP], array_column($this->notificationsFor($this->dosen), 'type'));
    }

    /** BUG-C-002: tandai dibaca / ditindaklanjuti admin bukan perubahan isi, jadi komentar tidak bertanda "diubah". */
    public function test_tindakan_admin_tidak_menandai_komentar_diubah(): void
    {
        $notEdited = fn ($result) => $result['ok'] === true && $result['comment']['isEdited'] === false;

        // Jalur 1: dibaca dulu, lalu ditindaklanjuti (transition()).
        $dibaca = $this->comment('Tanggal mulai salah.');
        $updatedAt = $dibaca->updated_at;
        $this->travel(1)->hours();
        $this->admin()->call('tandaiDibaca', $dibaca->id)->assertReturned($notEdited);
        $this->travel(1)->hours();
        $this->admin()->call('tindaklanjuti', $dibaca->id)->assertReturned($notEdited);
        $this->assertEquals($updatedAt, $dibaca->refresh()->updated_at);

        // Jalur 2: langsung ditindaklanjuti; waktu dibaca diisi di callback, juga tanpa menyentuh updated_at.
        $langsung = $this->comment('Nama mitra salah.');
        $updatedAt = $langsung->updated_at;
        $this->travel(1)->hours();
        $this->admin()->call('tindaklanjuti', $langsung->id)->assertReturned($notEdited);
        $langsung->refresh();
        $this->assertEquals($updatedAt, $langsung->updated_at);
        $this->assertNotNull($langsung->dibaca_pada);

        // Tampilan pemilik juga tidak menampilkan "diubah".
        $owner = app(NaskahCommentService::class)->list($this->naskah, $this->dosen, false);
        $this->assertSame([false, false], array_column($owner, 'isEdited'));
    }

    public function test_admin_yang_login_tercatat_sebagai_pembaca_dan_penindak(): void
    {
        $comment = $this->comment();

        $this->as($this->adminUser, 'admin')->call('tindaklanjuti', $comment->id);

        $comment->refresh();
        $this->assertSame($this->adminUser, $comment->ditindaklanjuti_oleh);
        $this->assertSame($this->adminUser, $comment->dibaca_oleh);
    }

    public function test_perubahan_ditolak_bila_admin_menindaklanjuti_lebih_dulu(): void
    {
        $service = app(NaskahCommentService::class);
        $comment = $this->comment();
        $stale = CommentModel::findOrFail($comment->id);   // dibuka user sebelum admin menindaklanjuti

        $this->assertNotNull($service->followUp($comment, null));

        $this->assertFalse($service->update($stale, 'Terlambat'));
        $this->assertFalse($service->delete($stale));
        $this->assertSame('Tanggal berakhir salah.', $comment->refresh()->content);

        // Admin lain yang membuka sebelumnya juga tidak bisa mengulang (tidak ada notifikasi ganda).
        $this->assertNull($service->followUp($stale, null));
        $this->assertNull($service->markRead($stale, null));
        $this->assertCount(1, $this->notificationsFor($this->dosen));
    }

    public function test_tindak_lanjut_tanpa_pelapor_tidak_membuat_notifikasi(): void
    {
        $comment = CommentModel::create(['naskah_id' => $this->naskah, 'user_id' => null, 'content' => 'Pelapor sudah dihapus.']);

        $this->assertNotNull(app(NaskahCommentService::class)->markRead($comment, null));
        $this->assertNotNull(app(NaskahCommentService::class)->followUp($comment, null));
        $this->assertSame(0, DB::table('notifications')->count());
    }

    public function test_admin_tidak_bisa_menghapus_dan_user_tidak_bisa_menindaklanjuti(): void
    {
        $comment = $this->comment();
        DB::table('notifications')->delete();

        $this->admin()->call('hapus', $comment->id)
            ->assertReturned($this->forbidden('Admin tidak dapat menghapus komentar.'));
        $this->as($this->dosen)->call('tindaklanjuti', $comment->id)
            ->assertReturned($this->forbidden('Hanya admin yang dapat menindaklanjuti komentar.'));
        $this->as($this->dosen)->call('tandaiDibaca', $comment->id)
            ->assertReturned($this->forbidden('Hanya admin yang dapat menindaklanjuti komentar.'));

        $this->assertSame(CommentModel::STATUS_MENUNGGU, $comment->refresh()->status);
        $this->assertSame(0, DB::table('notifications')->count());
    }

    public function test_komentar_naskah_lain_tidak_bisa_disentuh(): void
    {
        $comment = $this->comment();
        $notFound = $this->failsWith('Komentar tidak ditemukan.');

        $this->as($this->dosen, naskahId: $this->naskahLain)->call('ubah', $comment->id, 'x')->assertReturned($notFound);
        $this->as($this->dosen, naskahId: $this->naskahLain)->call('hapus', $comment->id)->assertReturned($notFound);
        $this->as(null, 'admin', $this->naskahLain)->call('tindaklanjuti', $comment->id)->assertReturned($notFound);
        $this->as(null, 'admin', $this->naskahLain)->call('tandaiDibaca', $comment->id)->assertReturned($notFound);
        $this->as($this->dosen)->call('hapus', 'bukan-uuid')->assertReturned($notFound);

        $this->assertSame(CommentModel::STATUS_MENUNGGU, $comment->refresh()->status);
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
        $this->assertSame(NaskahCommentService::JENIS_OPTIONS, $dosen['jenisOptions']);
        $this->assertCount(6, $dosen['jenisOptions']);
        $this->assertSame(NaskahCommentService::BAGIAN_OPTIONS, $dosen['bagianOptions']);
        $this->assertSame([
            'MENUNGGU' => 'Menunggu Konfirmasi',
            'DIBACA' => 'Dibaca',
            'DITINDAKLANJUTI' => 'Sudah Ditindaklanjuti',
        ], $dosen['statusLabels']);
        $this->assertTrue($dosen['documentCommentable']);
        // Pilihan naskah hanya MoU/PKS/IA.
        $this->assertSame(['IA uji', 'PKS uji'], array_column($dosen['documents'], 'title'));

        // Naskah yang tidak ada tidak bisa dikomentari (MoA tidak mungkin ada di tabel naskah Modul B).
        $unknown = $props($this->as($this->dosen, naskahId: 999999));
        $this->assertFalse($unknown['documentCommentable']);
        $this->assertFalse($unknown['canComment']);
        $this->assertSame('dosen@uji.test', $dosen['viewer']['email']);
        // Pilihan "Berkomentar sebagai" sudah dihapus: identitas hanya dari login.
        $this->assertArrayNotHasKey('commenters', $dosen);

        // Komentar orang lain tidak dikirim ke browser sama sekali.
        $kaprodiPage = $this->as($this->kaprodi);
        $this->assertSame([], $props($kaprodiPage)['comments']);
        $this->assertStringNotContainsString('Komentar milik dosen', $kaprodiPage->html());
        $this->assertSame([], $props($this->as(null))['comments']);

        $admin = $props($this->admin());
        $this->assertFalse($admin['canComment']);
        $this->assertTrue($admin['comments'][0]['canFollowUp']);
        $this->assertTrue($admin['comments'][0]['canMarkRead']);
        $this->assertFalse($admin['comments'][0]['canDelete']);
    }
}
