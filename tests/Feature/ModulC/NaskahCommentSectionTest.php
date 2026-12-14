<?php

namespace Tests\Feature\ModulC;

use App\Livewire\Ksdas\ModulC\Concerns\WithNaskahComments;
use App\Livewire\Ksdas\ModulC\NaskahCommentLivewire;
use App\Livewire\ReactPageLivewire;
use App\Models\CommentModel;
use App\Services\ModulC\NaskahCommentService;
use Database\Seeders\ModulCContohSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Events\RouteMatched;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\Feature\ModulC\Concerns\BuatDataNaskah;
use Tests\Feature\ModulC\Concerns\LoginUji;
use Tests\TestCase;

/**
 * Halaman tiruan "daftar PKS Modul B" yang memasang paket WithNaskahComments
 * persis seperti petunjuk di trait: use + 'naskahComments' => naskahCommentProps('pks').
 */
class ModulBPksPageWithComments extends ReactPageLivewire
{
    use WithNaskahComments;

    protected function reactPage(): string
    {
        return 'modul-b/user/pks';
    }

    protected function reactProps(): array
    {
        return ['type' => 'pks', 'naskahComments' => $this->naskahCommentProps('pks')];
    }
}

/**
 * Paket pasang komentar ketidaksesuaian (UI-C10, US-5.4) untuk halaman MoU/PKS/IA Modul B:
 * identitas dari login, hanya komentar milik sendiri, aturan sama dengan NaskahCommentLivewire.
 */
class NaskahCommentSectionTest extends TestCase
{
    use BuatDataNaskah;
    use LoginUji;
    use RefreshDatabase;

    private int $pks;

    private int $mou;

    private string $dosen;

    private string $kaprodi;

    private string $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $mitra = $this->mitraUji('Mitra Uji');
        $this->pks = $this->naskahUji(['jenis' => 'PKS', 'judul' => 'PKS uji', 'mitra_id' => $mitra, 'tgl_mulai' => '2025-01-01']);
        $this->mou = $this->naskahUji(['jenis' => 'MoU', 'judul' => 'MoU uji', 'mitra_id' => $mitra, 'tgl_mulai' => '2025-02-01']);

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

    /** Buka halaman tiruan Modul B sebagai pengguna login. */
    private function page(?string $userId)
    {
        $this->loginAs($userId);

        return Livewire::test(ModulBPksPageWithComments::class);
    }

    /**
     * Di aplikasi, CheckAuthMiddleware mengisi request attribute `auth`. Livewire::test membuat request
     * baru tanpa middleware, jadi attribute diisi saat route cocok (pendaftar terakhir yang berlaku).
     */
    private function loginAs(?string $userId): void
    {
        Event::listen(RouteMatched::class, function (RouteMatched $event) use ($userId) {
            $event->request->attributes->set('auth', $userId === null ? null : (object) ['id' => $userId]);
        });
    }

    /** @return array<string, mixed> */
    private function props($component): array
    {
        return json_decode(html_entity_decode(Str::between($component->html(), 'data-props="', '"')), true);
    }

    public function test_props_hanya_naskah_jenis_halaman_dan_identitas_dari_login(): void
    {
        $dosen = $this->props($this->page($this->dosen))['naskahComments'];
        $this->assertTrue($dosen['ready']);
        $this->assertSame(['PKS uji'], array_column($dosen['documents'], 'title'));
        $this->assertSame('dosen@uji.test', $dosen['viewer']['email']);
        $this->assertTrue($dosen['canComment']);
        $this->assertSame(NaskahCommentService::MAX_LENGTH, $dosen['maxLength']);
        $this->assertSame(NaskahCommentService::MAX_NILAI_LENGTH, $dosen['maxNilaiLength']);
        $this->assertSame(NaskahCommentService::JENIS_OPTIONS, $dosen['jenisOptions']);
        $this->assertSame(NaskahCommentService::BAGIAN_OPTIONS, $dosen['bagianOptions']);
        $this->assertSame(NaskahCommentService::STATUS_LABELS, $dosen['statusLabels']);

        $this->assertFalse($this->props($this->page($this->adminUser))['naskahComments']['canComment']);
        $anonim = $this->props($this->page(null))['naskahComments'];
        $this->assertNull($anonim['viewer']);
        $this->assertFalse($anonim['canComment']);
    }

