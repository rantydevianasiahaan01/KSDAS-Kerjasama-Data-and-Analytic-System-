<?php

namespace Database\Seeders;

use App\Helper\ToolsHelper;
use App\Models\BenefitModel;
use App\Models\CommentModel;
use App\Models\EvidenceFileModel;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Data contoh (fiktif) untuk mencoba Modul C di database lokal.
 * Sengaja tidak dipanggil DatabaseSeeder; jalankan manual:
 *   php artisan db:seed --class=ModulCContohSeeder
 * Aman dijalankan berulang: tiap bagian dilewati bila datanya sudah ada.
 *
 * Tabel naskah & mitra mengikuti rancangan Modul B (09/12): naskah contoh berstatus Aktif dengan
 * nomor, tingkat Unit, path PDF contoh (berkas fiktif), dan pembuat dari tabel pengguna; IA berinduk PKS.
 * Prodi pelaksana dicatat di dua tempat sampai disatukan (fase 2): naskah_unit (Modul B) dan naskah_prodi (Modul C).
 */
class ModulCContohSeeder extends Seeder
{
    /** User contoh untuk mencoba komentar sebelum login SSO dipakai (S4-03). */
    private const USERS = [
        ['email' => 'kaprodi.contoh@example.com', 'role' => 'kaprodi'],
        ['email' => 'dekan.contoh@example.com', 'role' => 'dekan'],
    ];

    /** Prodi contoh: kode => [nama, jenjang, fakultas]. Kode sama dengan ModulBSeeder agar prodi tidak tercatat dua kali (M2). */
    private const PRODI = [
        'S1-IF' => ['S1 Informatika', 'S1', 'FITE'],
        'S1-SI' => ['S1 Sistem Informasi', 'S1', 'FITE'],
        'S1-TE' => ['S1 Teknik Elektro', 'S1', 'FITE'],
        'S1-MR' => ['S1 Manajemen Rekayasa', 'S1', 'FTI'],
        'S1-TM' => ['S1 Teknik Metalurgi', 'S1', 'FTI'],
        'S1-TB' => ['S1 Teknik Bioproses', 'S1', 'FB'],
        'S1-BT' => ['S1 Bioteknologi', 'S1', 'FB'],
        'S-TRPL' => ['Sarjana Terapan Teknologi Rekayasa Perangkat Lunak', 'D4', 'FV'],
        'D3-TI' => ['D3 Teknologi Informasi', 'D3', 'FV'],
        'D3-TK' => ['D3 Teknologi Komputer', 'D3', 'FV'],
    ];

    private const ACADEMIC_YEARS = [
        ['2023/2024', '2023-08-01', '2024-07-31'],
        ['2024/2025', '2024-08-01', '2025-07-31'],
        ['2025/2026', '2025-08-01', '2026-07-31'],
    ];

    public function run(): void
    {
        // Fakultas, prodi Modul B, pengguna, dan mitra uji Modul B (idempoten).
        $this->call(ModulBSeeder::class);
        $this->seedProdi();
        $this->seedAcademicYears();
        $this->seedNaskah();
        $this->seedMitraLokasi();
        $this->seedUsers();
        $this->seedDemoAccounts();
        $this->seedComments();
    }

    /**
     * Akun login demo (config ksdas.demo_accounts) dicatat juga di tabel users dengan id yang sama.
     * Tanpa baris ini panel komentar menampilkan "Komentar belum dapat dikirim." (comments.user_id
     * ber-FK ke users) dan admin demo tidak menerima notifikasi KOMENTAR_BARU di lonceng.
     * Admin demo = peran admin; akun demo lain = 'dosen' (nilai bawaan Modul A untuk akun tanpa jabatan).
     */
    private function seedDemoAccounts(): void
    {
        if (! config('ksdas.demo_login')) {
            return;
        }

        $added = 0;
        foreach ((array) config('ksdas.demo_accounts') as $username => $account) {
            $id = $account['id'] ?? null;
            $email = "{$username}.demo@example.com";
            if (! is_string($id) || ! Str::isUuid($id)
                || DB::table('users')->where('id', $id)->orWhere('email', $email)->exists()) {
                continue;
            }

            $role = ToolsHelper::hasFullMenuAccess($account['roles'] ?? []) ? 'admin' : 'dosen';
            DB::table('users')->insert([
                'id' => $id,
                'email' => $email,
                // Login demo memakai password di config, bukan kolom ini; hanya mengisi kolom wajib.
                'password_hash' => Hash::make(Str::random(40)),
                'role_id' => DB::table('roles')->where('name', $role)->value('id'),
                'is_active' => true,
            ]);
            $added++;
        }

        $this->command->info("Akun demo dicatat di tabel users: {$added}.");
    }

