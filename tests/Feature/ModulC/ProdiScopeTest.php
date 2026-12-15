<?php

namespace Tests\Feature\ModulC;

use App\Services\ModulC\LoginUser;
use App\Services\ModulC\ModulCAccess;
use App\Services\ModulC\NaskahCommentService;
use App\Services\ModulC\ProdiScope;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\ModulC\Concerns\LoginUji;
use Tests\TestCase;

/**
 * H7: hanya admin & wr yang tidak dibatasi prodi. Akun yang tidak dikenal tidak menerima data apa pun.
 */
class ProdiScopeTest extends TestCase
{
    use LoginUji;
    use RefreshDatabase;

    private function user(?string $role): string
    {
        $id = (string) Str::uuid();
        if ($role !== null) {
            DB::table('roles')->insertOrIgnore(['name' => $role]);
        }
        DB::table('users')->insert(['id' => $id, 'email' => "{$id}@uji.test", 'password_hash' => 'x', 'is_active' => true,
            'role_id' => $role !== null ? DB::table('roles')->where('name', $role)->value('id') : null]);

        return $id;
    }

    public function test_admin_dan_wr_tidak_dibatasi(): void
    {
        $scope = app(ProdiScope::class);
        foreach ([null, $this->user('admin'), $this->user('wr')] as $id) {
            $this->assertNull($scope->allowedProgramIds($id));
            $this->assertNull($scope->message($id));
        }
    }

    public function test_akun_tidak_dikenal_tidak_menerima_data(): void
    {
        $scope = app(ProdiScope::class);
        $ids = [
            'tidak ada di tabel users' => (string) Str::uuid(),
            'tanpa peran' => $this->user(null),
            'peran tidak dikenal' => $this->user('tamu'),
            'dosen (akun tanpa jabatan)' => $this->user('dosen'),
            'id bukan UUID' => '12345',
            'tanpa id' => '',
        ];
        foreach ($ids as $case => $id) {
            $this->assertSame([], $scope->allowedProgramIds($id), $case);
            $this->assertSame(ProdiScope::UNKNOWN_MESSAGE, $scope->message($id), $case);
        }
    }

    public function test_akun_dinonaktifkan_tidak_menerima_data_apa_pun_perannya(): void
    {
        DB::table('faculties')->insert(['id' => $faculty = (string) Str::uuid(), 'name' => 'FITE']);
        DB::table('prodi')->insert(['id' => $prodi = (string) Str::uuid(), 'faculty_id' => $faculty, 'name' => 'S1 Informatika', 'kode' => 'S1-IF']);
        $access = app(ModulCAccess::class);

        foreach (['admin', 'wr', 'dekan', 'kaprodi'] as $role) {
            $id = $this->user($role);
            DB::table('users')->where('id', $id)->update(['prodi_id' => $prodi, 'faculty_id' => $faculty]);
            $this->assertNotSame([], (new ProdiScope)->allowedProgramIds($id), "{$role} aktif");

            DB::table('users')->where('id', $id)->update(['is_active' => false]);
            $this->assertSame([], (new ProdiScope)->allowedProgramIds($id), $role);
            $this->assertSame(ProdiScope::INACTIVE_MESSAGE, (new ProdiScope)->message($id), $role);
            // Juga ditolak bila route-nya halaman admin.
            $this->assertFalse($access->canViewCapaian($id, 'admin') || $access->canGenerateDikti($id, 'admin'), $role);
            $this->assertNull(app(NaskahCommentService::class)->user($id), $role);

            // Login SSO akun nonaktif: roles & akses dikosongkan Modul A, id tetap ada.
            $this->loginUji($id);
            foreach (['/analisis', '/spmi-ami', '/analisis/laporan-dikti'] as $url) {
                $props = json_decode(html_entity_decode(Str::betweenFirst($this->get($url)->assertOk()->getContent(), 'data-props="', '"')), true);
                $this->assertSame(ProdiScope::INACTIVE_MESSAGE, $props['message'], "{$role} {$url}");
            }
            $this->get('/modul-c/ekspor/naskah')->assertForbidden();
            // Ekspor dari daftar MoU/PKS/IA (id=, tidak lewat ProdiScope) juga ditolak, GET maupun POST (audit N27).
            $this->get('/modul-c/ekspor/naskah?id=1')->assertForbidden();
            $this->post('/modul-c/ekspor/naskah', ['id' => '1'])->assertForbidden();
            $this->get('/modul-c/ekspor/ami')->assertForbidden();
        }
        $this->assertSame(0, DB::table('export_logs')->count(), 'ekspor yang ditolak tidak dicatat sebagai ekspor');
    }

    public function test_login_tanpa_id_bukan_admin(): void
    {
        $login = function (array $auth) {
            $request = new Request;
            $request->attributes->set('auth', (object) $auth);

            return LoginUser::from($request)->scopeUserId();
        };

        $this->assertSame('', $login(['roles' => ['Dosen']]));
        $this->assertNull($login(['roles' => ['Admin']]));
        $this->assertSame('', LoginUser::from(new Request)->scopeUserId());
    }

    public static function halaman(): array
    {
        return [['/analisis'], ['/spmi-ami'], ['/analisis/laporan-dikti']];
    }

    #[DataProvider('halaman')]
    public function test_halaman_user_menampilkan_pesan_untuk_akun_tidak_dikenal(string $url): void
    {
        DB::table('faculties')->insert(['id' => $faculty = (string) Str::uuid(), 'name' => 'FITE']);
        DB::table('prodi')->insert(['id' => (string) Str::uuid(), 'faculty_id' => $faculty, 'name' => 'S1 Informatika', 'kode' => 'S1-IF']);
        $props = fn () => json_decode(html_entity_decode(Str::betweenFirst($this->get($url)->assertOk()->getContent(), 'data-props="', '"')), true);

        foreach ([(string) Str::uuid(), ''] as $id) {
            $this->loginUji($id, ['Dosen']);
            $this->assertSame(ProdiScope::UNKNOWN_MESSAGE, $props()['message'], "{$url} id={$id}");
            $this->get('/modul-c/ekspor/naskah')->assertForbidden();
        }

        $this->loginUji('12345', ['Dosen']);
        $this->get('/modul-c/ekspor/naskah')->assertForbidden();

        // Admin di halaman user tetap tidak dibatasi walau tidak tercatat di tabel users (mis. akun demo admin).
        $this->loginAdminUji();
        $this->assertNotSame(ProdiScope::UNKNOWN_MESSAGE, $props()['message']);
        $this->get('/modul-c/ekspor/naskah')->assertOk();
    }
}