    public function test_tanpa_jenis_halaman_memuat_mou_pks_ia_saja(): void
    {
        $preview = Livewire::test(NaskahCommentLivewire::class, ['role' => 'user', 'title' => 'Komentar', 'actingUserId' => $this->dosen]);
        $props = $this->props($preview)['naskahComments'];

        $this->assertEqualsCanonicalizing(['PKS uji', 'MoU uji'], array_column($props['documents'], 'title'));
        $this->assertSame('dosen@uji.test', $props['viewer']['email']);
    }

    public function test_kirim_muat_ubah_hapus_oleh_pemilik(): void
    {
        $page = $this->page($this->dosen);

        $page->call('komentarKirim', $this->pks, '  Tanggal berakhir salah.  ', 'Lainnya', 'Masa berlaku')
            ->assertReturned(fn ($result) => $result['ok'] === true
                && $result['comment']['content'] === 'Tanggal berakhir salah.'
                && $result['comment']['status'] === CommentModel::STATUS_MENUNGGU
                && $result['comment']['statusLabel'] === 'Menunggu Konfirmasi'
                && $result['comment']['jenis'] === 'Lainnya'
                && $result['comment']['canEdit'] === true);

        $comment = CommentModel::sole();
        $this->assertSame($this->dosen, $comment->user_id);
        $this->assertSame(1, DB::table('notifications')->where('user_id', $this->adminUser)->where('type', NaskahCommentService::NOTIFY_NEW)->count());

        $page->call('komentarMuat', $this->pks)
            ->assertReturned(fn ($result) => $result['ok'] === true && $result['documentId'] === $this->pks
                && $result['commentable'] === true && array_column($result['comments'], 'id') === [$comment->id]);

        $page->call('komentarUbah', $comment->id, 'Tanggal berakhir 2027.', null, null)
            ->assertReturned(fn ($result) => $result['ok'] === true && $result['comment']['content'] === 'Tanggal berakhir 2027.'
                && $result['comment']['jenis'] === null);

        $page->call('komentarHapus', $comment->id)->assertReturned(['ok' => true]);
        $this->assertSame(0, CommentModel::count());
    }

    public function test_nilai_seharusnya_opsional_dan_tampil_di_notifikasi_admin(): void
    {
        $page = $this->page($this->dosen);
        $messages = fn () => DB::table('notifications')->where('user_id', $this->adminUser)->where('type', NaskahCommentService::NOTIFY_NEW)->pluck('message')->all();

        // Tanpa nilai (bentuk panggilan React saat ini) tetap berhasil.
        $page->call('komentarKirim', $this->pks, 'Nama mitra keliru', null, null)
            ->assertReturned(fn ($result) => $result['ok'] === true && $result['comment']['nilaiSeharusnya'] === null);
        $this->assertSame(['dosen@uji.test melaporkan ketidaksesuaian pada PKS "PKS uji": Nama mitra keliru'], $messages());

        $page->call('komentarKirim', $this->pks, 'Nama mitra keliru', null, 'Para pihak', '  CV Contoh  ')
            ->assertReturned(fn ($result) => $result['ok'] === true && $result['comment']['nilaiSeharusnya'] === 'CV Contoh');
        $this->assertContains('dosen@uji.test melaporkan ketidaksesuaian pada PKS "PKS uji": Nama mitra keliru (seharusnya: CV Contoh)', $messages());

        $comment = CommentModel::where('nilai_seharusnya', 'CV Contoh')->sole();
        $page->call('komentarUbah', $comment->id, 'Nama mitra keliru', null, null, '')
            ->assertReturned(fn ($result) => $result['ok'] === true && $result['comment']['nilaiSeharusnya'] === null);

        foreach ([str_repeat('a', NaskahCommentService::MAX_NILAI_LENGTH + 1), ['bukan teks']] as $invalid) {
            $page->call('komentarKirim', $this->pks, 'Isi', null, null, $invalid)
                ->assertReturned(fn ($result) => $result['ok'] === false && array_keys($result['errors']) === ['nilaiSeharusnya']);
        }
        $this->assertSame(2, CommentModel::count());
    }

