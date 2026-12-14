<?php

namespace Tests\Feature\ModulC;

use App\Livewire\Ksdas\ModulC\AmiAnalysisLivewire;
use App\Livewire\Ksdas\ModulC\AnalysisLivewire;
use App\Livewire\Ksdas\ModulC\AnalyticsDashboardLivewire;
use App\Livewire\Ksdas\ModulC\BenefitEvidenceLivewire;
use App\Models\BenefitModel;
use App\Services\ModulC\AmiCalculationService;
use App\Services\ModulC\BenefitEvidenceService;
use App\Services\ModulC\DiktiReportGenerator;
use App\Services\ModulC\ModulCAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Feature\ModulC\Concerns\BuatDataNaskah;
use Tests\Feature\ModulC\Concerns\LoginUji;
use Tests\TestCase;

/**
 * Integration test tambahan QA Sprint 5 (S5-08), melengkapi test developer.
 * Fokus pada celah yang belum diuji: batas tanggal, peran dari database, nilai 0 vs "-",
 * matriks hak akses bukti kegiatan, naskah tanpa batas waktu, dan log per unduhan.
 *
 *   IT5-01 : US-1.1, US-2.12  alur klik "Lihat Detail" chart AMI Beranda -> halaman Analisis per peran
 *   IT5-02 : US-3.2           hitung manual 6 indikator AMI & MoU unik, termasuk batas awal/akhir TS
 *   IT5-03 : US-3.1           carry-over: naskah multi-tahun, tanpa batas, kedaluwarsa, berakhir tepat di awal TS
 *   IT5-04 : US-3.3           tren antar tahun: tahun tanpa data = null (tampil "-"), tahun dihitung tanpa naskah = 0
 *   IT5-05 : US-2.15, US-3.6  matriks hak bukti kegiatan (Admin vs User x MoU/PKS/IA)
 *   IT5-06 : US-3.5, US-3.6   RBAC capaian AMI mengikuti peran di tabel users, bukan route
 *   IT5-07 : US-2.14, US-2.13 Laporan Dikti: naskah tanpa batas lengkap, isian kosong ditandai, setiap unduhan tercatat
 *
 * Tahun akademik uji: 2023/2024, 2024/2025, 2025/2026 (TS berjalan, 2025-08-01 s.d. 2026-07-31).
 */
class QaSprint5IntegrationTest extends TestCase
{
    use BuatDataNaskah;
    use LoginUji;
    use RefreshDatabase;

    private string $fite;

    private string $if;

    private string $si;

    private string $mr;

    private int $y2324;

    private int $y2425;

    private int $y2526;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-06-15');   // di dalam 2025/2026
        $this->kosongkanTahunAkademik();

        $this->fite = $this->faculty('FITE');
        $this->if = $this->prodi('S1-IF', 'S1 Informatika', $this->fite);
        $this->si = $this->prodi('S1-SI', 'S1 Sistem Informasi', $this->fite);
        $this->mr = $this->prodi('S1-MR', 'S1 Manajemen Rekayasa', $this->faculty('FTI'));

