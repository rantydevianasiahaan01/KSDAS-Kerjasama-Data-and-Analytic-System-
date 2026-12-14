<?php

namespace Tests\Feature\ModulC\Concerns;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Data uji naskah & mitra mengikuti rancangan tabel Modul B (penyelarasan skema 09/12).
 *
 * Kolom wajib naskah terbit di Modul B (mitra, nomor, judul, tgl_mulai, tingkat, PDF, pembuat) diisi otomatis,
 * sehingga tes cukup menulis kolom yang diuji. Modul C hanya menghitung naskah terbit (status <> 'Draft').
 *
 * Contoh:
 *   $mitra = $this->mitraUji('PT A', 'Nasional', 'Industri');
 *   $mou = $this->naskahUji(['jenis' => 'MoU', 'mitra_id' => $mitra, 'tgl_mulai' => '2025-01-01']);
 *   $pks = $this->naskahUji(['jenis' => 'PKS', 'mitra_id' => $mitra, 'induk_id' => $mou]);
 *   $draf = $this->naskahUji(['jenis' => 'PKS', 'status' => 'Draft']);   // tidak dihitung Modul C
 *   $tanpa = $this->naskahUji(['jenis' => 'PKS', 'tridharma' => []]);     // tanpa Tri Dharma: tidak dihitung AMI (H1)
 */
trait BuatDataNaskah
{
    private ?int $penggunaUjiId = null;

    /**
     * Mengosongkan tahun akademik resmi dari migrasi (N16) supaya tes memakai tahunnya sendiri.
     * Tahun berjalan ditentukan dari tanggal, jadi tes yang membutuhkannya memanggil juga travelTo().
     */
    protected function kosongkanTahunAkademik(): void
    {
        DB::table('academic_years')->delete();
    }

    /** Pembuat naskah (tabel pengguna Modul B). */
    protected function penggunaUji(): int
    {
        return $this->penggunaUjiId ??= DB::table('pengguna')->insertGetId(['nama' => 'Pengguna Uji', 'peran' => 'Admin']);
    }

    /**
     * @param  ?string  $asal  Internasional | Nasional | Lokal/Wilayah
     * @param  ?string  $bidang  Pendidikan | Industri | Pemerintah | Lembaga | Organisasi | Yayasan | UMKM | Lainnya
     * @param  array<string, mixed>  $kolom  kolom tambahan (mis. provinsi_kode, negara, latitude)
     */
    protected function mitraUji(string $nama, ?string $asal = null, ?string $bidang = null, array $kolom = []): int
    {
        return DB::table('mitra')->insertGetId(['nama' => $nama, 'asal_mitra' => $asal, 'bidang_mitra' => $bidang, ...$kolom]);
    }

    /**
     * Naskah Modul B. Bawaan: status Aktif, judul "<jenis> uji", mulai 2025-01-01, tingkat Institusi
     * (tanpa naskah_unit), nomor & path PDF contoh, mitra "Mitra Uji Otomatis" bila mitra_id kosong.
     * IA terbit wajib berinduk PKS (aturan Modul B): bila induk_id tidak diisi, dibuatkan induk PKS Draft
     * yang tidak ikut dihitung Modul C.
     * Tri Dharma bawaan ['Pendidikan'] agar naskah ikut dihitung AMI (H1); isi 'tridharma' => [] untuk naskah tanpa kategori.
     *
     * @param  array<string, mixed>  $kolom  minimal ['jenis' => 'MoU'|'PKS'|'IA']; 'tridharma' => list<'Pendidikan'|'Penelitian'|'PKM'>
     */
    protected function naskahUji(array $kolom): int
    {
        $tridharma = $kolom['tridharma'] ?? ['Pendidikan'];
        unset($kolom['tridharma']);
        $jenis = $kolom['jenis'];
        $terbit = ($kolom['status'] ?? 'Aktif') !== 'Draft';

        if ($jenis === 'IA' && $terbit && empty($kolom['induk_id'])) {
            $kolom['induk_id'] = $this->naskahUji(['jenis' => 'PKS', 'judul' => 'PKS induk uji (Draft)', 'status' => 'Draft']);
        }

        $bawaan = ['judul' => "{$jenis} uji", 'tgl_mulai' => '2025-01-01', 'status' => 'Aktif', 'dibuat_oleh' => $this->penggunaUji()];
        if ($terbit) {
            $bawaan += [
                'mitra_id' => array_key_exists('mitra_id', $kolom) ? null : $this->mitraOtomatis(),
                'nomor_dokumen' => 'UJI/'.$jenis.'/'.((int) DB::table('naskah')->max('id') + 1),
                'tingkat' => 'Institusi',
                'berkas_pdf_path' => 'uji/naskah.pdf',
            ];
        }

        $id = DB::table('naskah')->insertGetId([...$bawaan, ...$kolom]);
        foreach (array_unique($tridharma) as $bidang) {
            DB::table('naskah_tridharma')->insert(['naskah_id' => $id, 'tridharma' => $bidang]);
        }

        return $id;
    }

    /**
     * Modul B hanya menerima jenis MoU/PKS/IA (CHECK chk_naskah_jenis). Dijalankan di savepoint
     * agar transaksi RefreshDatabase tetap bisa dipakai setelah query yang gagal.
     */
    protected function assertJenisNaskahDitolak(string $jenis): void
    {
        try {
            DB::transaction(fn () => $this->naskahUji(['jenis' => $jenis]));
        } catch (QueryException $e) {
            $this->assertStringContainsString('chk_naskah_jenis', $e->getMessage());

            return;
        }
        $this->fail("Tabel naskah seharusnya menolak jenis {$jenis}.");
    }

    private function mitraOtomatis(): int
    {
        return (int) (DB::table('mitra')->where('nama', 'Mitra Uji Otomatis')->value('id') ?? $this->mitraUji('Mitra Uji Otomatis'));
    }
}