    public function test_komentar_orang_lain_tidak_terlihat_dan_ditolak_403(): void
    {
        $comment = app(NaskahCommentService::class)->create($this->pks, $this->dosen, 'Milik dosen');
        $kaprodi = $this->page($this->kaprodi);

        $kaprodi->call('komentarMuat', $this->pks)->assertReturned(fn ($result) => $result['ok'] === true && $result['comments'] === []);
        $this->page(null)->call('komentarMuat', $this->pks)->assertReturned(fn ($result) => $result['comments'] === []);

        $forbidden = fn (string $message) => fn ($result) => $result['ok'] === false && $result['status'] === 403 && $result['message'] === $message;
        $kaprodi->call('komentarUbah', $comment->id, 'Diubah orang lain')->assertReturned($forbidden('Anda hanya dapat mengubah komentar milik sendiri.'));
        $kaprodi->call('komentarHapus', $comment->id)->assertReturned($forbidden('Anda hanya dapat menghapus komentar milik sendiri.'));
        $this->page($this->adminUser)->call('komentarKirim', $this->pks, 'Admin')->assertReturned($forbidden('Admin tidak dapat menambahkan komentar.'));

        $this->assertSame('Milik dosen', $comment->refresh()->content);
    }

    public function test_isian_dan_naskah_divalidasi(): void
    {
        $page = $this->page($this->dosen);
        $fails = fn (string $message) => fn ($result) => $result['ok'] === false && $result['message'] === $message && ! isset($result['status']);

        $page->call('komentarKirim', $this->pks, '   ')
            ->assertReturned(fn ($result) => $result['ok'] === false && $result['errors']['content'] === 'Komentar wajib diisi.');
        $page->call('komentarKirim', $this->pks, str_repeat('a', NaskahCommentService::MAX_LENGTH + 1))
            ->assertReturned(fn ($result) => $result['errors']['content'] === 'Komentar maksimal '.NaskahCommentService::MAX_LENGTH.' karakter.');
        $page->call('komentarKirim', $this->pks, 'Isi', 'Bukan pilihan', 'Bukan pilihan')
            ->assertReturned(fn ($result) => isset($result['errors']['jenis'], $result['errors']['bagian']));
        $this->assertJenisNaskahDitolak('MoA');   // jenis selain MoU/PKS/IA ditolak tabel naskah Modul B
        $page->call('komentarKirim', 999999, 'Isi')->assertReturned($fails('Naskah tidak ditemukan.'));
        $page->call('komentarKirim', 'bukan-angka', 'Isi')->assertReturned($fails('Naskah tidak ditemukan.'));
        $page->call('komentarUbah', 'bukan-uuid', 'Isi')->assertReturned($fails('Komentar tidak ditemukan.'));
        $this->page(null)->call('komentarKirim', $this->pks, 'Isi')->assertReturned($fails('Masuk terlebih dahulu untuk mengirim komentar.'));

        $this->assertSame(0, CommentModel::count());
    }

    public function test_komentar_terkunci_setelah_ditindaklanjuti(): void
    {
        $service = app(NaskahCommentService::class);
        $comment = $service->create($this->pks, $this->dosen, 'Akan ditindaklanjuti');
        $service->followUp($comment, $this->adminUser);
        $page = $this->page($this->dosen);

        $page->call('komentarMuat', $this->pks)->assertReturned(fn ($result) => $result['comments'][0]['statusLabel'] === 'Sudah Ditindaklanjuti'
            && $result['comments'][0]['canEdit'] === false && $result['comments'][0]['canDelete'] === false);
        $page->call('komentarUbah', $comment->id, 'Ubah')
            ->assertReturned(fn ($result) => $result['status'] === 409 && $result['message'] === 'Komentar sudah ditindaklanjuti admin dan tidak dapat diubah.');
        $page->call('komentarHapus', $comment->id)
            ->assertReturned(fn ($result) => $result['status'] === 409 && $result['message'] === 'Komentar sudah ditindaklanjuti admin dan tidak dapat dihapus.');
    }

