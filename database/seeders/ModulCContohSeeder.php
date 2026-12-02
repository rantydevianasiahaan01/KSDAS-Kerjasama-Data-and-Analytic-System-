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

    public function run(): void
    {
        $this->seedNaskah();
        $this->seedUsers();
        $this->seedComments();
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

            $magang = $this->benefit($pks, 'MAGANG', '2026-03-10', 'Contoh: lima mahasiswa mengikuti magang selama satu semester di Mitra Contoh A.');
            $this->link($magang, 'https://example.com/bukti-magang.pdf');

            $kunjungan = $this->benefit($pks, 'KUNJUNGAN', '2026-05-22', 'Contoh: kunjungan industri mahasiswa dan dosen ke Mitra Contoh A.');
            $this->link($kunjungan, 'https://example.com/bukti-kunjungan.pdf');

            $this->benefit($pks, 'FASILITAS', '2026-09-02', 'Contoh: peminjaman perangkat laboratorium dari Mitra Contoh A.');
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
            'status' => CommentModel::STATUS_DIBACA,
            'dibaca_pada' => now(),
        ]);
        CommentModel::create([
            'naskah_id' => $pks,
            'user_id' => $kaprodi,
            'content' => 'Contoh: prodi S1 Sistem Informasi belum tercantum sebagai pelaksana.',
            'status' => CommentModel::STATUS_BARU,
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