    private function seedProdi(): void
    {
        $added = 0;
        foreach (self::PRODI as $kode => [$name, $jenjang, $faculty]) {
            if (DB::table('prodi')->where('kode', $kode)->exists()) {
                continue;
            }
            $facultyId = DB::table('faculties')->where('name', $faculty)->value('id');
            if (! $facultyId) {
                $facultyId = (string) Str::uuid();
                DB::table('faculties')->insert(['id' => $facultyId, 'name' => $faculty]);
            }
            DB::table('prodi')->insert(['id' => (string) Str::uuid(), 'faculty_id' => $facultyId, 'name' => $name, 'kode' => $kode, 'jenjang' => $jenjang]);
            $added++;
        }

        $this->command->info("Prodi contoh ditambahkan: {$added}.");
    }

    private function seedAcademicYears(): void
    {
        foreach (self::ACADEMIC_YEARS as [$name, $start, $end]) {
            DB::table('academic_years')->insertOrIgnore(['name' => $name, 'start_date' => $start, 'end_date' => $end]);
        }
    }

    /** Lokasi mitra contoh untuk peta dasbor (S4-05); hanya mengisi yang masih kosong. */
    private function seedMitraLokasi(): void
    {
        DB::table('mitra')->where('nama', 'Mitra Contoh A')->whereNull('provinsi_kode')->update(['provinsi_kode' => '12']);
        DB::table('mitra')->where('nama', 'Mitra Contoh B')->whereNull('negara')->update(['negara' => 'Jepang']);
    }

    private function seedNaskah(): void
    {
        if (DB::table('mitra')->where('nama', 'Mitra Contoh A')->exists()) {
            $this->command->info('Naskah & manfaat contoh sudah ada, dilewati.');

            return;
        }

        DB::transaction(function () {
            $mitraA = $this->mitra('Mitra Contoh A', 'Nasional', 'Industri');
            $mitraB = $this->mitra('Mitra Contoh B', 'Internasional', 'Pendidikan');

            $mou = $this->naskah('MoU', 'Naskah contoh MoU', $mitraA, '2025-01-15', ['S1-IF', 'S1-SI']);
            $pks = $this->naskah('PKS', 'Naskah contoh PKS', $mitraA, '2025-03-01', ['S1-IF'], $mou);
            // Modul B: IA terbit wajib berinduk PKS, PKS berinduk MoU.
            $mouB = $this->naskah('MoU', 'Naskah contoh MoU Mitra B', $mitraB, '2025-05-02', ['D3-TI']);
            $pksB = $this->naskah('PKS', 'Naskah contoh PKS Mitra B', $mitraB, '2025-05-20', ['D3-TI'], $mouB);
            $this->naskah('IA', 'Naskah contoh IA (tanpa entri)', $mitraB, '2025-06-10', ['D3-TI'], $pksB);
            // S5-04: bukti kegiatan ditempatkan di naskah IA (cucu MoU Mitra A).
            $ia = $this->naskah('IA', 'Naskah contoh IA Mitra A', $mitraA, '2025-04-01', ['S1-IF'], $pks);

            $magang = $this->benefit($ia, 'MAGANG', '2026-03-10', 'Contoh: lima mahasiswa mengikuti magang selama satu semester di Mitra Contoh A.');
            $this->link($magang, 'https://example.com/bukti-magang.pdf');

            $kunjungan = $this->benefit($ia, 'KUNJUNGAN', '2026-05-22', 'Contoh: kunjungan industri mahasiswa dan dosen ke Mitra Contoh A.');
            $this->link($kunjungan, 'https://example.com/bukti-kunjungan.pdf');

            $this->benefit($ia, 'FASILITAS', '2026-09-02', 'Contoh: peminjaman perangkat laboratorium dari Mitra Contoh A.');
        });

        $this->command->info('Naskah & manfaat contoh ditambahkan.');
    }

    private function seedUsers(): void
    {
        $added = 0;
        foreach (self::USERS as $user) {
            if (DB::table('users')->where('email', $user['email'])->exists()) {
                continue;
            }

            DB::table('users')->insert([
                'id' => (string) Str::uuid(),
                'email' => $user['email'],
                // Tidak dipakai untuk login (login lewat SSO); hanya mengisi kolom wajib.
                'password_hash' => Hash::make(Str::random(40)),
                'role_id' => DB::table('roles')->where('name', $user['role'])->value('id'),
                'is_active' => true,
            ]);
            $added++;
        }

        // Kaprodi contoh memimpin S1 Informatika (dipakai pembatasan ekspor S4-04).
        DB::table('users')->where('email', 'kaprodi.contoh@example.com')->whereNull('prodi_id')
            ->update(['prodi_id' => DB::table('prodi')->where('kode', 'S1-IF')->value('id')]);

        $this->command->info("User contoh ditambahkan: {$added}.");
    }