    public function test_identitas_tidak_bisa_diganti_dari_browser(): void
    {
        $page = $this->page($this->dosen);

        try {
            $page->set('naskahCommentUserId', $this->kaprodi);
            $this->fail('naskahCommentUserId seharusnya terkunci.');
        } catch (CannotUpdateLockedPropertyException) {
            $this->addToAssertionCount(1);
        }

        // Hook mount trait bisa dipanggil dari browser, tetapi tidak menimpa identitas yang sudah ada.
        $this->loginAs($this->kaprodi);
        $page->call('mountWithNaskahComments');
        $this->assertSame($this->dosen, $page->get('naskahCommentUserId'));
    }

    /**
     * Login demo (config ksdas.demo_accounts) memakai id yang tidak ada di tabel users, sehingga panel
     * menampilkan "Komentar belum dapat dikirim.". ModulCContohSeeder mencatat akun demo ke users.
     */
    public function test_akun_login_demo_bisa_berkomentar_setelah_seeder_contoh(): void
    {
        config(['ksdas.demo_login' => true]);
        $userDemo = config('ksdas.demo_accounts.user.id');
        $adminDemo = config('ksdas.demo_accounts.admin.id');
        $this->assertFalse($this->props($this->page($userDemo))['naskahComments']['canComment']);

        $this->seed(ModulCContohSeeder::class);
        $this->seed(ModulCContohSeeder::class);
        $this->assertSame(1, DB::table('users')->where('id', $userDemo)->count());

        $page = $this->page($userDemo);
        $this->assertTrue($this->props($page)['naskahComments']['canComment']);
        $this->assertFalse($this->props($this->page($adminDemo))['naskahComments']['canComment']);

        $page->call('komentarKirim', $this->pks, 'Nama mitra keliru.', 'Nama mitra / pihak keliru', 'Judul naskah');
        $this->assertTrue($page->effects['returns'][0]['ok']);
        $this->assertTrue(DB::table('notifications')->where('user_id', $adminDemo)->where('type', NaskahCommentService::NOTIFY_NEW)->exists());
    }

    public function test_route_halaman_komentar_admin_sudah_dihapus(): void
    {
        $this->loginAdminUji();
        $this->get('/admin/komentar-naskah')->assertNotFound();
        $this->get('/komentar-naskah')->assertOk();
    }

    /**
     * Props panel komentar dari halaman utuh (bukan Livewire::test). betweenFirst: halaman utuh masih
     * berisi atribut lain setelah data-props. @return array<string, mixed>
     */
    private function pageCommentProps(TestResponse $response): array
    {
        return json_decode(html_entity_decode(Str::betweenFirst($response->getContent(), 'data-props="', '"')), true)['naskahComments'];
    }

    /**
     * Halaman daftar MoU/PKS/IA Modul B tidak lewat check.auth (Fase 1 tanpa login), jadi attribute
     * `auth` kosong. Panel komentar membaca sesi login sendiri (naskahCommentLogin), di sini login dummy.
     */
    public function test_halaman_modul_b_tanpa_check_auth_tetap_membaca_pengguna_login(): void
    {
        config([
            'ksdas.demo_login' => true,
            'ksdas.demo_accounts.uji_dosen' => ['id' => $this->dosen, 'name' => 'Dosen Uji', 'username' => 'dosen.uji', 'roles' => ['Dosen']],
        ]);

        $props = $this->pageCommentProps($this->withSession(['ksdas_demo_user' => 'uji_dosen'])->get('/pks')->assertOk());

        $this->assertSame('dosen@uji.test', $props['viewer']['email']);
        $this->assertTrue($props['canComment']);
        $this->assertSame(['PKS uji'], array_column($props['documents'], 'title'));
    }

    public function test_halaman_modul_b_tetap_terbuka_untuk_tamu_tanpa_bisa_berkomentar(): void
    {
        $props = $this->pageCommentProps($this->get('/mou')->assertOk());

        $this->assertNull($props['viewer']);
        $this->assertFalse($props['canComment']);
    }
}
