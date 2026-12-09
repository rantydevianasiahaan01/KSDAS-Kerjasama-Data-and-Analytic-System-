<?php

namespace Tests\Feature\ModulC;

use App\Http\Controllers\ModulC\NaskahCommentController;
use App\Http\Middleware\CheckAuthMiddleware;
use App\Models\CommentModel;
use App\Services\ModulC\NaskahCommentService;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Tests\Feature\ModulC\Concerns\BuatDataNaskah;
use Tests\TestCase;

/**
 * Pengganti CheckAuthMiddleware di tes (yang asli memanggil API SSO): mengisi attribute `auth`
 * dari $auth, atau mengalihkan ke halaman login bila belum login, sama seperti middleware asli.
 */
class FakeCheckAuthMiddleware
{
    public static ?object $auth = null;

    public function handle(Request $request, Closure $next): Response
    {
        if (self::$auth === null) {
            return redirect()->route('auth.login');
        }

        $request->attributes->set('auth', self::$auth);

        return $next($request);
    }
}

/**
 * US-5.4: admin menindaklanjuti komentar dari lonceng notifikasi
 * (PATCH /modul-c/komentar/{id}/tindaklanjuti). Wajib login (grup check.auth);
 * identitas hanya dari pengguna login, ?sebagai= diabaikan.
 */
class NaskahCommentFollowUpEndpointTest extends TestCase
{
    use BuatDataNaskah;
    use RefreshDatabase;

    private string $dosen;

    private string $adminUser;

    private string $adminKedua;

    private CommentModel $comment;

    protected function setUp(): void
    {
        parent::setUp();

        FakeCheckAuthMiddleware::$auth = null;
        $this->app->instance(CheckAuthMiddleware::class, new FakeCheckAuthMiddleware);

        $naskah = $this->naskahUji(['jenis' => 'PKS', 'judul' => 'PKS uji', 'tgl_mulai' => '2025-01-01']);
        $this->dosen = $this->user('dosen@uji.test', 'dosen');
        $this->adminUser = $this->user('admin@uji.test', 'admin');
        $this->adminKedua = $this->user('admin2@uji.test', 'admin');

        $this->comment = app(NaskahCommentService::class)->create($naskah, $this->dosen, 'Nama mitra keliru.');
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

    /** Login sebagai pengguna di tabel users (peran dari tabel roles); null = belum login. */
    private function loginAs(?string $userId, array $roles = []): void
    {
        FakeCheckAuthMiddleware::$auth = $userId === null ? null : (object) ['id' => $userId, 'roles' => $roles];
    }

    private function url(?string $commentId = null, ?string $sebagai = null): string
    {
        return route('modul-c.komentar.tindaklanjuti', array_filter([
            'commentId' => $commentId ?? $this->comment->id,
            'sebagai' => $sebagai,
        ]));
    }

    private function unreadAdminNotifications(): int
    {
        return DB::table('notifications')
            ->where('comment_id', $this->comment->id)
            ->where('type', NaskahCommentService::NOTIFY_NEW)
            ->where('is_read', false)
            ->count();
    }

    public function test_admin_menindaklanjuti_dari_lonceng(): void
    {
        $this->assertSame(2, $this->unreadAdminNotifications());

        $this->loginAs($this->adminUser);
        $this->patchJson($this->url())
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'changed' => true,
                'comment' => ['id' => $this->comment->id, 'status' => 'DITINDAKLANJUTI', 'statusLabel' => 'Sudah Ditindaklanjuti', 'canFollowUp' => false],
            ]);