    private function seedComments(): void
    {
        $pks = DB::table('naskah')->where('judul', 'Naskah contoh PKS')->value('id');
        if (! $pks || CommentModel::where('naskah_id', $pks)->exists()) {
            $this->command->info('Komentar contoh sudah ada atau naskah contoh belum ada, dilewati.');

            return;
        }

        $dekan = DB::table('users')->where('email', 'dekan.contoh@example.com')->value('id');
        $kaprodi = DB::table('users')->where('email', 'kaprodi.contoh@example.com')->value('id');

        CommentModel::create([
            'naskah_id' => $pks,
            'user_id' => $dekan,
            'content' => 'Contoh: tanggal berakhir di sistem berbeda dengan dokumen PDF.',
            'jenis_ketidaksesuaian' => 'Tanggal berlaku / berakhir keliru',
            'bagian_naskah' => 'Masa berlaku',
            'status' => CommentModel::STATUS_DITINDAKLANJUTI,
            'dibaca_pada' => now(),
            'ditindaklanjuti_pada' => now(),
        ]);
        CommentModel::create([
            'naskah_id' => $pks,
            'user_id' => $kaprodi,
            'content' => 'Contoh: prodi S1 Sistem Informasi belum tercantum sebagai pelaksana.',
            'jenis_ketidaksesuaian' => 'Nama mitra / pihak keliru',
            'bagian_naskah' => 'Para pihak',
            'status' => CommentModel::STATUS_MENUNGGU,
        ]);

        $this->command->info('Komentar contoh ditambahkan.');
    }

    /** $asal & $bidang memakai nilai Modul B (mis. 'Nasional', 'Industri'). */
    private function mitra(string $nama, string $asal, string $bidang): int
    {
        return DB::table('mitra')->insertGetId(['nama' => $nama, 'asal_mitra' => $asal, 'bidang_mitra' => $bidang]);
    }

    /**
     * Naskah terbit (Aktif) tingkat Unit; prodi pelaksana dicatat di naskah_unit dan naskah_prodi.
     * Harus dipanggil di dalam transaksi: pemeriksaan naskah_unit Modul B berjalan saat commit.
     *
     * @param  list<string>  $prodiKodes  kode prodi yang sama di modul_b_prodi dan prodi (mis. S1-IF)
     */
    private function naskah(string $jenis, string $judul, int $mitraId, string $mulai, array $prodiKodes, ?int $indukId = null): int
    {
        $id = DB::table('naskah')->insertGetId([
            'jenis' => $jenis,
            'induk_id' => $indukId,
            'mitra_id' => $mitraId,
            'nomor_dokumen' => 'CONTOH/'.strtoupper($jenis).'/'.str_pad((string) (DB::table('naskah')->count() + 1), 3, '0', STR_PAD_LEFT),
            'judul' => $judul,
            'tgl_mulai' => $mulai,
            'tingkat' => 'Unit',
            'berkas_pdf_path' => 'contoh/naskah-contoh.pdf',
            'status' => 'Aktif',
            'dibuat_oleh' => DB::table('pengguna')->orderBy('id')->value('id'),
        ]);

        foreach ($prodiKodes as $kode) {
            $unit = DB::table('modul_b_prodi')->where('kode', $kode)->first(['id', 'fakultas_id']);
            DB::table('naskah_unit')->insert(['naskah_id' => $id, 'fakultas_id' => $unit->fakultas_id, 'prodi_id' => $unit->id]);
            DB::table('naskah_prodi')->insertOrIgnore(['naskah_id' => $id, 'prodi_id' => DB::table('prodi')->where('kode', $kode)->value('id')]);
        }

        return $id;
    }

    private function benefit(int $naskahId, string $type, string $date, string $description): BenefitModel
    {
        return BenefitModel::create([
            'naskah_id' => $naskahId,
            'benefit_type' => $type,
            'tanggal_manfaat' => $date,
            'description' => $description,
        ]);
    }

    private function link(BenefitModel $benefit, string $url): void
    {
        $benefit->evidenceFiles()->create([
            'file_name' => 'Tautan bukti pendukung',
            'file_url' => $url,
            'jenis_bukti' => EvidenceFileModel::JENIS_BUKTI_PENDUKUNG,
            'is_tautan' => true,
        ]);
    }
}
