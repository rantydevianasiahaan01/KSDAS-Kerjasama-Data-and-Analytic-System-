<?php

namespace App\Services\ModulB;

use App\Models\ModulB\Fakultas;
use App\Models\ModulB\ImporBaris;
use App\Models\ModulB\ImporBatch;
use App\Models\ModulB\Mitra;
use App\Models\ModulB\Naskah;
use App\Models\ModulB\Prodi;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class ImporService
{
    /** Batas bawah tahun wajar dokumen kerja sama (menolak tanggal placeholder Excel 1900-01-01 / BUG-004). */
    private const MIN_REASONABLE_DATE = '1970-01-01';

    /**
     * Audit B7: teks di kolom tgl_berakhir yang berarti naskah berlaku tanpa batas waktu
     * (dibandingkan setelah huruf kecil dan spasi dirapikan).
     */
    private const TEKS_TANPA_BATAS = ['masih berlaku', 'tidak terbatas', 'tanpa batas', 'tanpa batas waktu'];

    public function __construct(
        protected NaskahService $naskahService,
    ) {}

    public function pratinjau(UploadedFile $file, string $jenis, int $penggunaId): ImporBatch
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheet = $this->sheetData($spreadsheet, $jenis);
        $rows = $sheet->toArray(null, true, false, false);

        if (count($rows) < 2) {
            throw new UnprocessableEntityHttpException('File tidak memiliki data baris untuk diimpor.');
        }

        $headerRow = array_shift($rows);
        $headers = array_map(fn ($h) => $this->normalizeHeader((string) $h), $headerRow);
        $this->tolakTemplateBerinduk($headers, $rows, $jenis);

        $fakultasByKode = Fakultas::all()->keyBy(fn (Fakultas $f) => strtoupper($f->kode));
        $prodiByKode = Prodi::all()->keyBy(fn (Prodi $p) => strtoupper($p->kode));

        $parsedBaris = [];
        $jumlahValid = 0;
        $jumlahAnomali = 0;
        $seenNomorDokumen = [];
        $seenKombinasi = [];

        foreach ($rows as $idx => $rawRow) {
            $excelRowNum = $idx + 2;

            $assoc = [];
            $isEmpty = true;
            foreach ($headers as $colIdx => $key) {
                if ($key === '') {
                    continue;
                }
                $val = $rawRow[$colIdx] ?? null;
                if ($val !== null && trim((string) $val) !== '') {
                    $isEmpty = false;
                }
                $assoc[$key] = is_string($val) ? trim($val) : $val;
            }

            if ($isEmpty) {
                continue;
            }

            $mapped = $this->mapRow($assoc);
            $alasan = [];
            // Audit B7: catatan untuk baris yang tetap Valid (mis. "Masih Berlaku" ditafsirkan tanpa batas waktu).
            $catatan = [];
            $duplikatId = null;

            if ($mapped['mitra_nama'] === null) {
                $alasan[] = 'Nama mitra wajib diisi.';
            }
            if ($mapped['nomor_dokumen_placeholder'] !== null) {
                $alasan[] = "Nomor dokumen tidak valid ('{$mapped['nomor_dokumen_placeholder']}' dianggap kosong).";
            } elseif ($mapped['nomor_dokumen'] === null) {
                $alasan[] = 'Nomor dokumen wajib diisi.';
            }
            if ($mapped['judul'] === null) {
                $alasan[] = 'Judul naskah wajib diisi.';
            }
            if ($mapped['tgl_mulai_raw'] !== null && $mapped['tgl_mulai'] === null) {
                // Audit B7: teks bukan tanggal (mis. "TA 2526-1 & 2") tidak ditafsirkan; teksnya disimpan di naskah.
                $alasan[] = "Format tgl_mulai tidak valid ('{$mapped['tgl_mulai_raw']}'); teks disimpan di keterangan tanggal asli, isi tanggal manual.";
            } elseif ($mapped['tgl_mulai'] === null) {
                $alasan[] = 'Tanggal mulai wajib diisi.';
            } elseif ($mapped['tgl_mulai'] < self::MIN_REASONABLE_DATE) {
                $alasan[] = "Tanggal mulai tidak wajar ({$mapped['tgl_mulai']}).";
            }
            if ($mapped['is_tanpa_batas_waktu']) {
                $catatan[] = "tgl_berakhir '{$mapped['tgl_berakhir_raw']}' ditafsirkan sebagai tanpa batas waktu.";
            } elseif ($mapped['tgl_berakhir_raw'] !== null && $mapped['tgl_berakhir'] === null) {
                $alasan[] = "Format tgl_berakhir tidak valid ('{$mapped['tgl_berakhir_raw']}'); teks disimpan di keterangan tanggal asli, isi tanggal manual.";
            } elseif ($mapped['tgl_berakhir_raw'] === null) {
                // Temuan SQA 15/12: kosong/"NA" dulu dinilai Valid, padahal setelah diimpor pasti "Belum lengkap" (audit #7).
                $alasan[] = "Tanggal berakhir wajib diisi (kosong/NA). Bila naskah berlaku tanpa batas, tulis 'Tanpa batas waktu'.";
            } elseif ($mapped['tgl_berakhir'] !== null && $mapped['tgl_berakhir'] < self::MIN_REASONABLE_DATE) {
                $alasan[] = "Tanggal berakhir tidak wajar ({$mapped['tgl_berakhir']}).";
            }
            if (
                $mapped['tgl_mulai'] !== null
                && $mapped['tgl_berakhir'] !== null
                && $mapped['tgl_mulai'] >= self::MIN_REASONABLE_DATE
                && $mapped['tgl_berakhir'] >= self::MIN_REASONABLE_DATE
                && $mapped['tgl_berakhir'] < $mapped['tgl_mulai']
            ) {
                $alasan[] = 'Tanggal berakhir tidak boleh lebih awal dari tanggal mulai.';
            }

            if ($mapped['asal_mitra'] !== null && ! in_array($mapped['asal_mitra'], Mitra::ASAL_OPTIONS, true)) {
                $alasan[] = "asal_mitra tidak valid: {$mapped['asal_mitra']}.";
            }
            if ($mapped['bidang_mitra'] !== null && ! in_array($mapped['bidang_mitra'], Mitra::BIDANG_OPTIONS, true)) {
                $alasan[] = "bidang_mitra tidak valid: {$mapped['bidang_mitra']}.";
            }

            if ($mapped['tingkat'] === null) {
                // Tingkat termasuk syarat lengkap (NaskahService::kolomKurang), jadi kosong = Anomali agar konsisten dengan hasil impor.
                $alasan[] = 'Tingkat wajib diisi (Institusi atau Unit).';
            } elseif (! in_array($mapped['tingkat'], Naskah::TINGKAT_OPTIONS, true)) {
                $alasan[] = "tingkat tidak valid: {$mapped['tingkat']}.";
            }

            // Validasi unit (fakultas/prodi) bila tingkat = Unit atau kolom fakultas/prodi terisi
            foreach ($mapped['fakultas_codes'] as $kodeFak) {
                if (! $fakultasByKode->has(strtoupper($kodeFak))) {
                    $alasan[] = "Kode fakultas tidak ditemukan: {$kodeFak}.";
                }
            }
            foreach ($mapped['prodi_codes'] as $kodeProdi) {
                if (! $prodiByKode->has(strtoupper($kodeProdi))) {
                    $alasan[] = "Kode prodi tidak ditemukan: {$kodeProdi}.";
                }
            }
            if ($mapped['tingkat'] === 'Unit' && empty($mapped['fakultas_codes']) && empty($mapped['prodi_codes'])) {
                $alasan[] = 'Naskah tingkat Unit wajib mencantumkan minimal 1 kode fakultas atau prodi.';
            }

            foreach ($mapped['tridharma'] as $tri) {
                if (! in_array($tri, Naskah::TRIDHARMA_OPTIONS, true)) {
                    $alasan[] = "Tridharma tidak valid: {$tri}.";
                }
            }

            // Validasi induk untuk PKS/IA
            if ($jenis === 'MoU' && $mapped['induk_ref'] !== null) {
                $alasan[] = 'MoU tidak boleh memiliki induk.';
            } elseif ($mapped['induk_ref'] !== null) {
                $induk = $this->resolveInduk($mapped['induk_ref']);
                if (! $induk) {
                    $alasan[] = "Naskah induk tidak ditemukan: {$mapped['induk_ref']}.";
                } elseif ($jenis === 'PKS' && $induk->jenis !== 'MoU') {
                    $alasan[] = "Induk PKS harus berjenis MoU (ditemukan: {$induk->jenis}).";
                } elseif ($jenis === 'IA' && $induk->jenis !== 'PKS') {
                    $alasan[] = "Induk IA harus berjenis PKS (ditemukan: {$induk->jenis}).";
                }
            } elseif ($jenis === 'IA') {
                $alasan[] = 'Naskah IA wajib mencantumkan referensi induk PKS.';
            }

            // Cek duplikat terhadap naskah eksisting
            $mitraExisting = $mapped['mitra_nama'] !== null
                ? Mitra::whereRaw('lower(btrim(nama)) = lower(btrim(?))', [$mapped['mitra_nama']])->first()
                : null;

            $duplikatList = $this->naskahService->cekDuplikat([
                'jenis' => $jenis,
                'mitra_id' => $mitraExisting?->id,
                'nomor_dokumen' => $mapped['nomor_dokumen'],
                'judul' => $mapped['judul'],
                'tgl_mulai' => $mapped['tgl_mulai'],
            ]);

            if ($duplikatList->isNotEmpty()) {
                $firstDup = $duplikatList->first();
                $duplikatId = $firstDup['id'];
                $alasan[] = "Terdeteksi duplikat dengan naskah {$firstDup['kode_dokumen']}.";
            }

            // Audit BUG-005 (TC-IMP-15, TC-IMP-17): deteksi dugaan duplikat antarbaris dalam satu file yang sama
            if ($mapped['nomor_dokumen'] !== null) {
                $nomorKey = mb_strtolower((string) $this->collapseSpaces($mapped['nomor_dokumen']));
                if (isset($seenNomorDokumen[$nomorKey])) {
                    $alasan[] = "Terdeteksi dugaan duplikat dalam file: nomor dokumen sama dengan baris {$seenNomorDokumen[$nomorKey]}.";
                } else {
                    $seenNomorDokumen[$nomorKey] = $excelRowNum;
                }
            }

            if (
                $mapped['mitra_nama'] !== null
                && $mapped['judul'] !== null
                && $mapped['tgl_mulai'] !== null
                && $mapped['tgl_mulai'] >= self::MIN_REASONABLE_DATE
            ) {
                $kombinasiKey = mb_strtolower($mapped['mitra_nama'])
                    . '|' . mb_strtolower($mapped['judul'])
                    . '|' . $mapped['tgl_mulai'];
                if (isset($seenKombinasi[$kombinasiKey])) {
                    $alasan[] = "Terdeteksi dugaan duplikat dalam file: kombinasi mitra, judul, dan tanggal mulai sama dengan baris {$seenKombinasi[$kombinasiKey]}.";
                } else {
                    $seenKombinasi[$kombinasiKey] = $excelRowNum;
                }
            }

            $hasil = empty($alasan) ? ImporBaris::HASIL_VALID : ImporBaris::HASIL_ANOMALI;
            if ($hasil === ImporBaris::HASIL_VALID) {
                $jumlahValid++;
            } else {
                $jumlahAnomali++;
            }

            $parsedBaris[] = [
                'nomor_baris_excel' => $excelRowNum,
                'data_asli' => $assoc,
                'hasil' => $hasil,
                'alasan' => empty($alasan) ? (empty($catatan) ? null : $catatan) : array_merge($alasan, $catatan),
                'duplikat_naskah_id' => $duplikatId,
                'naskah_id' => null,
            ];
        }

        if (empty($parsedBaris)) {
            throw new UnprocessableEntityHttpException('Tidak ada baris data yang valid/terisi di dalam file.');
        }

        return DB::transaction(function () use ($jenis, $file, $penggunaId, $parsedBaris, $jumlahValid, $jumlahAnomali): ImporBatch {
            $batch = ImporBatch::create([
                'jenis' => $jenis,
                'nama_file' => $file->getClientOriginalName(),
                'pengguna_id' => $penggunaId,
                'jumlah_baris' => count($parsedBaris),
                'jumlah_valid' => $jumlahValid,
                'jumlah_anomali' => $jumlahAnomali,
                'mode_impor' => null,
                'status' => 'Pratinjau',
                'diimpor_pada' => null,
            ]);

            foreach ($parsedBaris as $row) {
                $batch->baris()->create($row);
            }

            return $batch->load('baris');
        });
    }

    /**
     * Sheet yang dibaca. Template resmi memakai nama sheet "Data MoU" / "Data PKS" / "Data IA", jadi template jenis lain
     * langsung ditolak (BUG-034). Berkas tanpa nama sheet itu (mis. CSV) memakai sheet aktif seperti biasa.
     */
    protected function sheetData(Spreadsheet $spreadsheet, string $jenis): Worksheet
    {
        $jenisLain = null;
        foreach ($spreadsheet->getAllSheets() as $sheet) {
            if (preg_match('/^data (mou|pks|ia)$/i', trim($sheet->getTitle()), $cocok) !== 1) {
                continue;
            }
            if (strcasecmp($cocok[1], $jenis) === 0) {
                return $sheet;
            }
            $jenisLain = ['mou' => 'MoU', 'pks' => 'PKS', 'ia' => 'IA'][strtolower($cocok[1])];
        }

        if ($jenisLain !== null) {
            throw new UnprocessableEntityHttpException(
                "File ini adalah template {$jenisLain}, bukan {$jenis}. Gunakan template {$jenis}, atau impor file ini dari menu {$jenisLain}."
            );
        }

        return $spreadsheet->getActiveSheet();
    }

    /**
     * Template CSV lama berkolom sama untuk semua jenis. Bila semua baris di impor MoU punya naskah induk, isinya
     * pasti PKS/IA (MoU tidak punya induk), jadi seluruh file ditolak (BUG-034). Bila hanya sebagian, tetap anomali per baris.
     */
    protected function tolakTemplateBerinduk(array $headers, array $rows, string $jenis): void
    {
        $kolomInduk = array_keys(array_intersect($headers, ['induk_id', 'induk_nomor', 'nomor_induk', 'induk']));
        $terisi = fn ($nilai): bool => $nilai !== null && trim((string) $nilai) !== '' && ! $this->isNaValue($nilai);
        $barisData = array_filter($rows, fn (array $row) => array_filter($row, $terisi) !== []);
        if ($jenis !== 'MoU' || $kolomInduk === [] || $barisData === []) {
            return;
        }

        foreach ($barisData as $row) {
            if (array_filter($kolomInduk, fn (int $kolom) => $terisi($row[$kolom] ?? null)) === []) {
                return;
            }
        }

        throw new UnprocessableEntityHttpException(
            'Semua baris di file ini punya naskah induk, jadi ini data PKS atau IA, bukan MoU. Impor file ini dari menu PKS atau IA.'
        );
    }

    public function eksekusi(ImporBatch $batch, string $modeImpor, int $penggunaId): ImporBatch
    {
        if ($batch->status !== 'Pratinjau') {
            throw new UnprocessableEntityHttpException(
                "Batch impor #{$batch->id} tidak dapat dieksekusi karena berstatus {$batch->status}."
            );
        }

        $fakultasByKode = Fakultas::all()->keyBy(fn (Fakultas $f) => strtoupper($f->kode));
        $prodiByKode = Prodi::all()->keyBy(fn (Prodi $p) => strtoupper($p->kode));

        return DB::transaction(function () use ($batch, $modeImpor, $penggunaId, $fakultasByKode, $prodiByKode): ImporBatch {
            $query = $batch->baris()->orderBy('nomor_baris_excel');
            if ($modeImpor === 'Valid saja') {
                $query->where('hasil', ImporBaris::HASIL_VALID);
            }
            $barisList = $query->get();

            foreach ($barisList as $baris) {
                $mapped = $this->mapRow($baris->data_asli ?? []);

                // Cari atau buat Mitra bila nama mitra tersedia
                $mitraId = null;
                if ($mapped['mitra_nama'] !== null) {
                    $mitra = Mitra::whereRaw('lower(btrim(nama)) = lower(btrim(?))', [$mapped['mitra_nama']])->first();
                    if (! $mitra) {
                        $mitra = Mitra::create([
                            'nama' => $mapped['mitra_nama'],
                            'asal_mitra' => in_array($mapped['asal_mitra'], Mitra::ASAL_OPTIONS, true)
                                ? $mapped['asal_mitra'] : null,
                            'bidang_mitra' => in_array($mapped['bidang_mitra'], Mitra::BIDANG_OPTIONS, true)
                                ? $mapped['bidang_mitra'] : null,
                        ]);
                    }
                    $mitraId = (int) $mitra->id;
                }

                // Resolve induk hanya jika cocok hierarki
                $indukId = null;
                if ($batch->jenis !== 'MoU' && $mapped['induk_ref'] !== null) {
                    $induk = $this->resolveInduk($mapped['induk_ref']);
                    if (
                        $induk
                        && (($batch->jenis === 'PKS' && $induk->jenis === 'MoU')
                            || ($batch->jenis === 'IA' && $induk->jenis === 'PKS'))
                    ) {
                        $indukId = (int) $induk->id;
                    }
                }

                // Validasi tingkat & units
                $tingkat = in_array($mapped['tingkat'], Naskah::TINGKAT_OPTIONS, true)
                    ? $mapped['tingkat']
                    : null;

                $units = [];
                if ($tingkat !== 'Institusi') {
                    foreach ($mapped['prodi_codes'] as $kodeProdi) {
                        $prodi = $prodiByKode->get(strtoupper($kodeProdi));
                        if ($prodi) {
                            $units[] = [
                                'fakultas_id' => (int) $prodi->fakultas_id,
                                'prodi_id' => (int) $prodi->id,
                            ];
                        }
                    }
                    foreach ($mapped['fakultas_codes'] as $kodeFak) {
                        $fak = $fakultasByKode->get(strtoupper($kodeFak));
                        if ($fak) {
                            $units[] = [
                                'fakultas_id' => (int) $fak->id,
                                'prodi_id' => null,
                            ];
                        }
                    }
                }

                $tglMulai = ($mapped['tgl_mulai'] !== null && $mapped['tgl_mulai'] >= self::MIN_REASONABLE_DATE)
                    ? $mapped['tgl_mulai']
                    : null;
                $tglBerakhir = ($mapped['tgl_berakhir'] !== null && $mapped['tgl_berakhir'] >= self::MIN_REASONABLE_DATE)
                    ? $mapped['tgl_berakhir']
                    : null;
                if ($tglMulai !== null && $tglBerakhir !== null && $tglBerakhir < $tglMulai) {
                    $tglBerakhir = null;
                }

                $tridharma = array_values(array_filter(
                    $mapped['tridharma'],
                    fn ($t) => in_array($t, Naskah::TRIDHARMA_OPTIONS, true)
                ));

                $adaDugaanDuplikat = $baris->duplikat_naskah_id !== null
                    || collect($baris->alasan ?? [])->contains(
                        fn ($pesan) => str_contains(mb_strtolower((string) $pesan), 'duplikat')
                    );

                // Impor Excel/CSV disimpan sebagai Draft (Perlu PDF / Belum lengkap otomatis)
                $naskah = $this->naskahService->create([
                    'jenis' => $batch->jenis,
                    'induk_id' => $indukId,
                    'mitra_id' => $mitraId,
                    'nomor_dokumen' => $mapped['nomor_dokumen'],
                    'judul' => $mapped['judul'],
                    'tgl_mulai' => $tglMulai,
                    'tgl_berakhir' => $tglBerakhir,
                    'tingkat' => $tingkat,
                    'is_magang' => $mapped['is_magang'],
                    'is_pembelajaran_luar_kampus' => $mapped['is_pembelajaran_luar_kampus'] ?? false,
                    // Audit B7: "Masih Berlaku" = tanpa batas waktu; teks tanggal asli ikut disimpan.
                    'is_tanpa_batas_waktu' => $tglBerakhir === null && ($mapped['is_tanpa_batas_waktu'] ?? false),
                    'keterangan_tanggal_asli' => $mapped['keterangan_tanggal_asli'] ?? null,
                    'penandatangan_itdel' => $mapped['penandatangan_itdel'],
                    'penandatangan_mitra' => $mapped['penandatangan_mitra'],
                    'status' => 'Draft',
                    'alasan_tetap_simpan' => $adaDugaanDuplikat
                        ? "Diimpor dari batch #{$batch->id} (mode: {$modeImpor})"
                        : null,
                    'units' => $units,
                    'tridharma' => $tridharma,
                ], $penggunaId);

                // Audit BUG-046 (TC-UIM-07): baris Anomali yang ikut "Impor semua" perlu ditinjau admin, jadi selalu
                // "Belum lengkap" walau kolom yang tersisa hanya PDF (mis. "MoU tidak boleh memiliki induk": induknya dibuang).
                if ($baris->hasil === ImporBaris::HASIL_ANOMALI && $naskah->status === 'Draft' && $naskah->label_draf !== 'Belum lengkap') {
                    Naskah::whereKey($naskah->id)->update(['label_draf' => 'Belum lengkap']);
                }

                $baris->naskah_id = $naskah->id;
                $baris->save();
            }

            $batch->mode_impor = $modeImpor;
            $batch->status = 'Diimpor';
            $batch->diimpor_pada = now();
            $batch->save();

            return $batch->refresh()->load('baris');
        });
    }

    public function batal(ImporBatch $batch): ImporBatch
    {
        if ($batch->status !== 'Pratinjau') {
            throw new UnprocessableEntityHttpException(
                "Batch impor #{$batch->id} tidak dapat dibatalkan karena berstatus {$batch->status}."
            );
        }

        $batch->status = 'Dibatalkan';
        $batch->save();

        return $batch->refresh();
    }

    protected function normalizeHeader(string $header): string
    {
        $clean = mb_strtolower(trim($header));
        $clean = preg_replace('/[^a-z0-9]+/', '_', $clean) ?? '';

        return trim($clean, '_');
    }

    protected function isNaValue(mixed $value): bool
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return false;
        }

        return in_array(mb_strtoupper(trim((string) $value)), ['NA', 'N/A'], true);
    }

    protected function collapseSpaces(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $collapsed = preg_replace('/\s+/u', ' ', trim($value));

        return ($collapsed === null || $collapsed === '') ? null : $collapsed;
    }

    protected function mapRow(array $row): array
    {
        $pick = function (array $keys) use ($row): ?string {
            foreach ($keys as $k) {
                if (array_key_exists($k, $row) && $row[$k] !== null && trim((string) $row[$k]) !== '') {
                    $val = trim((string) $row[$k]);
                    if ($this->isNaValue($val)) {
                        return null;
                    }
                    return $val;
                }
            }
            return null;
        };

        $cleanRawDate = function (mixed $raw): mixed {
            if ($raw === null) {
                return null;
            }
            if (is_string($raw)) {
                $trimmed = trim($raw);
                if ($trimmed === '' || $this->isNaValue($trimmed)) {
                    return null;
                }
                return $trimmed;
            }
            return $raw;
        };

        $tglMulaiRaw = $cleanRawDate($row['tgl_mulai'] ?? $row['tanggal_mulai'] ?? null);
        $tglBerakhirRaw = $cleanRawDate($row['tgl_berakhir'] ?? $row['tanggal_berakhir'] ?? null);

        $splitList = function (?string $val): array {
            if ($val === null || trim($val) === '') {
                return [];
            }
            $parts = array_map('trim', preg_split('/[,;|]+/', $val) ?: []);
            return array_values(array_filter(
                $parts,
                fn (string $item) => $item !== '' && ! $this->isNaValue($item)
            ));
        };

        $magangRaw = $pick(['is_magang', 'magang']);
        $isMagang = $magangRaw !== null && in_array(mb_strtolower($magangRaw), ['1', 'true', 'ya', 'yes', 'y'], true);

        $mbkmRaw = $pick(['is_pembelajaran_luar_kampus', 'pembelajaran_luar_kampus', 'mbkm']);
        $isMbkm = $mbkmRaw !== null && in_array(mb_strtolower($mbkmRaw), ['1', 'true', 'ya', 'yes', 'y'], true);

        // Audit B7: tanggal berupa teks tidak ditebak; teks aslinya disimpan. "Masih Berlaku" dkk. = tanpa batas waktu.
        $tglMulai = $this->parseDate($tglMulaiRaw);
        $tglBerakhir = $this->parseDate($tglBerakhirRaw);
        $isTanpaBatas = $tglBerakhir === null && $this->isTeksTanpaBatas($tglBerakhirRaw);

        $keterangan = [];
        if ($tglMulaiRaw !== null && $tglMulai === null) {
            $keterangan[] = 'Mulai: '.$this->collapseSpaces((string) $tglMulaiRaw);
        }
        if ($tglBerakhirRaw !== null && $tglBerakhir === null) {
            $keterangan[] = 'Berakhir: '.$this->collapseSpaces((string) $tglBerakhirRaw);
        }
        $keteranganTanggalAsli = $keterangan === [] ? null : mb_substr(implode('; ', $keterangan), 0, 255);

        $nomorRaw = $pick(['nomor_dokumen', 'nomor', 'no_dokumen']);
        $isPlaceholderNomor = $nomorRaw !== null && preg_match('/^[_-]+$/', $nomorRaw) === 1;

        return [
            'mitra_nama' => $this->collapseSpaces($pick(['mitra', 'nama_mitra', 'mitra_nama'])),
            'asal_mitra' => $pick(['asal_mitra', 'asal']),
            'bidang_mitra' => $pick(['bidang_mitra', 'bidang']),
            'nomor_dokumen' => $isPlaceholderNomor ? null : $nomorRaw,
            'nomor_dokumen_placeholder' => $isPlaceholderNomor ? $nomorRaw : null,
            'judul' => $this->collapseSpaces($pick(['judul', 'judul_kerjasama', 'judul_naskah'])),
            'tgl_mulai_raw' => $tglMulaiRaw,
            'tgl_mulai' => $tglMulai,
            'tgl_berakhir_raw' => $tglBerakhirRaw,
            'tgl_berakhir' => $tglBerakhir,
            'is_tanpa_batas_waktu' => $isTanpaBatas,
            'keterangan_tanggal_asli' => $keteranganTanggalAsli,
            'tingkat' => $pick(['tingkat']),
            'fakultas_codes' => $splitList($pick(['fakultas', 'kode_fakultas'])),
            'prodi_codes' => $splitList($pick(['prodi', 'kode_prodi'])),
            'tridharma' => $splitList($pick(['tridharma'])),
            'is_magang' => $isMagang,
            'is_pembelajaran_luar_kampus' => $isMbkm,
            'induk_ref' => $pick(['induk_id', 'induk_nomor', 'nomor_induk', 'induk']),
            'penandatangan_itdel' => $this->collapseSpaces($pick(['penandatangan_itdel'])),
            'penandatangan_mitra' => $this->collapseSpaces($pick(['penandatangan_mitra'])),
        ];
    }

    protected function isTeksTanpaBatas(mixed $raw): bool
    {
        if (! is_string($raw)) {
            return false;
        }

        $teks = mb_strtolower((string) $this->collapseSpaces($raw));

        return in_array(rtrim($teks, '.'), self::TEKS_TANPA_BATAS, true);
    }

    protected function parseDate(mixed $value): ?string
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }

        if (is_numeric($value) && (float) $value > 20000) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
            } catch (\Throwable) {
                return null;
            }
        }

        $str = trim((string) $value);
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d'] as $format) {
            try {
                $dt = Carbon::createFromFormat($format, $str);
                if ($dt && $dt->format($format) === $str) {
                    return $dt->format('Y-m-d');
                }
            } catch (\Throwable) {
                // lanjut ke format berikutnya
            }
        }

        return null;
    }

    protected function resolveInduk(string $ref): ?Naskah
    {
        if (ctype_digit($ref)) {
            $byId = Naskah::find((int) $ref);
            if ($byId) {
                return $byId;
            }
        }

        return Naskah::whereRaw('lower(nomor_dokumen) = lower(?)', [$ref])
            ->orWhereRaw('lower(kode_dokumen) = lower(?)', [$ref])
            ->first();
    }
}