        $this->y2324 = $this->year('2023/2024', '2023-08-01', '2024-07-31');
        $this->y2425 = $this->year('2024/2025', '2024-08-01', '2025-07-31');
        $this->y2526 = $this->year('2025/2026', '2025-08-01', '2026-07-31');
    }

    // ================================================================ helper

    private function faculty(string $name): string
    {
        $id = (string) Str::uuid();
        DB::table('faculties')->insert(['id' => $id, 'name' => $name]);

        return $id;
    }

    private function prodi(string $kode, string $name, string $faculty): string
    {
        $id = (string) Str::uuid();
        DB::table('prodi')->insert(['id' => $id, 'faculty_id' => $faculty, 'name' => $name, 'kode' => $kode]);

        return $id;
    }

    private function year(string $name, string $start, string $end): int
    {
        return DB::table('academic_years')->insertGetId(['name' => $name, 'start_date' => $start, 'end_date' => $end]);
    }

    private function user(string $role, ?string $prodi = null, ?string $faculty = null): string
    {
        $id = (string) Str::uuid();
        DB::table('users')->insert(['id' => $id, 'email' => "{$role}-{$id}@uji.test", 'password_hash' => 'x', 'is_active' => true,
            'role_id' => DB::table('roles')->where('name', $role)->value('id'), 'prodi_id' => $prodi, 'faculty_id' => $faculty]);

        return $id;
    }

    /**
     * @param  list<string>  $prodi
     * @param  array<string, mixed>  $kolom  kolom naskah tambahan (induk_id, status, is_tanpa_batas_waktu, ...)
     */
    private function naskah(string $jenis, string $judul, ?int $mitra, string $mulai, ?string $berakhir, array $prodi, array $kolom = []): int
    {
        $id = $this->naskahUji(['jenis' => $jenis, 'judul' => $judul, 'mitra_id' => $mitra, 'tgl_mulai' => $mulai, 'tgl_berakhir' => $berakhir, ...$kolom]);
        foreach ($prodi as $prodiId) {
            DB::table('naskah_prodi')->insert(['naskah_id' => $id, 'prodi_id' => $prodiId]);
        }

        return $id;
    }

    private function hitung(int $yearId): array
    {
        return app(AmiCalculationService::class)->calculate($yearId);
    }

    private function entity(array $result, string $kode): array
    {
        return collect($result['entities'])->firstWhere('kode', $kode);
    }

    private function amiPage(?string $userId = null, string $role = 'admin')
    {
        return Livewire::test(AmiAnalysisLivewire::class, ['role' => $role, 'title' => 'Analisis SPMI & AMI', 'actingUserId' => $userId]);
    }

    private function props($component): array
    {
        return json_decode(html_entity_decode(Str::betweenFirst($component->html(), 'data-props="', '"')), true);
    }

    private function pageProps(string $url): array
    {
        $html = $this->get($url)->assertOk()->getContent();

        return json_decode(html_entity_decode(Str::betweenFirst($html, 'data-props="', '"')), true);
    }

    private function invoke($component, string $method, ...$args): array
    {
        return $component->call($method, ...$args)->effects['returns'][0];
    }

    // ================================================================ US-1.1, US-2.12

    /**
     * IT5-01: alamat "Lihat Detail" yang dibuat Beranda benar-benar membuka halaman Analisis
     * dengan prodi yang sesuai peran (alur ujung ke ujung, bukan alamat yang disusun manual).
     */
    public function test_it5_01_lihat_detail_beranda_sampai_analisis_per_peran(): void
    {
        $mitra = $this->mitraUji('PT A', 'Nasional');
        $this->naskah('MoU', 'MoU IF', $mitra, '2025-09-01', '2027-09-01', [$this->if]);
        $this->naskah('MoU', 'MoU SI', $mitra, '2025-09-01', '2027-09-01', [$this->si]);
        $this->naskah('MoU', 'MoU MR', $mitra, '2025-09-01', '2027-09-01', [$this->mr]);
        $this->hitung($this->y2526);

        $kaprodi = $this->user('kaprodi', prodi: $this->if);
        $dosen = $this->user('dosen', prodi: $this->si);

        // Admin: klik "Lihat Detail" pada batang prodi SI -> Analisis dengan SI tercentang, tidak terkunci.
        $admin = $this->props(Livewire::test(AnalyticsDashboardLivewire::class, ['role' => 'admin', 'title' => 'Beranda']))['ami'];
        $siUrl = collect($admin['byProdi'])->firstWhere('prodiId', $this->si)['detailUrl'];
        $this->loginAdminUji();
        $page = $this->pageProps($siUrl);
        $this->assertSame([$this->si], $page['defaultProgramIds']);
        $this->assertSame([], $page['lockedProgramIds']);

        // Kaprodi IF: tautan Beranda membuka Analisis IF yang terkunci.
        $kaprodiUrl = $this->props(Livewire::test(AnalyticsDashboardLivewire::class, ['role' => 'user', 'title' => 'Beranda', 'actingUserId' => $kaprodi]))['ami']['detailUrl'];
        $this->loginUji($kaprodi);
        $page = $this->pageProps($kaprodiUrl);
        $this->assertSame([$this->if], $page['defaultProgramIds']);
        $this->assertSame([$this->if], $page['lockedProgramIds']);
        $this->assertArrayNotHasKey('documents', $page);
        $analysis = Livewire::test(AnalysisLivewire::class, ['role' => 'user', 'title' => 'Analisis', 'actingUserId' => $kaprodi]);
        $this->assertSame(['MoU IF'], array_column($this->invoke($analysis, 'muat', ['programIds' => $page['defaultProgramIds']])['results']['items'], 'title'));

        // Kaprodi mengganti prodi di alamat tautan itu ke SI: tetap IF.
        $tampered = $this->pageProps(str_replace($this->if, $this->si, $kaprodiUrl));
        $this->assertSame([$this->if], $tampered['defaultProgramIds']);
        $this->assertSame(['MoU IF'], array_column($this->invoke($analysis, 'muat', ['programIds' => [$this->si]])['results']['items'], 'title'));

        // Dosen SI: tautannya membuka prodinya sendiri.
        $dosenUrl = $this->props(Livewire::test(AnalyticsDashboardLivewire::class, ['role' => 'user', 'title' => 'Beranda', 'actingUserId' => $dosen]))['ami']['detailUrl'];
        $this->loginUji($dosen);
        $this->assertSame([$this->si], $this->pageProps($dosenUrl)['defaultProgramIds']);
    }

    // ================================================================ US-3.2

    /**
     * IT5-02: data kecil yang hasilnya dihitung manual.
     *
     * TS = 2025-08-01 s.d. 2026-07-31, TS-1 = 2024-08-01 s.d. 2025-07-31. Semua naskah milik prodi IF.
     *   #1 MoU PT A (Nasional)        2025-08-01 s.d. 2027-08-01          TS (mulai tepat di awal TS)
     *   #2 PKS PT A induk #1, MBKM    2025-09-01 s.d. 2026-09-01          TS
     *   #3 PKS PT A induk #1          2025-10-01 s.d. 2026-10-01          TS (MoU #1 dipakai 2 PKS)
     *   #4 MoU Univ B (Internasional) 2024-01-01 s.d. 2025-08-01 Nonaktif TS (berakhir tepat di awal TS) & TS-1
     *   #5 MoU CV C (Lokal)           2023-01-01 s.d. 2025-07-31          hanya TS-1 (berakhir sehari sebelum TS)
     *   #6 MoU Univ B                 2026-07-31 s.d. 2028-07-31          TS (mulai tepat di akhir TS)
     *   #7 PKS Univ B induk #6        2026-08-01 s.d. 2027-08-01          di luar TS -> MoU #6 belum ditindaklanjuti
     *   #8 MoU CV C                   2026-08-01 s.d. 2028-08-01          di luar TS (mulai sehari setelah TS)
     *   #9 MoU PT A Draft                                                  tidak dihitung
     *
     * Naskah TS = #1 #2 #3 #4 #6 = 5; TS-1 = #4 #5 = 2.
     *   IND-1 internasional = 2 (#4 #6), IND-2 nasional = 3 (#1 #2 #3), IND-3 lokal = 0
     *   IND-4 = mitra MBKM 1 (PT A) / mitra unik 2 (PT A, Univ B) = 50%
     *   IND-5 = (5 - 2) / 2 = 150%
     *   IND-6 = MoU ditindaklanjuti 1 (#1) / MoU unik 3 (#1 #4 #6) = 33.33% -> belum tercapai (< 45%)
     */
    public function test_it5_02_hitung_manual_enam_indikator_dan_batas_tanggal_ts(): void
    {
        $a = $this->mitraUji('PT A', 'Nasional');
        $b = $this->mitraUji('Univ B', 'Internasional');
        $c = $this->mitraUji('CV C', 'Lokal/Wilayah');

        $n1 = $this->naskah('MoU', 'MoU #1', $a, '2025-08-01', '2027-08-01', [$this->if]);
        $this->naskah('PKS', 'PKS #2', $a, '2025-09-01', '2026-09-01', [$this->if], ['induk_id' => $n1, 'is_magang' => true]);
        $this->naskah('PKS', 'PKS #3', $a, '2025-10-01', '2026-10-01', [$this->if], ['induk_id' => $n1]);
        $n4 = $this->naskah('MoU', 'MoU #4', $b, '2024-01-01', '2025-08-01', [$this->if], ['status' => 'Nonaktif']);
        $this->naskah('MoU', 'MoU #5', $c, '2023-01-01', '2025-07-31', [$this->if]);
        $n6 = $this->naskah('MoU', 'MoU #6', $b, '2026-07-31', '2028-07-31', [$this->if]);
        $this->naskah('PKS', 'PKS #7', $b, '2026-08-01', '2027-08-01', [$this->if], ['induk_id' => $n6]);
        $this->naskah('MoU', 'MoU #8', $c, '2026-08-01', '2028-08-01', [$this->if]);
        $this->naskah('MoU', 'MoU #9', $a, '2025-09-01', '2027-09-01', [$this->if], ['status' => 'Draft']);

        $result = $this->hitung($this->y2526);

        $expected = [
            'kerjasama_internasional' => 2, 'kerjasama_nasional' => 3, 'kerjasama_lokal' => 0,
            'total_mitra' => 2, 'mitra_mbkm' => 1, 'kerjasama_ts' => 5, 'kerjasama_ts_lalu' => 2,
            'total_mou' => 3, 'mou_ditindaklanjuti' => 1,
        ];
        $this->assertSame($expected, $this->entity($result, 'INSTITUSI')['raw']);
        $this->assertSame($expected, $this->entity($result, 'S1-IF')['raw']);

        $detail = $this->invoke($this->amiPage(), 'muat', $this->if, $this->y2526)['detail'];
        $values = array_column($detail['indicators'], 'value', 'code');
        $this->assertEquals(['IND-1' => 2, 'IND-2' => 3, 'IND-3' => 0, 'IND-4' => 50, 'IND-5' => 150, 'IND-6' => 33.33], $values);
        $this->assertFalse(collect($detail['indicators'])->firstWhere('code', 'IND-6')['tercapai']);
        $this->assertEquals(['followed' => 1, 'total' => 3, 'notFollowed' => 2, 'percent' => 33.33], $detail['mou']);

        // Drawer IND-6 = 3 MoU unik; MoU #1 muncul sekali walau punya dua PKS.
        $mou = $this->invoke($this->amiPage(), 'bukti', 'IND-6', $this->if, $this->y2526)['documents'];
        $this->assertSame([$n4, $n1, $n6], array_column($mou, 'id'));   // urut tanggal mulai
    }

    // ================================================================ US-3.1

    /**
     * IT5-03: carry-over di TS 2025/2026 untuk prodi IF.
     *   A PKS 2024-09-01 s.d. 2027-08-31          TERBAWA (multi-tahun), asal 2024/2025
     *   B MoU 2020-01-01 tanpa batas waktu        TERBAWA, tahun asal tidak ada di master tahun akademik
     *   C PKS 2024-09-01 s.d. 2025-07-31          KEDALUWARSA (berakhir sehari sebelum TS)
     *   D PKS 2024-10-01 s.d. 2025-08-01          TERBAWA (berakhir tepat di hari pertama TS)
     *   E PKS 2025-08-01 s.d. 2026-08-01          BARU (mulai tepat di hari pertama TS)
     */
    public function test_it5_03_carry_over_multi_tahun_tanpa_batas_dan_kedaluwarsa(): void
    {
        $mitra = $this->mitraUji('PT A', 'Nasional');
        $a = $this->naskah('PKS', 'A multi-tahun', $mitra, '2024-09-01', '2027-08-31', [$this->if]);
        $b = $this->naskah('MoU', 'B tanpa batas', $mitra, '2020-01-01', null, [$this->if], ['is_tanpa_batas_waktu' => true]);
        $this->naskah('PKS', 'C kedaluwarsa', $mitra, '2024-09-01', '2025-07-31', [$this->if]);
        $d = $this->naskah('PKS', 'D berakhir di awal TS', $mitra, '2024-10-01', '2025-08-01', [$this->if]);
        $this->naskah('PKS', 'E baru', $mitra, '2025-08-01', '2026-08-01', [$this->if]);

        $result = $this->hitung($this->y2526);

        $this->assertSame(4, $this->entity($result, 'S1-IF')['raw']['kerjasama_ts']);   // A B D E, C tidak
        $this->assertSame(3, $result['carryovers']);
        $auto = DB::table('document_year_carryovers')->where('academic_year_id', $this->y2526)->where('is_auto', true)
            ->pluck('source_year_id', 'naskah_id')->all();
        $this->assertEqualsCanonicalizing([$a, $b, $d], array_keys($auto));
        $this->assertSame([$this->y2425, null, $this->y2425], [$auto[$a] !== null ? (int) $auto[$a] : null, $auto[$b], (int) $auto[$d]]);

        $carryover = $this->invoke($this->amiPage(), 'muatCarryover', $this->if, $this->y2526)['carryover'];
        $this->assertSame([
            ['B tanpa batas', 'TERBAWA', null],
            ['A multi-tahun', 'TERBAWA', '2024/2025'],
            ['D berakhir di awal TS', 'TERBAWA', '2024/2025'],
            ['E baru', 'BARU', '2025/2026'],
            ['C kedaluwarsa', 'KEDALUWARSA', '2024/2025'],
        ], array_map(fn ($doc) => [$doc['title'], $doc['status'], $doc['sourceAcademicYear']['name'] ?? null], $carryover['documents']));
        $this->assertTrue($carryover['documents'][0]['unlimited']);
        $this->assertNull($carryover['documents'][0]['endDate']);
    }

    // ================================================================ US-3.3

    /**
     * IT5-04: tren antar tahun membedakan "tidak ada data" (null, FE menampilkan "-")
     * dari "sudah dihitung tetapi nol" (0). 2023/2024 tidak pernah dihitung; 2024/2025
     * dihitung tanpa naskah; 2025/2026 punya satu MoU nasional.
     */
    public function test_it5_04_tren_tahun_tanpa_data_null_bukan_nol(): void
    {
        $this->naskah('MoU', 'MoU IF 2025', $this->mitraUji('PT A', 'Nasional'), '2025-09-01', '2027-09-01', [$this->if]);
        $this->hitung($this->y2425);
        $this->hitung($this->y2526);

        foreach ([$this->if, $this->si, 'INSTITUSI'] as $entity) {
            $trend = $this->invoke($this->amiPage(), 'muat', $entity, $this->y2526)['trend'];
            $this->assertSame(['2023/2024', '2024/2025', '2025/2026'], array_column(array_column($trend, 'academicYear'), 'name'), $entity);

            // Tahun tanpa data: semua null, jumlah tercapai juga null.
            $this->assertSame(array_fill_keys(['IND-1', 'IND-2', 'IND-3', 'IND-4', 'IND-5', 'IND-6'], null), $trend[0]['values'], $entity);
            $this->assertNull($trend[0]['achieved'], $entity);

            // Tahun yang dihitung tetapi kosong: jumlah naskah (IND-1..3) = 0, bukan null. Persentase
            // (IND-4..6) tidak punya pembanding -> null, tampil "–" (keputusan PM 13/12, temuan N3).
            $this->assertSame(['IND-1' => 0, 'IND-2' => 0, 'IND-3' => 0, 'IND-4' => null, 'IND-5' => null, 'IND-6' => null], $trend[1]['values'], $entity);
            $this->assertSame(0, $trend[1]['achieved'], $entity);
        }

        $if = $this->invoke($this->amiPage(), 'muat', $this->if, $this->y2526)['trend'];
        $this->assertSame(1, $if[2]['values']['IND-2']);
        $this->assertNull($if[2]['values']['IND-5']);   // TS-1 tanpa naskah: bukan 100%
        $si = $this->invoke($this->amiPage(), 'muat', $this->si, $this->y2526)['trend'];
        $this->assertSame(0, $si[2]['values']['IND-2']);   // SI dihitung tanpa naskah -> 0, bukan "-"
    }

    // ================================================================ US-2.15, US-3.6

    /**
     * IT5-05: matriks hak bukti kegiatan.
     *   Admin : IA boleh; MoU & PKS ditolak (bukti hanya di IA).
     *   User  : semua aksi (simpan/ubah/hapus) ditolak di semua jenis naskah, tetapi tetap bisa membaca.
     */
    public function test_it5_05_matriks_hak_bukti_kegiatan_admin_dan_user(): void
    {
        Storage::fake(BenefitEvidenceService::DISK);
        $mitra = $this->mitraUji('PT A', 'Nasional');
        $mou = $this->naskah('MoU', 'MoU uji', $mitra, '2025-01-01', '2027-01-01', [$this->if]);
        $pks = $this->naskah('PKS', 'PKS uji', $mitra, '2025-02-01', '2027-01-01', [$this->if], ['induk_id' => $mou]);
        $ia = $this->naskah('IA', 'IA uji', $mitra, '2025-03-01', '2026-03-01', [$this->if], ['induk_id' => $pks]);

        $component = fn (string $role) => Livewire::test(BenefitEvidenceLivewire::class, ['role' => $role, 'title' => 'Bukti Manfaat']);
        $input = fn (int $naskah) => ['documentId' => $naskah, 'date' => '2026-01-10', 'type' => 'MAGANG', 'description' => 'Magang', 'link' => 'https://example.com/b.pdf'];
        $forbidden = fn ($result) => $result['ok'] === false && $result['message'] === 'Hanya admin yang dapat mengubah bukti manfaat.';
        $placement = ['documentId' => BenefitEvidenceService::PLACEMENT_MESSAGE];

        // Admin
        $this->assertSame($placement, $this->invoke($component('admin'), 'simpan', $input($mou))['errors']);
        $this->assertSame($placement, $this->invoke($component('admin'), 'simpan', $input($pks))['errors']);
        $created = $this->invoke($component('admin'), 'simpan', $input($ia));
        $this->assertTrue($created['ok']);
        $this->assertSame(1, BenefitModel::count());

        $flags = collect($this->props($component('admin'))['documents'])->pluck('canAddEvidence', 'type')->all();
        $this->assertSame(['IA' => true, 'PKS' => false, 'MoU' => false], $flags);

        // User (Kaprodi/Dekan/Dosen memakai halaman user)
        $user = $component('user');
        foreach ([$mou, $pks, $ia] as $naskah) {
            $user->call('simpan', $input($naskah))->assertReturned($forbidden);
        }
        $user->call('ubah', $created['entry']['id'], [...$input($ia), 'description' => 'Diubah user'])->assertReturned($forbidden);
        $user->call('hapus', $created['entry']['id'])->assertReturned($forbidden);
        $this->assertSame(1, BenefitModel::count());
        $this->assertSame('Magang', BenefitModel::sole()->description);

        // Read-only: user tetap melihat entri, tanpa tombol ubah.
        $props = $this->props($component('user'));
        $this->assertFalse($props['canEdit']);
        $this->assertSame(['Magang'], array_column($props['entries'], 'description'));

        // Bukti di IA ikut terbaca di drawer AMI pada MoU leluhurnya (MoU -> PKS -> IA).
        $this->hitung($this->y2526);
        $drawer = $this->invoke($this->amiPage(), 'bukti', 'IND-6', $this->if, $this->y2526)['documents'];
        $this->assertSame([[$ia, 'IA', 'Magang']], array_map(fn ($act) => [$act['naskahId'], $act['naskahType'], $act['description']], $drawer[0]['activities']));
    }

    // ================================================================ US-3.5, US-3.6

    /**
     * IT5-06: hak melihat capaian AMI ditentukan peran di tabel users, bukan route.
     *   - admin, wr (Pejabat), dekan, kaprodi boleh (keputusan PM 14/12); user berperan admin di halaman user tetap boleh,
     *   - user berperan dosen yang membuka halaman admin tetap ditolak (peran dosen tidak dipakai),
     *   - ekspor capaian mengikuti aturan yang sama; identitas dari login, ?sebagai= diabaikan.
     */
    public function test_it5_06_rbac_capaian_mengikuti_peran_di_database(): void
    {
        $this->naskah('MoU', 'MoU IF', $this->mitraUji('PT A', 'Nasional'), '2025-09-01', '2027-09-01', [$this->if]);
        $this->hitung($this->y2526);
        $adminDb = $this->user('admin');
        $wr = $this->user('wr');
        $dosen = $this->user('dosen', $this->if);
        $forbidden = ['ok' => false, 'status' => 403, 'message' => ModulCAccess::CAPAIAN_MESSAGE];

        $asAdmin = $this->props($this->amiPage($adminDb, 'user'));
        $this->assertTrue($asAdmin['canViewCapaian']);
        $this->assertTrue($asAdmin['detail']['hasData']);
        $this->assertTrue($this->invoke($this->amiPage($adminDb, 'user'), 'muat', $this->if, $this->y2526)['ok']);

        $asWr = $this->props($this->amiPage($wr, 'user'));
        $this->assertTrue($asWr['canViewCapaian']);
        $this->assertTrue($asWr['detail']['hasData']);
        $this->assertTrue($this->invoke($this->amiPage($wr, 'user'), 'bukti', 'IND-2', $this->if, $this->y2526)['ok']);

        $asDosen = $this->props($this->amiPage($dosen, 'admin'));
        $this->assertFalse($asDosen['canViewCapaian']);
        $this->assertNull($asDosen['detail']);
        $this->assertSame([], $asDosen['trend']);
        $this->assertSame($forbidden, $this->invoke($this->amiPage($dosen, 'admin'), 'muat', $this->if, $this->y2526));
        $this->assertSame($forbidden, $this->invoke($this->amiPage($dosen, 'admin'), 'bukti', 'IND-2', $this->if, $this->y2526));
        // Tab carry-over tetap boleh dibaca (read-only).
        $this->assertTrue($this->invoke($this->amiPage($dosen, 'admin'), 'muatCarryover', $this->if, $this->y2526)['ok']);

        $this->loginUji($adminDb);
        $this->get('/modul-c/ekspor/ami')->assertOk();
        $this->loginUji($wr);
        $this->get('/modul-c/ekspor/ami')->assertOk();
        $this->loginUji($dosen);
        $this->get('/modul-c/ekspor/ami')->assertForbidden();
        $this->get('/modul-c/ekspor/ami?sebagai='.$adminDb)->assertForbidden();   // tidak bisa menyamar jadi admin

        // Hanya ekspor yang berhasil yang tercatat.
        $this->assertEqualsCanonicalizing([$adminDb, $wr], DB::table('export_logs')->where('export_type', 'EXCEL_AMI')->pluck('user_id')->all());
    }

    // ================================================================ US-2.14, US-2.13

    /**
     * IT5-07: Laporan Dikti prodi IF.
     *   - MoU tanpa batas waktu dengan manfaat dari IA cucunya: tidak ditandai "Data belum lengkap".
     *   - PKS dengan mitra tanpa asal, tanpa manfaat & tridharma: tingkat & manfaat "Data belum lengkap".
     *   - Setiap unduhan (Excel/PDF) = satu arsip + satu baris log atas nama pengunduh; unduhan ditolak tidak dicatat.
     */
    public function test_it5_07_laporan_dikti_tanpa_batas_isian_kosong_dan_log_per_unduhan(): void
    {
        $a = $this->mitraUji('PT A', 'Nasional');
        $mou = $this->naskah('MoU', 'MoU Tanpa Batas', $a, '2024-01-01', null, [$this->if], ['is_tanpa_batas_waktu' => true, 'nomor_dokumen' => '001/MOU/2024', 'tridharma' => ['Pendidikan']]);
        $pks = $this->naskah('PKS', 'PKS perantara', $a, '2024-02-01', '2026-02-01', [], ['induk_id' => $mou]);
        $ia = $this->naskah('IA', 'IA Magang', $a, '2025-02-01', '2026-02-01', [], ['induk_id' => $pks]);
        BenefitModel::create(['naskah_id' => $ia, 'benefit_type' => 'MAGANG', 'description' => 'Magang mahasiswa', 'tanggal_manfaat' => '2025-06-01']);
        $this->naskah('PKS', 'PKS Mitra Tanpa Asal', $this->mitraUji('CV C'), '2025-03-01', '2026-03-01', [$this->if], ['tridharma' => []]);

        $report = app(DiktiReportGenerator::class)->build($this->if, $this->y2526);
        $sections = collect($report['sections'])->keyBy('key');

        $row = $sections['pendidikan']['rows'][0];
        $this->assertSame(['MoU Tanpa Batas', [], 'Tanpa batas', '01/01/2024 s.d. tanpa batas', 'Magang mahasiswa'],
            [$row['judul'], $row['missing'], $row['tahunBerakhir'], $row['waktu'], $row['manfaat']]);

        $empty = $sections['belum_dikategorikan']['rows'][0];
        $this->assertSame('PKS Mitra Tanpa Asal', $empty['judul']);
        $this->assertSame(['tingkat', 'manfaat', 'tridharma'], $empty['missing']);
        $this->assertSame([DiktiReportGenerator::MISSING, DiktiReportGenerator::MISSING], [$empty['tingkat'], $empty['manfaat']]);
        $this->assertSame('2026', $empty['tahunBerakhir']);
        $this->assertFalse($report['isComplete']);

        $kaprodi = $this->user('kaprodi', prodi: $this->if);
        $query = '?prodi='.$this->if.'&tahun_akademik='.$this->y2526;
        $this->loginUji($kaprodi);

        $excel = $this->get('/modul-c/laporan-dikti'.$query)->assertOk();
        $path = tempnam(sys_get_temp_dir(), 'dikti');
        file_put_contents($path, $excel->streamedContent());
        $cells = array_merge(...IOFactory::load($path)->getSheetByName('Tabel 1 Kerja Sama')->toArray(null, false, false, false));
        $this->assertCount(2, array_keys($cells, DiktiReportGenerator::MISSING, true));
        $this->assertContains('Tanpa batas', $cells);

        $this->get('/modul-c/laporan-dikti'.$query)->assertOk();
        $this->get('/modul-c/laporan-dikti/pdf'.$query)->assertOk();
        // Dekan tidak boleh membuat laporan Dikti: tidak ada arsip & log tambahan.
        $this->loginUji($this->user('dekan', faculty: $this->fite));
        $this->get('/modul-c/laporan-dikti'.$query)->assertForbidden();

        $logs = DB::table('export_logs')->where('export_type', 'LAPORAN_DIKTI')->orderBy('created_at')->get();
        $this->assertCount(3, $logs);
        $this->assertSame([$kaprodi], $logs->pluck('user_id')->unique()->values()->all());
        $filters = $logs->map(fn ($log) => json_decode($log->filters, true));
        $this->assertEqualsCanonicalizing(['xlsx', 'xlsx', 'pdf'], $filters->pluck('format')->all());
        $this->assertSame([2, 2, 2], $logs->pluck('row_count')->map(fn ($count) => (int) $count)->all());

        $this->assertSame(3, DB::table('accreditation_reports')->count());
        $this->assertEqualsCanonicalizing(DB::table('accreditation_reports')->pluck('id')->all(), $filters->pluck('reportId')->all());
    }
}
