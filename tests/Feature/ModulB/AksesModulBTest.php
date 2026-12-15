<?php

namespace Tests\Feature\ModulB;

use App\Http\Middleware\RoleMiddleware;
use App\Models\HakAksesModel;
use App\Models\ModulB\Mitra;
use App\Models\ModulB\Naskah;
use App\Models\ModulB\Pengguna;
use App\Services\CrossModuleSyncService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;

/** Hak akses Modul B, pencocokan akun SDI lewat email, dan cakupan Kaprodi/Dekan. */
class AksesModulBTest extends ModulBTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        DB::table('users')->delete();
        session()->flush();
        config(['sdi.api_users_url' => 'https://users.test/api/v1']);
    }

    protected function tearDown(): void
    {
        DB::statement('TRUNCATE TABLE naskah, audit_logs, pengguna RESTART IDENTITY CASCADE');
        DB::table('users')->delete();
        parent::tearDown();
    }

    private function daftarkan(string $peran, ?string $scope, string $email, string $akses = ''): HakAksesModel
    {
        // Sama dengan HakAksesController::store: username = email.
        $record = HakAksesModel::create([
            'username' => $email, 'name' => 'Uji', 'email' => $email, 'akses' => $akses, 'peran' => $peran,
            'scope' => $scope, 'cakupan' => 'Cakupan', 'is_active' => true, 'is_master_admin' => false,
        ]);
        app(CrossModuleSyncService::class)->syncHakAkses($record);

        return $record->fresh();
    }

    /** Sesi login SDI dengan username tanpa domain, seperti akun dosen. */
    private function loginSdi(string $username): string
    {
        $id = (string) Str::uuid();
        Http::fake(['users.test/api/v1/users/me' => Http::response(['status' => 'success', 'data' => ['user' => [
            'id' => $id, 'username' => $username, 'name' => 'Nama SDI', 'email' => "{$username}@del.ac.id", 'roles' => ['Dosen'],
        ]]])]);
        $this->withSession(['auth_token' => 'token-sdi']);

        return $id;
    }

    /** $tingkat: prodi | fakultas (unit tanpa prodi) | institusi (tanpa unit). */
    private function naskah(string $jenis, string $prodiKode, string $tingkat = 'prodi'): Naskah
    {
        $prodi = DB::table('modul_b_prodi')->where('kode', $prodiKode)->first();
        $induk = $jenis === 'IA' ? $this->naskah('PKS', $prodiKode)->id : null;
        $naskah = Naskah::create([
            'jenis' => $jenis, 'induk_id' => $induk, 'mitra_id' => Mitra::firstOrFail()->id, 'nomor_dokumen' => "{$jenis}-{$prodiKode}",
            'judul' => "{$jenis} {$prodiKode}", 'tgl_mulai' => now()->toDateString(), 'tgl_berakhir' => now()->addYear()->toDateString(),
            'tingkat' => $tingkat === 'institusi' ? 'Institusi' : 'Unit', 'berkas_pdf_path' => "modul-b/{$jenis}-{$prodiKode}.pdf", 'status' => 'Draft',
            'dibuat_oleh' => Pengguna::firstOrFail()->id,
        ]);
        if ($tingkat !== 'institusi') {
            DB::table('naskah_unit')->insert(['naskah_id' => $naskah->id, 'fakultas_id' => $prodi->fakultas_id, 'prodi_id' => $tingkat === 'prodi' ? $prodi->id : null]);
        }
        DB::table('naskah_tridharma')->insert(['naskah_id' => $naskah->id, 'tridharma' => 'Pendidikan']);
        $naskah->update(['status' => 'Aktif']);
        Storage::disk('local')->put($naskah->berkas_pdf_path, '%PDF-uji');

        return $naskah->refresh();
    }

    /** @return array<string, mixed> */
    private function props(string $url): array
    {
        $html = $this->get($url)->assertOk()->getContent();

        return json_decode(html_entity_decode(Str::betweenFirst($html, 'data-props="', '"')), true);
    }

    public function test_tamu_ditolak_di_semua_halaman_dan_api(): void
    {
        foreach (['/admin/mou', '/admin/mou/catat', '/admin/pks/impor', '/admin/ia', '/mou', '/pks', '/ia'] as $url) {
            $this->get($url)->assertRedirect(route('auth.login'));
        }
        $routes = collect(app('router')->getRoutes()->getRoutes())->filter(fn ($r) => str_starts_with($r->uri(), 'api/modul-b'));
        $this->assertGreaterThan(20, $routes->count());
        foreach ($routes as $route) {
            $url = '/'.preg_replace('/\{\w+\}/', '1', $route->uri());
            $this->json($route->methods()[0], $url)->assertUnauthorized()->assertJsonPath('success', false);
            $this->call($route->methods()[0], $url)->assertUnauthorized();
        }
    }

    public function test_pengguna_biasa_tidak_bisa_mengelola(): void
    {
        $this->loginSdi('dosen.uji');

        $this->get('/mou')->assertOk();
        $this->get('/admin/mou')->assertRedirect(route('user.dashboard'));
        $this->get('/admin/mou/catat')->assertRedirect(route('user.dashboard'));
        $this->getJson('/api/modul-b/naskah')->assertForbidden();
        $this->postJson('/api/modul-b/mitra', ['nama' => 'PT Uji'])->assertForbidden();
        $this->deleteJson('/api/modul-b/naskah/1')->assertForbidden();
        $this->assertDatabaseMissing('mitra', ['nama' => 'PT Uji']);
    }

    public function test_akun_terdaftar_dicocokkan_lewat_email_saat_login_pertama(): void
    {
        $akun = $this->daftarkan('admin', null, 'ranty.siahaan@del.ac.id', 'Kerjasama.Admin');
        $sdiId = $this->loginSdi('ranty.siahaan');

        $this->get('/admin/mou')->assertOk();
        $this->get('/admin/mou')->assertOk(); // login berikutnya cocok lewat ID SDI

        $akun->refresh();
        $this->assertSame(1, HakAksesModel::count());
        $this->assertSame($sdiId, $akun->sso_user_id);
        $this->assertSame('ranty.siahaan', $akun->username);
        $this->assertSame('admin', $akun->peran);
    }

    public function test_email_sama_tidak_mengambil_alih_akun_yang_sudah_tertaut(): void
    {
        $akun = $this->daftarkan('admin', null, 'ranty.siahaan@del.ac.id', 'Kerjasama.Admin');
        $akun->update(['sso_user_id' => $lama = (string) Str::uuid(), 'username' => 'lain']);
        $this->loginSdi('ranty.siahaan');

        $this->get('/admin/mou')->assertRedirect(route('user.dashboard'));
        $this->assertSame($lama, $akun->fresh()->sso_user_id);
        $this->assertSame(2, HakAksesModel::count());
    }

    /** @return array<string, array{string, string, string}> */
    public static function cakupan(): array
    {
        $kaprodi = ['informatika' => 'S1-IF', 'sistem-informasi' => 'S1-SI', 'teknik-elektro' => 'S1-TE', 'manajemen-rekayasa' => 'S1-MR',
            'teknik-metalurgi' => 'S1-TM', 'teknologi-informasi' => 'D3-TI', 'teknologi-komputer' => 'D3-TK', 'trpl' => 'S-TRPL',
            'teknik-bioproses' => 'S1-TB', 'bioteknologi' => 'S1-BT'];
        $dekan = ['fite' => 'Fakultas Informatika dan Teknik Elektro', 'fti' => 'Fakultas Teknologi Industri', 'fb' => 'Fakultas Bioteknologi', 'fv' => 'Fakultas Vokasi'];
        $cases = [];
        foreach ($kaprodi as $scope => $unit) {
            $cases["kaprodi {$scope}"] = ['kaprodi', $scope, $unit];
        }
        foreach ($dekan as $scope => $unit) {
            $cases["dekan {$scope}"] = ['dekan', $scope, $unit];
        }

        return $cases;
    }

    #[DataProvider('cakupan')]
    public function test_cakupan_menu_hak_akses_terhubung_ke_unit(string $peran, string $scope, string $unit): void
    {
        $akun = $this->daftarkan($peran, $scope, 'uji@del.ac.id');

        $this->assertSame($unit, $peran === 'kaprodi'
            ? DB::table('prodi')->where('id', $akun->prodi_id)->value('kode')
            : DB::table('faculties')->where('id', $akun->faculty_id)->value('name'));
    }

    public function test_daftar_dan_unduhan_mengikuti_akun_bukan_alamat(): void
    {
        $if = $this->naskah('PKS', 'S1-IF');
        $si = $this->naskah('PKS', 'S1-SI');
        $mr = $this->naskah('PKS', 'S1-MR');
        $mou = $this->naskah('MoU', 'S1-IF');
        $this->daftarkan('kaprodi', 'informatika', 'kaprodi.if@del.ac.id');
        $this->loginSdi('kaprodi.if');

        $props = $this->props('/pks?peran=rektor');
        $this->assertSame('Kaprodi · S1 Informatika', $props['viewer']['subtitle']);
        $this->assertSame('Nama SDI', $props['viewer']['user']['name']);
        $unduh = array_column($props['items'], 'canDownload', 'dbId');
        $this->assertSame([true, false, false], [$unduh[$if->id], $unduh[$si->id], $unduh[$mr->id]]);

        $this->get("/api/modul-b/naskah/{$if->id}/unduh-pdf")->assertOk();
        $this->get("/api/modul-b/naskah/{$si->id}/unduh-pdf")->assertForbidden();
        $this->get("/api/modul-b/naskah/{$mou->id}/unduh-pdf")->assertOk();
        $this->get("/documents/{$si->id}/download/pdf")->assertForbidden();
    }

    /** @return array<string, array{string, ?string, list<string>}> */
    public static function pembacaDokumen(): array
    {
        $semua = ['prodi IF', 'prodi SI', 'fakultas FITE', 'fakultas FTI', 'institusi'];

        return [
            'pegawai' => ['pegawai', null, []],
            'wakil rektor' => ['pejabat', 'wr-1', []],
            'rektor' => ['pejabat', 'rektor', $semua],
            'kaprodi IF' => ['kaprodi', 'informatika', ['prodi IF']],
            'dekan FITE' => ['dekan', 'fite', ['fakultas FITE']],
        ];
    }

    /** Aturan final: MoU untuk semua; PKS/IA prodi = Kaprodi & Rektor; PKS/IA fakultas = Dekan & Rektor; data untuk semua. */
    #[DataProvider('pembacaDokumen')]
    public function test_aturan_dokumen_dan_data(string $peran, ?string $scope, array $boleh): void
    {
        $mou = $this->naskah('MoU', 'S1-IF');
        $draf = Naskah::create(['jenis' => 'MoU', 'judul' => 'Draf', 'status' => 'Draft', 'berkas_pdf_path' => $mou->berkas_pdf_path,
            'dibuat_oleh' => Pengguna::firstOrFail()->id]);
        $terbatas = [];
        foreach (['PKS', 'IA'] as $jenis) {
            $terbatas[$jenis] = [
                'prodi IF' => $this->naskah($jenis, 'S1-IF'),
                'prodi SI' => $this->naskah($jenis, 'S1-SI'),
                'fakultas FITE' => $this->naskah($jenis, 'S1-IF', 'fakultas'),
                'fakultas FTI' => $this->naskah($jenis, 'S1-MR', 'fakultas'),
                'institusi' => $this->naskah($jenis, 'S1-IF', 'institusi'),
            ];
        }
        $this->daftarkan($peran, $scope, 'uji@del.ac.id');
        $this->loginSdi('uji');

        $urls = ['/api/modul-b/naskah/%d/unduh-pdf', '/documents/%d/download/pdf'];
        foreach ($urls as $url) {
            $this->get(sprintf($url, $mou->id))->assertOk();
            $this->get(sprintf($url, $draf->id))->assertForbidden();
        }
        $this->get("/documents/{$draf->id}/download/excel")->assertForbidden();

        foreach ($terbatas as $jenis => $daftar) {
            $props = $this->props('/'.strtolower($jenis));
            $items = collect($props['items'])->keyBy('dbId');
            foreach ($daftar as $nama => $naskah) {
                $izin = in_array($nama, $boleh, true);
                foreach ($urls as $url) {
                    $this->assertSame($izin ? 200 : 403, $this->get(sprintf($url, $naskah->id))->getStatusCode(), "{$jenis} {$nama} {$url}");
                }
                // Datanya selalu terlihat & bisa diunduh; info berkas hanya dikirim bila dokumennya boleh dilihat.
                $item = $items[$naskah->id];
                $this->assertSame([true, $izin], [$item['hasPdf'], $item['canDownload']], "{$jenis} {$nama}");
                $this->assertSame($izin, $props['details'][$item['id']]['pdf'] !== null, "{$jenis} {$nama}");
                $this->get("/documents/{$naskah->id}/download/excel")->assertOk();
            }
        }
        // Ekspor dari daftar (id= naskah yang tampil) terbuka untuk semua pengguna login (keputusan PM 14/12, audit N14);
        // ekspor halaman Analisis (tanpa id=) dibatasi prodi, jadi pegawai tanpa prodi ditolak.
        $tampil = implode(',', array_column($this->props('/pks')['items'], 'dbId'));
        $this->get("/modul-c/ekspor/naskah?jenis=PKS&id={$tampil}")->assertOk();
        $this->get('/modul-c/ekspor/naskah?jenis=PKS')->assertStatus($peran === 'pegawai' ? 403 : 200);
    }

    public function test_kaprodi_nonaktif_kehilangan_hak_unduh(): void
    {
        $pks = $this->naskah('PKS', 'S1-IF');
        $this->daftarkan('kaprodi', 'informatika', 'uji@del.ac.id')->update(['is_active' => false]);
        $this->loginSdi('uji');

        $this->get("/api/modul-b/naskah/{$pks->id}/unduh-pdf")->assertForbidden();
    }

    /**
     * Temuan SQA 15/12 (BUG baru, Minor): penolakan role:admin di API Modul B memakai format respons Modul B
     * {success, message, data, meta}, sama dengan 401 dan galat lain, bukan {ok, status, message}.
     */
    public function test_format_403_api_modul_b_sama_dengan_respons_lain(): void
    {
        $this->loginSdi('dosen.uji');

        $routes = collect(app('router')->getRoutes()->getRoutes())->filter(
            fn ($r) => str_starts_with($r->uri(), 'api/modul-b') && in_array('role:admin', $r->gatherMiddleware(), true)
        );
        $this->assertGreaterThanOrEqual(20, $routes->count());
        foreach ($routes as $route) {
            $url = '/'.preg_replace('/\{\w+\}/', '1', $route->uri());
            foreach ([$this->json($route->methods()[0], $url), $this->call($route->methods()[0], $url)] as $res) {
                $res->assertForbidden()
                    ->assertExactJson([
                        'success' => false,
                        'message' => RoleMiddleware::MESSAGE,
                        'data' => null,
                        'meta' => [],
                    ]);
            }
        }
    }
}
