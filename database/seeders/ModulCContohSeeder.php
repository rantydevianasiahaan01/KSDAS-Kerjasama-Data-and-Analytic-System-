<?php

namespace Database\Seeders;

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
 */
class ModulCContohSeeder extends Seeder
{
    /** User contoh untuk mencoba komentar sebelum login SSO dipakai (S4-03). */
    private const USERS = [
        ['email' => 'dosen.contoh@example.com', 'role' => 'dosen'],
        ['email' => 'kaprodi.contoh@example.com', 'role' => 'kaprodi'],
        ['email' => 'dekan.contoh@example.com', 'role' => 'dekan'],
    ];

    /** Prodi contoh: kode => [nama, jenjang, fakultas]. */
    private const PRODI = [
        'S1-IF' => ['S1 Informatika', 'S1', 'FITE'],
        'S1-SI' => ['S1 Sistem Informasi', 'S1', 'FITE'],
        'S1-TE' => ['S1 Teknik Elektro', 'S1', 'FITE'],
        'S1-MR' => ['S1 Manajemen Rekayasa', 'S1', 'FTI'],
        'S1-TM' => ['S1 Teknik Metalurgi', 'S1', 'FTI'],
        'S1-BP' => ['S1 Teknik Bioproses', 'S1', 'FB'],
        'S1-BT' => ['S1 Bioteknologi', 'S1', 'FB'],
        'D4-TRPL' => ['D4 Teknologi Rekayasa Perangkat Lunak', 'D4', 'FV'],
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
        $this->seedProdi();
        $this->seedAcademicYears();
        $this->seedNaskah();
        $this->seedMitraLokasi();
        $this->seedNaskahProdi();
        $this->seedUsers();
        $this->seedComments();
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
            DB::table('academic_years')->insertOrIgnore(['name' => $name, 'start_date' => $start, 'end_date' => $end, 'is_current' => $name === '2025/2026']);
        }
    }

    /** Lokasi mitra contoh untuk peta dasbor (S4-05); hanya mengisi yang masih kosong. */
    private function seedMitraLokasi(): void
    {
        DB::table('mitra')->where('nama', 'Mitra Contoh A')->whereNull('provinsi_kode')->update(['provinsi_kode' => '12']);
        DB::table('mitra')->where('nama', 'Mitra Contoh B')->whereNull('negara')->update(['negara' => 'Jepang']);
    }

    /** Menghubungkan naskah contoh ke prodi (dilewati bila sudah terhubung). */
    private function seedNaskahProdi(): void
    {
        $links = ['Naskah contoh MoU' => ['S1-IF', 'S1-SI'], 'Naskah contoh PKS' => ['S1-IF'], 'Naskah contoh IA (tanpa entri)' => ['D3-TI'], 'Naskah contoh IA Mitra A' => ['S1-IF']];
        foreach ($links as $judul => $kodes) {
            $naskahId = DB::table('naskah')->where('judul', $judul)->value('naskah_id');
            if (! $naskahId || DB::table('naskah_prodi')->where('naskah_id', $naskahId)->exists()) {
                continue;
            }
            foreach ($kodes as $kode) {
                DB::table('naskah_prodi')->insert(['naskah_id' => $naskahId, 'prodi_id' => DB::table('prodi')->where('kode', $kode)->value('id')]);
            }
        }
    }

    private function seedNaskah(): void
    {
        if (DB::table('mitra')->where('nama', 'Mitra Contoh A')->exists()) {
            $this->command->info('Naskah & manfaat contoh sudah ada, dilewati.');

            return;
        }

        DB::transaction(function () {
            $mitraA = $this->mitra('Mitra Contoh A', 'NASIONAL', 'INDUSTRI');
            $mitraB = $this->mitra('Mitra Contoh B', 'INTERNASIONAL', 'PENDIDIKAN');

            $mou = $this->naskah('MoU', 'Naskah contoh MoU', $mitraA, '2025-01-15');
            $pks = $this->naskah('PKS', 'Naskah contoh PKS', $mitraA, '2025-03-01', $mou);
            $this->naskah('IA', 'Naskah contoh IA (tanpa entri)', $mitraB, '2025-06-10');
            // S5-04: bukti kegiatan ditempatkan di naskah IA (turunan MoU Mitra A).
            $ia = $this->naskah('IA', 'Naskah contoh IA Mitra A', $mitraA, '2025-04-01', $mou);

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
        $pks = DB::table('naskah')->where('judul', 'Naskah contoh PKS')->value('naskah_id');
        if (! $pks || CommentModel::where('naskah_id', $pks)->exists()) {
            $this->command->info('Komentar contoh sudah ada atau naskah contoh belum ada, dilewati.');

            return;
        }

        $dosen = DB::table('users')->where('email', 'dosen.contoh@example.com')->value('id');
        $kaprodi = DB::table('users')->where('email', 'kaprodi.contoh@example.com')->value('id');

        CommentModel::create([
            'naskah_id' => $pks,
            'user_id' => $dosen,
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

    private function mitra(string $nama, string $skala, string $kategori): int
    {
        return DB::table('mitra')->insertGetId([
            'nama' => $nama,
            'nama_normalisasi' => mb_strtolower($nama),
            'skala_wilayah' => $skala,
            'kategori_mitra' => $kategori,
        ], 'mitra_id');
    }

    private function naskah(string $jenis, string $judul, int $mitraId, string $mulai, ?int $parentId = null): int
    {
        return DB::table('naskah')->insertGetId([
            'jenis' => $jenis,
            'judul' => $judul,
            'mitra_id' => $mitraId,
            'tgl_mulai' => $mulai,
            'parent_id' => $parentId,
        ], 'naskah_id');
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
