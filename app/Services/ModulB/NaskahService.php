<?php

namespace App\Services\ModulB;

use App\Models\ModulB\Adendum;
use App\Models\ModulB\Mitra;
use App\Models\ModulB\Naskah;
use App\Models\ModulB\NaskahRiwayat;
use App\Models\ModulB\NaskahTridharma;
use App\Models\ModulB\NaskahUnit;
use App\Models\ModulB\VNaskah;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class NaskahService
{
    /**
     * Kolom yang dicatat di Riwayat Edit (koreksi data), urutan & label sama dengan FE (naskah-adendum.js).
     */
    public const LABEL_KOREKSI = [
        'judul' => 'Judul dokumen',
        'nomor_dokumen' => 'Nomor dokumen',
        'mitra_nama' => 'Nama mitra',
        'asal_mitra' => 'Asal mitra',
        'bidang_mitra' => 'Bidang mitra',
        'alamat_mitra' => 'Alamat mitra',
        'cakupan' => 'Fakultas / Prodi',
        'tridharma' => 'Tri Dharma',
        'is_magang' => 'Kerjasama magang',
        'is_pembelajaran_luar_kampus' => 'Pembelajaran luar kampus (MBKM)',
        'keterangan_tanggal_asli' => 'Keterangan tanggal asli',
        'penandatangan_itdel' => 'Penandatangan IT Del',
        'penandatangan_mitra' => 'Penandatangan mitra',
    ];

    /**
     * Kolom yang terkunci saat Edit naskah Aktif / Akan berakhir (Figma 594:46324):
     * naskah induk & tanggal hanya berubah lewat Adendum / Perpanjang.
     */
    public const KOLOM_TERKUNCI_AKTIF = [
        'induk_id' => 'Naskah induk',
        'perpanjangan_dari_id' => 'Naskah asal perpanjangan',
        'tgl_mulai' => 'Tanggal mulai',
        'tgl_berakhir' => 'Tanggal berakhir',
        'is_tanpa_batas_waktu' => 'Tanpa batas waktu',
    ];

    /**
     * Perubahan alamat mitra pada create() / update() terakhir yang berhasil (untuk dicatat controller di audit log),
     * bentuk ['mitra_id' => int, 'lama' => ?string, 'baru' => string]; null bila tidak ada perubahan.
     */
    public ?array $perubahanAlamatMitra = null;

    /**
     * Syarat naskah boleh berstatus Aktif (audit siklus hidup #5), dengan label untuk pesan ke admin.
     * Sama dengan constraint chk_naskah_terbit_wajib, ditambah: IA wajib punya induk, tingkat Unit
     * wajib punya minimal satu unit, dan tgl_berakhir wajib kecuali ditandai tanpa batas waktu (#7). Kolom `berkas_pdf` sendirian = label "Perlu PDF".
     */
    public const SYARAT_TERBIT = [
        'mitra_id' => 'Mitra',
        'nomor_dokumen' => 'Nomor dokumen',
        'judul' => 'Judul dokumen',
        'tgl_mulai' => 'Tanggal mulai',
        'tgl_berakhir' => 'Tanggal berakhir (atau tandai Tanpa batas waktu)',
        'tingkat' => 'Tingkat',
        'induk_id' => 'Naskah induk',
        'units' => 'Fakultas / Prodi',
        'berkas_pdf' => 'Dokumen PDF',
    ];

    /**
     * Hasil status create() / update() terakhir untuk balasan controller:
     * true bila klien meminta Aktif tetapi data belum lengkap sehingga disimpan sebagai Draft.
     */
    public bool $diturunkanKeDraf = false;

    /** @var list<string> Kolom syarat terbit yang masih kurang pada naskah hasil create() / update() terakhir. */
    public array $kolomKurang = [];

    /**
     * Deteksi potensi duplikat berdasarkan:
     * 1) (jenis, lower(nomor_dokumen))
     * 2) (jenis, mitra_id, lower(judul), tgl_mulai)
     */
    public function cekDuplikat(array $criteria, ?int $excludeId = null): Collection
    {
        $jenis = $criteria['jenis'] ?? null;
        $mitraId = $criteria['mitra_id'] ?? null;
        $nomorDokumen = isset($criteria['nomor_dokumen']) ? trim((string) $criteria['nomor_dokumen']) : '';
        $judul = isset($criteria['judul']) ? trim((string) $criteria['judul']) : '';
        $tglMulai = $criteria['tgl_mulai'] ?? null;

        if (! $jenis) {
            return collect();
        }

        $hasNomor = $nomorDokumen !== '';
        $hasKombinasiJudul = $mitraId !== null && $judul !== '' && ! empty($tglMulai);

        if (! $hasNomor && ! $hasKombinasiJudul) {
            return collect();
        }

        $query = Naskah::query()
            ->with('mitra:id,nama')
            ->where('jenis', $jenis)
            ->when($excludeId !== null, fn ($q) => $q->where('id', '!=', $excludeId))
            ->where(function ($sub) use ($hasNomor, $nomorDokumen, $hasKombinasiJudul, $mitraId, $judul, $tglMulai): void {
                if ($hasNomor) {
                    $sub->whereRaw('lower(nomor_dokumen) = lower(?)', [$nomorDokumen]);
                }

                if ($hasKombinasiJudul) {
                    $method = $hasNomor ? 'orWhere' : 'where';
                    $sub->{$method}(function ($combo) use ($mitraId, $judul, $tglMulai): void {
                        $combo->where('mitra_id', $mitraId)
                            ->whereRaw('lower(judul) = lower(?)', [$judul])
                            ->whereDate('tgl_mulai', $tglMulai);
                    });
                }
            });

        return $query->orderBy('id')->get()->map(function (Naskah $row) use ($hasNomor, $nomorDokumen, $hasKombinasiJudul, $mitraId, $judul, $tglMulai): array {
            $alasan = [];
            if ($hasNomor && $row->nomor_dokumen !== null && mb_strtolower($row->nomor_dokumen) === mb_strtolower($nomorDokumen)) {
                $alasan[] = 'Nomor dokumen sama pada jenis naskah yang sama';
            }
            if (
                $hasKombinasiJudul
                && (int) $row->mitra_id === (int) $mitraId
                && $row->judul !== null
                && mb_strtolower($row->judul) === mb_strtolower($judul)
                && $row->tgl_mulai?->format('Y-m-d') === (string) $tglMulai
            ) {
                $alasan[] = 'Kombinasi jenis, mitra, judul, dan tanggal mulai sama';
            }

            return [
                'id' => (int) $row->id,
                'kode_dokumen' => $row->kode_dokumen,
                'jenis' => $row->jenis,
                'mitra_id' => $row->mitra_id ? (int) $row->mitra_id : null,
                'mitra_nama' => $row->mitra?->nama,
                'nomor_dokumen' => $row->nomor_dokumen,
                'judul' => $row->judul,
                'tgl_mulai' => $row->tgl_mulai?->format('Y-m-d'),
                'status' => $row->status,
                'alasan_cocok' => $alasan,
            ];
        });
    }

    /**
     * Kolom syarat terbit (kunci SYARAT_TERBIT) yang masih kosong.
     *
     * @return list<string>
     */
    public function kolomKurang(array $attrs, array $units): array
    {
        $kurang = [];
        foreach (['mitra_id', 'nomor_dokumen', 'judul', 'tgl_mulai', 'tgl_berakhir', 'tingkat'] as $kolom) {
            if ($kolom === 'tgl_berakhir' && ! empty($attrs['is_tanpa_batas_waktu'])) {
                continue;
            }
            if (blank($attrs[$kolom] ?? null)) {
                $kurang[] = $kolom;
            }
        }

        if (($attrs['jenis'] ?? null) === 'IA' && blank($attrs['induk_id'] ?? null)) {
            $kurang[] = 'induk_id';
        }

        if (($attrs['tingkat'] ?? null) === 'Unit' && count($units) < 1) {
            $kurang[] = 'units';
        }

        if (blank($attrs['berkas_pdf_path'] ?? null)) {
            $kurang[] = 'berkas_pdf';
        }

        return $kurang;
    }

    /** Label kolom kurang untuk pesan, mis. "Nomor dokumen, Dokumen PDF". */
    public function teksKolomKurang(array $kolom): string
    {
        return implode(', ', array_map(fn ($k) => self::SYARAT_TERBIT[$k] ?? $k, $kolom));
    }

    /**
     * Hitung label_draf otomatis bila status = Draft. Selalu dihitung server (audit #5), kiriman klien diabaikan.
     */
    public function hitungLabelDraf(array $attrs, array $units): ?string
    {
        if (($attrs['status'] ?? 'Draft') !== 'Draft') {
            return null;
        }

        $kurang = $this->kolomKurang($attrs, $units);
        if ($kurang === []) {
            return null;
        }

        return $kurang === ['berkas_pdf'] ? 'Perlu PDF' : 'Belum lengkap';
    }

    public function create(
        array $data,
        int $penggunaId,
        ?UploadedFile $pdfFile = null,
        ?UploadedFile $lampiranFile = null
    ): Naskah {
        // Audit #7: dicek sebelum berkas disimpan agar tidak ada berkas yatim saat ditolak.
        $this->tolakTanpaBatasBertentangan($data);

        // Audit B3: path berkas hanya dari unggahan, tidak pernah dari teks kiriman klien.
        $pdfPath = $pdfFile ? $this->storeFile($pdfFile, 'modul-b/naskah/pdf') : null;
        $lampiranPath = $lampiranFile ? $this->storeFile($lampiranFile, 'modul-b/naskah/lampiran') : null;

        $units = $this->normalizeUnits($data['units'] ?? []);
        $tridharma = $this->normalizeTridharma($data['tridharma'] ?? []);

        // Audit #5: status dari klien hanya niat. Tanpa status = Draft; minta Aktif tetapi data belum
        // lengkap = tetap disimpan sebagai Draft (bukan error). Nonaktif ditangani terpisah (audit #6).
        $status = $data['status'] ?? 'Draft';
        $payload = [
            'jenis' => $data['jenis'],
            'induk_id' => $data['induk_id'] ?? null,
            // Audit #8: request simpan/edit tidak lagi menerima kolom ini; hanya perpanjang() yang mengisinya.
            'perpanjangan_dari_id' => $data['perpanjangan_dari_id'] ?? null,
            'mitra_id' => $data['mitra_id'] ?? null,
            'nomor_dokumen' => isset($data['nomor_dokumen']) ? trim((string) $data['nomor_dokumen']) : null,
            'judul' => isset($data['judul']) ? trim((string) $data['judul']) : null,
            'tgl_mulai' => $data['tgl_mulai'] ?? null,
            'tgl_berakhir' => $data['tgl_berakhir'] ?? null,
            'tingkat' => $data['tingkat'] ?? null,
            'is_magang' => (bool) ($data['is_magang'] ?? false),
            'is_tanpa_batas_waktu' => (bool) ($data['is_tanpa_batas_waktu'] ?? false),
            'is_pembelajaran_luar_kampus' => (bool) ($data['is_pembelajaran_luar_kampus'] ?? false),
            'keterangan_tanggal_asli' => $this->teksAtauNull($data['keterangan_tanggal_asli'] ?? null),
            'penandatangan_itdel' => $data['penandatangan_itdel'] ?? null,
            'penandatangan_mitra' => $data['penandatangan_mitra'] ?? null,
            'berkas_pdf_path' => $pdfPath,
            'berkas_lampiran_path' => $lampiranPath,
            'status' => $status,
            'alasan_tetap_simpan' => $data['alasan_tetap_simpan'] ?? null,
            'dibuat_oleh' => $penggunaId,
        ];

        $this->kolomKurang = $this->kolomKurang($payload, $units);
        $this->diturunkanKeDraf = $status === 'Aktif' && $this->kolomKurang !== [];
        if ($this->diturunkanKeDraf) {
            $payload['status'] = 'Draft';
        }

        $payload['label_draf'] = $this->hitungLabelDraf($payload, $units);

        $this->perubahanAlamatMitra = null;
        $alamatMitra = isset($data['alamat_mitra']) ? trim((string) $data['alamat_mitra']) : '';

        try {
            $hasil = DB::transaction(function () use ($payload, $units, $tridharma, $alamatMitra): array {
                // Audit B14: alamat mitra ikut transaksi naskah. Bila simpan naskah gagal, alamat ikut batal.
                $perubahan = $this->terapkanAlamatMitra($payload['mitra_id'], $alamatMitra);

                $naskah = Naskah::create($payload);
                $this->syncUnits($naskah->id, $units);
                $this->syncTridharma($naskah->id, $tridharma);

                return [$naskah->refresh(), $perubahan];
            });

            [$naskah, $this->perubahanAlamatMitra] = $hasil;

            return $naskah;
        } catch (\Throwable $e) {
            if ($pdfFile && $pdfPath) {
                Storage::disk('local')->delete($pdfPath);
            }
            if ($lampiranFile && $lampiranPath) {
                Storage::disk('local')->delete($lampiranPath);
            }
            throw $e;
        }
    }

    public function update(
        Naskah $naskah,
        array $data,
        ?UploadedFile $pdfFile = null,
        ?UploadedFile $lampiranFile = null,
        ?int $penggunaId = null
    ): Naskah {
        $statusTerkini = VNaskah::find($naskah->id)?->status_terkini ?? $naskah->status;

        if ($statusTerkini === 'Nonaktif') {
            throw new UnprocessableEntityHttpException(
                'Naskah berstatus Nonaktif tidak dapat diubah. Gunakan fitur Perpanjang.'
            );
        }

        if ($statusTerkini === 'Aktif') {
            if ($pdfFile !== null) {
                throw new UnprocessableEntityHttpException(
                    'Dokumen PDF naskah Aktif yang sudah ditandatangani tidak dapat diganti lewat Edit. Gunakan fitur Adendum untuk mengunggah dokumen perubahan.'
                );
            }

            if (isset($data['status']) && $data['status'] !== 'Aktif') {
                throw new UnprocessableEntityHttpException(
                    'Status naskah Aktif tidak dapat diubah kembali menjadi ' . $data['status'] . ' lewat Edit.'
                );
            }

            $this->tolakKolomTerkunci($naskah, $data);
        }

        // Edit (koreksi) naskah yang sudah berlaku dicatat di Riwayat; Draft tidak.
        $catatRiwayat = $statusTerkini !== 'Draft';
        $sebelum = $catatRiwayat ? $this->snapshotKoreksi($naskah) : null;

        $newPdfPath = $pdfFile ? $this->storeFile($pdfFile, 'modul-b/naskah/pdf') : null;
        $newLampiranPath = $lampiranFile ? $this->storeFile($lampiranFile, 'modul-b/naskah/lampiran') : null;
        $oldPdfPath = $naskah->berkas_pdf_path;
        $oldLampiranPath = $naskah->berkas_lampiran_path;

        $hasUnitsInput = array_key_exists('units', $data);
        $hasTridharmaInput = array_key_exists('tridharma', $data);
        $units = $hasUnitsInput
            ? $this->normalizeUnits($data['units'] ?? [])
            : $naskah->units()->get(['fakultas_id', 'prodi_id'])->map(fn ($u) => [
                'fakultas_id' => (int) $u->fakultas_id,
                'prodi_id' => $u->prodi_id !== null ? (int) $u->prodi_id : null,
            ])->all();

        // Jika tingkat diubah menjadi Institusi dan units tidak dikirim, bersihkan units
        $targetTingkat = array_key_exists('tingkat', $data) ? $data['tingkat'] : $naskah->tingkat;
        if ($targetTingkat === 'Institusi' && ! $hasUnitsInput) {
            $units = [];
            $hasUnitsInput = true;
        }

        $updatableFields = [
            'induk_id',
            // perpanjangan_dari_id sengaja tidak ada (audit #8): hanya lewat perpanjang().
            'mitra_id',
            'nomor_dokumen',
            'judul',
            'tgl_mulai',
            'tgl_berakhir',
            'tingkat',
            'is_magang',
            'is_tanpa_batas_waktu',
            'is_pembelajaran_luar_kampus',
            'keterangan_tanggal_asli',
            'penandatangan_itdel',
            'penandatangan_mitra',
            // berkas_pdf_path / berkas_lampiran_path sengaja tidak ada (audit B3): hanya diisi dari unggahan di bawah.
            'status',
            // label_draf sengaja tidak ada (audit #5): selalu dihitung server.
            'alasan_tetap_simpan',
        ];

        $updates = [];
        foreach ($updatableFields as $field) {
            if (array_key_exists($field, $data)) {
                $updates[$field] = $data[$field];
            }
        }
        if (array_key_exists('keterangan_tanggal_asli', $updates)) {
            $updates['keterangan_tanggal_asli'] = $this->teksAtauNull($updates['keterangan_tanggal_asli']);
        }

        if ($newPdfPath !== null) {
            $updates['berkas_pdf_path'] = $newPdfPath;
        }
        if ($newLampiranPath !== null) {
            $updates['berkas_lampiran_path'] = $newLampiranPath;
        }

        $koreksiMitra = array_key_exists('mitra_nama', $data)
            || array_key_exists('asal_mitra', $data)
            || array_key_exists('bidang_mitra', $data)
            || array_key_exists('alamat_mitra', $data);

        $this->perubahanAlamatMitra = null;
        $perubahanAlamat = null;
        $this->diturunkanKeDraf = false;
        $this->kolomKurang = [];
        $kolomKelengkapan = [
            'jenis', 'induk_id', 'mitra_id', 'nomor_dokumen', 'judul', 'tgl_mulai', 'tgl_berakhir',
            'is_tanpa_batas_waktu', 'tingkat', 'berkas_pdf_path',
        ];
        $kurangSebelum = $this->kolomKurang($naskah->only($kolomKelengkapan), $naskah->units()->get(['fakultas_id'])->all());

        try {
            $updated = DB::transaction(function () use ($naskah, $updates, $hasUnitsInput, $units, $hasTridharmaInput, $data, $koreksiMitra, $catatRiwayat, $sebelum, $penggunaId, &$perubahanAlamat, $statusTerkini, $kurangSebelum): Naskah {
                if ($koreksiMitra) {
                    $kandidat = array_key_exists('mitra_id', $updates) ? $updates['mitra_id'] : $naskah->mitra_id;
                    $alamatSebelum = $kandidat ? Mitra::query()->whereKey($kandidat)->value('alamat') : null;

                    $updates['mitra_id'] = $this->koreksiMitra($kandidat, $data);

                    // Audit B14: alamat mitra yang berubah lewat simpan naskah (termasuk Lanjutkan Draf) dicatat controller.
                    if ($kandidat && (int) $updates['mitra_id'] === (int) $kandidat && array_key_exists('alamat_mitra', $data)) {
                        $alamatSesudah = Mitra::query()->whereKey($kandidat)->value('alamat');
                        if ($alamatSesudah !== $alamatSebelum) {
                            $perubahanAlamat = ['mitra_id' => (int) $kandidat, 'lama' => $alamatSebelum, 'baru' => $alamatSesudah];
                        }
                    }
                }

                // Gabungkan state akhir untuk menghitung label_draf otomatis
                $merged = array_merge($naskah->only([
                    'jenis', 'induk_id', 'mitra_id', 'nomor_dokumen', 'judul', 'tgl_mulai', 'tgl_berakhir',
                    'is_tanpa_batas_waktu', 'tingkat', 'berkas_pdf_path', 'status',
                ]), $updates);

                // Audit #7 (di dalam transaksi: berkas baru ikut dihapus bila ditolak).
                $this->tolakTanpaBatasBertentangan($merged);

                // Audit #5: status akhir ditentukan server dari kelengkapan data.
                $kurang = $this->kolomKurang($merged, $units);
                if (($merged['status'] ?? 'Draft') === 'Aktif' && $kurang !== []) {
                    if ($statusTerkini === 'Draft') {
                        // Menerbitkan Draft yang belum lengkap: tetap tersimpan sebagai Draft.
                        $merged['status'] = $updates['status'] = 'Draft';
                        $this->diturunkanKeDraf = true;
                    } elseif ($baruKurang = array_values(array_diff($kurang, $kurangSebelum))) {
                        // Naskah Aktif tidak turun ke Draft lewat Edit: kolom wajib tidak boleh dikosongkan.
                        throw new UnprocessableEntityHttpException(
                            'Naskah Aktif wajib lengkap. Kolom berikut tidak boleh dikosongkan: '
                            . $this->teksKolomKurang($baruKurang) . '.'
                        );
                    }
                }
                $this->kolomKurang = $kurang;
                $updates['label_draf'] = $this->hitungLabelDraf($merged, $units);

                $naskah->fill($updates);
                $naskah->save();

                if ($hasUnitsInput) {
                    $this->syncUnits($naskah->id, $units);
                }

                if ($hasTridharmaInput) {
                    $this->syncTridharma($naskah->id, $this->normalizeTridharma($data['tridharma'] ?? []));
                }

                if ($catatRiwayat) {
                    $this->catatRiwayatEdit($naskah, $sebelum, $penggunaId);
                }

                return $naskah->refresh();
            });
        } catch (\Throwable $e) {
            if ($newPdfPath !== null) {
                Storage::disk('local')->delete($newPdfPath);
            }
            if ($newLampiranPath !== null) {
                Storage::disk('local')->delete($newLampiranPath);
            }
            throw $e;
        }

        if ($newPdfPath !== null && $oldPdfPath && $oldPdfPath !== $newPdfPath) {
            Storage::disk('local')->delete($oldPdfPath);
        }
        if ($newLampiranPath !== null && $oldLampiranPath && $oldLampiranPath !== $newLampiranPath) {
            Storage::disk('local')->delete($oldLampiranPath);
        }

        $this->perubahanAlamatMitra = $perubahanAlamat;

        return $updated;
    }

    public function perpanjang(
        Naskah $sumber,
        array $data,
        int $penggunaId,
        ?UploadedFile $pdfFile = null,
        ?UploadedFile $lampiranFile = null
    ): Naskah {
        $sumber->loadMissing(['units', 'tridharma']);

        $defaultUnits = $sumber->units->map(fn (NaskahUnit $u) => [
            'fakultas_id' => (int) $u->fakultas_id,
            'prodi_id' => $u->prodi_id !== null ? (int) $u->prodi_id : null,
        ])->all();

        $defaultTridharma = $sumber->tridharma->pluck('tridharma')->all();

        $payload = array_merge([
            'jenis' => $sumber->jenis,
            'induk_id' => $sumber->induk_id,
            'mitra_id' => $sumber->mitra_id,
            'judul' => $sumber->judul,
            'tingkat' => $sumber->tingkat,
            'is_magang' => $sumber->is_magang,
            'is_pembelajaran_luar_kampus' => $sumber->is_pembelajaran_luar_kampus,
            'penandatangan_itdel' => $sumber->penandatangan_itdel,
            'penandatangan_mitra' => $sumber->penandatangan_mitra,
            'units' => $defaultUnits,
            'tridharma' => $defaultTridharma,
            'status' => 'Draft',
        ], $data, [
            'jenis' => $sumber->jenis,
            'perpanjangan_dari_id' => $sumber->id,
        ]);

        return $this->create($payload, $penggunaId, $pdfFile, $lampiranFile);
    }

    public function createAdendum(
        Naskah $naskah,
        array $data,
        int $penggunaId,
        UploadedFile $pdfFile
    ): Adendum {
        $pdfPath = $this->storeFile($pdfFile, 'modul-b/adendum/pdf');

        try {
            return Adendum::create([
                'naskah_id' => $naskah->id,
                'nomor' => isset($data['nomor']) ? trim((string) $data['nomor']) : null,
                'tanggal' => $data['tanggal'],
                'keterangan' => $data['keterangan'] ?? null,
                'berkas_pdf_path' => $pdfPath,
                'dibuat_oleh' => $penggunaId,
            ])->refresh();
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($pdfPath);
            throw $e;
        }
    }

    /**
     * Tolak perubahan kolom terkunci pada naskah Aktif. Nilai yang sama dengan data sekarang tetap diterima.
     */
    /**
     * Audit #7: tgl_berakhir terisi sekaligus ditandai tanpa batas waktu = isian bertentangan, ditolak 422.
     */
    protected function tolakTanpaBatasBertentangan(array $attrs): void
    {
        if (! empty($attrs['is_tanpa_batas_waktu']) && filled($attrs['tgl_berakhir'] ?? null)) {
            throw new UnprocessableEntityHttpException(Naskah::PESAN_TANPA_BATAS_BERTENTANGAN);
        }
    }

    protected function tolakKolomTerkunci(Naskah $naskah, array $data): void
    {
        foreach (self::KOLOM_TERKUNCI_AKTIF as $field => $label) {
            if (! array_key_exists($field, $data)) {
                continue;
            }

            $lama = $naskah->{$field};
            $baru = $data[$field];

            if (str_starts_with($field, 'tgl_')) {
                $lama = $lama?->format('Y-m-d');
                $baru = $baru !== null ? date('Y-m-d', strtotime((string) $baru)) : null;
            } elseif (str_starts_with($field, 'is_')) {
                $lama = (bool) $lama ? '1' : '0';
                $baru = filter_var($baru, FILTER_VALIDATE_BOOLEAN) ? '1' : '0';
            }

            if ((string) ($lama ?? '') !== (string) ($baru ?? '')) {
                $saran = str_starts_with($field, 'tgl_')
                    ? 'Masa berlaku hanya bisa diubah lewat Perpanjang.'
                    : 'Gunakan fitur Adendum untuk perubahan dokumen.';

                throw new UnprocessableEntityHttpException(
                    "{$label} naskah Aktif tidak dapat diubah lewat Edit. {$saran}"
                );
            }
        }
    }

    /**
     * Audit B14: perbarui alamat mitra dari form Catat. Dipanggil di dalam transaksi simpan naskah.
     * Alamat kosong tidak menghapus alamat lama; alamat yang sama tidak dianggap perubahan.
     *
     * @return array{mitra_id: int, lama: ?string, baru: string}|null
     */
    protected function terapkanAlamatMitra(?int $mitraId, string $alamat): ?array
    {
        if (! $mitraId || $alamat === '') {
            return null;
        }

        $mitra = Mitra::query()->lockForUpdate()->find($mitraId);
        if (! $mitra) {
            return null;
        }

        $lama = $mitra->alamat;
        if (trim((string) $lama) === $alamat) {
            return null;
        }

        $mitra->alamat = $alamat;
        $mitra->save();

        return ['mitra_id' => (int) $mitra->id, 'lama' => $lama, 'baru' => $alamat];
    }

    /**
     * Koreksi data mitra yang terhubung ke naskah (salah ketik nama / asal / bidang / alamat).
     * - Nama baru sama dengan mitra lain yang sudah ada: naskah dipindah ke mitra tersebut (nama mitra unik).
     * - Selain itu mitra yang terhubung diganti namanya, sehingga naskah lain dengan mitra yang sama ikut terkoreksi.
     * - Naskah belum punya mitra: dicari berdasarkan nama, dibuat bila belum ada.
     */
    protected function koreksiMitra(?int $mitraId, array $data): ?int
    {
        $mitra = $mitraId ? Mitra::find($mitraId) : null;

        $nama = array_key_exists('mitra_nama', $data) ? trim((string) $data['mitra_nama']) : '';
        if ($nama !== '') {
            $sama = Mitra::query()->whereRaw('lower(btrim(nama)) = lower(?)', [$nama])->first();

            if ($sama && (! $mitra || (int) $sama->id !== (int) $mitra->id)) {
                // Audit N2 / B13: naskah dipindah ke mitra yang sudah ada. Asal, bidang, dan alamat di form
                // masih milik mitra lama, jadi jangan ditimpakan ke mitra tujuan (dipakai naskah lain dan peta Beranda).
                return (int) $sama->id;
            } elseif ($mitra) {
                $mitra->nama = $nama;
            } else {
                $mitra = new Mitra(['nama' => $nama]);
            }
        }

        if (! $mitra) {
            return $mitraId;
        }

        foreach (['asal_mitra', 'bidang_mitra'] as $field) {
            if (! array_key_exists($field, $data)) {
                continue;
            }
            // FE menyatukan 'Lokal' dan 'Lokal/Wilayah' menjadi satu pilihan: jangan timpa nilai 'Lokal' yang sudah ada.
            if ($field === 'asal_mitra' && $data[$field] === 'Lokal/Wilayah' && $mitra->asal_mitra === 'Lokal') {
                continue;
            }
            $mitra->{$field} = $data[$field];
        }

        if (array_key_exists('alamat_mitra', $data)) {
            $alamat = trim((string) $data['alamat_mitra']);
            $mitra->alamat = $alamat !== '' ? $alamat : null;
        }

        if (! $mitra->exists || $mitra->isDirty()) {
            $mitra->save();
        }

        return (int) $mitra->id;
    }

    /**
     * Nilai tampilan kolom-kolom yang bisa dikoreksi lewat Edit, untuk dibandingkan sebelum & sesudah simpan.
     */
    protected function snapshotKoreksi(Naskah $naskah): array
    {
        $naskah->unsetRelation('mitra')->unsetRelation('units')->unsetRelation('tridharma');
        $naskah->load(['mitra', 'units.fakultas', 'units.prodi', 'tridharma']);

        $asal = $naskah->mitra?->asal_mitra;
        $tridharma = $naskah->tridharma->pluck('tridharma')
            ->sortBy(fn ($item) => array_search($item, Naskah::TRIDHARMA_OPTIONS, true))
            ->values()
            ->all();

        return [
            'judul' => $naskah->judul,
            'nomor_dokumen' => $naskah->nomor_dokumen,
            'mitra_nama' => $naskah->mitra?->nama,
            'asal_mitra' => $asal === 'Lokal' ? 'Lokal/Wilayah' : $asal,
            'bidang_mitra' => $naskah->mitra?->bidang_mitra,
            'alamat_mitra' => $naskah->mitra?->alamat,
            'cakupan' => $this->teksCakupan($naskah),
            'tridharma' => $tridharma ? implode(', ', $tridharma) : null,
            'is_magang' => $naskah->is_magang ? 'Ya' : 'Tidak',
            'is_pembelajaran_luar_kampus' => $naskah->is_pembelajaran_luar_kampus ? 'Ya' : 'Tidak',
            'keterangan_tanggal_asli' => $naskah->keterangan_tanggal_asli,
            'penandatangan_itdel' => $naskah->penandatangan_itdel,
            'penandatangan_mitra' => $naskah->penandatangan_mitra,
        ];
    }

    /** Teks yang sudah di-trim, atau null bila kosong. */
    protected function teksAtauNull(mixed $value): ?string
    {
        $teks = trim((string) ($value ?? ''));

        return $teks === '' ? null : $teks;
    }

    /** "Institusi", atau "FITE: Informatika, Sistem Informasi; FV" (urut kode fakultas). */
    protected function teksCakupan(Naskah $naskah): string
    {
        if ($naskah->tingkat === 'Institusi' || $naskah->units->isEmpty()) {
            return 'Institusi';
        }

        return $naskah->units
            ->groupBy(fn (NaskahUnit $u) => $u->fakultas?->kode ?? (string) $u->fakultas_id)
            ->sortKeys()
            ->map(function ($units, $kode) {
                $prodi = $units->map(fn (NaskahUnit $u) => $u->prodi?->nama)->filter()->sort()->values();

                return $prodi->isEmpty() ? (string) $kode : $kode . ': ' . $prodi->implode(', ');
            })
            ->implode('; ');
    }

    /**
     * Simpan satu entri Riwayat "Data diedit: …" bila ada kolom yang berubah.
     */
    protected function catatRiwayatEdit(Naskah $naskah, array $sebelum, ?int $penggunaId): ?NaskahRiwayat
    {
        $sesudah = $this->snapshotKoreksi($naskah);

        $perubahan = [];
        foreach (self::LABEL_KOREKSI as $field => $label) {
            $lama = $sebelum[$field] ?? null;
            $baru = $sesudah[$field] ?? null;
            if (trim((string) $lama) === trim((string) $baru)) {
                continue;
            }
            $perubahan[] = [
                'field' => $field,
                'label' => $label,
                'lama' => $lama,
                'baru' => $baru,
            ];
        }

        if ($perubahan === []) {
            return null;
        }

        $daftar = implode(', ', array_map(
            fn (array $p) => mb_strtolower(mb_substr($p['label'], 0, 1)) . mb_substr($p['label'], 1),
            $perubahan
        ));

        return NaskahRiwayat::create([
            'naskah_id' => $naskah->id,
            'aksi' => 'Edit',
            'ringkasan' => "Data diedit: {$daftar}",
            'perubahan' => $perubahan,
            'dibuat_oleh' => $penggunaId,
        ]);
    }

    protected function storeFile(UploadedFile $file, string $directory): string
    {
        return $file->store($directory, 'local');
    }

    protected function normalizeUnits(array $units): array
    {
        $normalized = [];
        $seen = [];

        foreach ($units as $unit) {
            if (! is_array($unit) || ! isset($unit['fakultas_id'])) {
                continue;
            }
            $fakultasId = (int) $unit['fakultas_id'];
            $prodiId = isset($unit['prodi_id']) && $unit['prodi_id'] !== '' ? (int) $unit['prodi_id'] : null;
            $key = $fakultasId . ':' . ($prodiId ?? 'null');
            if (! isset($seen[$key])) {
                $seen[$key] = true;
                $normalized[] = [
                    'fakultas_id' => $fakultasId,
                    'prodi_id' => $prodiId,
                ];
            }
        }

        return $normalized;
    }

    protected function normalizeTridharma(array $items): array
    {
        return array_values(array_unique(array_filter(
            $items,
            fn ($item) => is_string($item) && in_array($item, Naskah::TRIDHARMA_OPTIONS, true)
        )));
    }

    protected function syncUnits(int $naskahId, array $units): void
    {
        NaskahUnit::where('naskah_id', $naskahId)->delete();

        foreach ($units as $unit) {
            NaskahUnit::create([
                'naskah_id' => $naskahId,
                'fakultas_id' => $unit['fakultas_id'],
                'prodi_id' => $unit['prodi_id'],
            ]);
        }
    }

    protected function syncTridharma(int $naskahId, array $tridharma): void
    {
        NaskahTridharma::where('naskah_id', $naskahId)->delete();

        foreach ($tridharma as $item) {
            NaskahTridharma::create([
                'naskah_id' => $naskahId,
                'tridharma' => $item,
            ]);
        }
    }
}