        $comment = $this->comment->refresh();
        $this->assertSame(CommentModel::STATUS_DITINDAKLANJUTI, $comment->status);
        $this->assertSame($this->adminUser, $comment->ditindaklanjuti_oleh);
        // Notifikasi komentar ini di SEMUA admin ditandai terbaca.
        $this->assertSame(0, $this->unreadAdminNotifications());
        // Pelapor mendapat notifikasi "sudah ditindaklanjuti".
        $this->assertSame(1, DB::table('notifications')
            ->where('user_id', $this->dosen)->where('type', NaskahCommentService::NOTIFY_FOLLOWED_UP)
            ->where('comment_id', $this->comment->id)->count());
    }

    public function test_menekan_ulang_tetap_berhasil_tanpa_notifikasi_ganda(): void
    {
        $this->loginAs($this->adminUser);
        $this->patchJson($this->url())->assertOk();
        // Admin kedua masih punya notifikasi lama yang belum terbaca (mis. dibuat ulang oleh sinkronisasi).
        DB::table('notifications')->where('user_id', $this->adminKedua)->update(['is_read' => false]);

        $this->loginAs($this->adminKedua);
        $this->patchJson($this->url())
            ->assertOk()
            ->assertJson(['ok' => true, 'changed' => false, 'comment' => ['status' => 'DITINDAKLANJUTI']]);

        $this->assertSame($this->adminUser, $this->comment->refresh()->ditindaklanjuti_oleh);
        $this->assertSame(0, $this->unreadAdminNotifications());
        $this->assertSame(1, DB::table('notifications')->where('user_id', $this->dosen)->count());
        // Hanya notifikasi admin yang ditutup; notifikasi pelapor tetap belum terbaca.
        $this->assertFalse((bool) DB::table('notifications')->where('user_id', $this->dosen)->value('is_read'));
    }

    public function test_bukan_admin_ditolak_403_dan_sebagai_diabaikan(): void
    {
        $this->loginAs($this->dosen);
        $this->patchJson($this->url())
            ->assertForbidden()
            ->assertExactJson(['ok' => false, 'message' => NaskahCommentController::FORBIDDEN]);
        // ?sebagai= admin tidak mengubah identitas pengguna login.
        $this->patchJson($this->url(sebagai: $this->adminUser))->assertForbidden();

        // Pengguna login yang tidak ada di tabel users dan tidak berperan Admin juga ditolak.
        $this->loginAs((string) Str::uuid(), ['Dosen']);
        $this->patchJson($this->url())->assertForbidden();

        $this->assertSame(CommentModel::STATUS_MENUNGGU, $this->comment->refresh()->status);
        $this->assertSame(2, $this->unreadAdminNotifications());
    }

    public function test_belum_login_dialihkan_ke_login_dan_komentar_tidak_berubah(): void
    {
        $this->patchJson($this->url())->assertRedirect(route('auth.login'));
        $this->patchJson($this->url(sebagai: $this->adminUser))->assertRedirect(route('auth.login'));

        // Lapisan kedua: tanpa attribute auth, controller tetap menolak (tidak dianggap admin).
        $response = app(NaskahCommentController::class)->followUp(
            Request::create($this->url(sebagai: $this->adminUser), 'PATCH'),
            $this->comment->id,
            app(NaskahCommentService::class),
        );
        $this->assertSame(403, $response->getStatusCode());

        $this->assertSame(CommentModel::STATUS_MENUNGGU, $this->comment->refresh()->status);
        $this->assertSame(2, $this->unreadAdminNotifications());
    }

    public function test_komentar_tidak_ada_404(): void
    {
        $this->loginAs($this->adminUser);
        $this->patchJson($this->url((string) Str::uuid()))
            ->assertNotFound()
            ->assertJson(['ok' => false, 'message' => 'Komentar tidak ditemukan.']);
        $this->patchJson($this->url('bukan-uuid'))->assertNotFound();
    }

    public function test_hanya_menerima_patch(): void
    {
        $this->loginAs($this->adminUser);
        $this->getJson($this->url())->assertStatus(405);
        $this->assertSame(CommentModel::STATUS_MENUNGGU, $this->comment->refresh()->status);
    }

    public function test_memakai_pengguna_login_modul_a(): void
    {
        $call = function (object $auth): JsonResponse {
            $request = Request::create($this->url(sebagai: $this->adminUser), 'PATCH');
            $request->attributes->set('auth', $auth);

            return app(NaskahCommentController::class)->followUp($request, $this->comment->id, app(NaskahCommentService::class));
        };

        // Login sebagai dosen: ?sebagai= admin diabaikan.
        $this->assertSame(403, $call((object) ['id' => $this->dosen, 'roles' => ['Dosen']])->getStatusCode());
        $this->assertSame(CommentModel::STATUS_MENUNGGU, $this->comment->refresh()->status);

        // Admin menurut Modul A (roles berisi "Admin") walau perannya belum ada di tabel users.
        $response = $call((object) ['id' => $this->adminKedua, 'roles' => ['Admin']]);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame($this->adminKedua, $this->comment->refresh()->ditindaklanjuti_oleh);
    }

    public function test_master_admin_modul_a_tanpa_akun_users_tetap_bisa(): void
    {
        FakeCheckAuthMiddleware::$auth = (object) ['id' => (string) Str::uuid(), 'roles' => ['Admin'], 'is_master_admin' => true];

        $this->patchJson($this->url())->assertOk()->assertJson(['ok' => true, 'changed' => true]);

        // Id di luar tabel users tidak dicatat (kolom ditindaklanjuti_oleh ber-FK ke users).
        $this->assertNull($this->comment->refresh()->ditindaklanjuti_oleh);
        $this->assertSame(CommentModel::STATUS_DITINDAKLANJUTI, $this->comment->status);
    }
}
