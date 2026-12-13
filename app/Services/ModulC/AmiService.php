<?php

namespace App\Services\ModulC;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

/**
 * Data perhitungan SPMI/AMI (S4-04): hitung nilai dari angka mentah, susun
 * tabel ekspor, serta periksa & simpan impor Excel.
 *
 * Satu baris data = satu prodi (atau INSTITUSI) pada satu tahun akademik,
 * berisi 9 angka mentah. Sistem menghitung nilai 6 indikator dan status
 * tercapai berdasarkan target di ami_indicators.
 */
class AmiService
{
    public const INSTITUSI = 'INSTITUSI';

    /** Nilai kolom ami_results.sumber. */
    public const SOURCE_IMPORT = 'IMPOR';

    public const SOURCE_CALCULATION = 'KALKULASI';

    public const MAX_IMPORT_ROWS = 1000;

    /** Kolom identitas file impor/ekspor. */
    public const KEY_COLUMNS = ['kode_prodi' => 'Kode Prodi', 'tahun_akademik' => 'Tahun Akademik'];

    /**
     * Angka mentah: kunci => [judul kolom, kode indikator, kolom ami_results].
     *
     * @var array<string, array{0: string, 1: string, 2: string}>
     */
    public const INPUTS = [
        'kerjasama_internasional' => ['Kerja Sama Internasional', 'IND-1', 'value'],
        'kerjasama_nasional' => ['Kerja Sama Nasional', 'IND-2', 'value'],
        'kerjasama_lokal' => ['Kerja Sama Lokal', 'IND-3', 'value'],
        'mitra_mbkm' => ['Mitra MBKM', 'IND-4', 'numerator'],
        'total_mitra' => ['Total Mitra', 'IND-4', 'denominator'],
        'kerjasama_ts' => ['Kerja Sama TS', 'IND-5', 'numerator'],
        'kerjasama_ts_lalu' => ['Kerja Sama TS-1', 'IND-5', 'denominator'],
        'mou_ditindaklanjuti' => ['MoU Ditindaklanjuti', 'IND-6', 'numerator'],
        'total_mou' => ['Total MoU', 'IND-6', 'denominator'],
    ];

    /** Pasangan pembilang/penyebut yang pembilangnya tidak boleh melebihi penyebut. */
    private const PARTS = [['mitra_mbkm', 'total_mitra'], ['mou_ditindaklanjuti', 'total_mou']];

    /**
     * Judul kolom angka mentah, urut sesuai template.
     *
     * @return list<string>
     */
    public static function inputLabels(): array
    {
        return array_values(array_map(fn (array $input) => $input[0], self::INPUTS));
    }

    /**
     * @return Collection<int|string, \stdClass> indikator per kode
     */
    public function indicators(): Collection
    {
        return DB::table('ami_indicators')->orderBy('sort_order')->get()->keyBy('code');
    }

    /**
     * Nilai tiap indikator dari angka mentah.
     *
     * Penyebut 0 (IND-4 tanpa mitra, IND-5 tanpa naskah TS-1, IND-6 tanpa MoU): persentase tidak bisa
     * dihitung, jadi value null (tampil "–") dan belum tercapai (keputusan PM 13/12, temuan N3).
     *
     * @param  array<string, int>  $raw
     * @return array<string, array{value: ?float, numerator: ?int, denominator: ?int, tercapai: bool}>
     */
    public function calculate(array $raw, ?Collection $indicators = null): array
    {
        $indicators ??= $this->indicators();
        $percent = fn (int $part, int $whole) => $whole > 0 ? round($part / $whole * 100, 2) : null;

        $results = [
            'IND-1' => ['value' => (float) $raw['kerjasama_internasional'], 'numerator' => null, 'denominator' => null],
            'IND-2' => ['value' => (float) $raw['kerjasama_nasional'], 'numerator' => null, 'denominator' => null],
            'IND-3' => ['value' => (float) $raw['kerjasama_lokal'], 'numerator' => null, 'denominator' => null],
            'IND-4' => ['value' => $percent($raw['mitra_mbkm'], $raw['total_mitra']), 'numerator' => $raw['mitra_mbkm'], 'denominator' => $raw['total_mitra']],
            'IND-5' => [
                'value' => $percent($raw['kerjasama_ts'] - $raw['kerjasama_ts_lalu'], $raw['kerjasama_ts_lalu']),
                'numerator' => $raw['kerjasama_ts'],
                'denominator' => $raw['kerjasama_ts_lalu'],
            ],
            'IND-6' => ['value' => $percent($raw['mou_ditindaklanjuti'], $raw['total_mou']), 'numerator' => $raw['mou_ditindaklanjuti'], 'denominator' => $raw['total_mou']],
        ];

        foreach ($results as $code => $result) {
            $indicator = $indicators->get($code);
            $results[$code]['tercapai'] = $indicator !== null && $result['value'] !== null && $this->meetsTarget($result['value'], $indicator);
        }

        return $results;
    }

    /**
     * Tabel ekspor: angka mentah (format sama dengan impor) + nilai & status.
     *
     * @param  list<string>|null  $prodiIds  null = semua (termasuk INSTITUSI); daftar = hanya prodi itu
     * @return list<array<string, mixed>>
     */
    public function exportRows(?int $academicYearId = null, ?array $prodiIds = null): array
    {
        $rows = DB::table('ami_results as r')
            ->join('ami_indicators as i', 'i.id', '=', 'r.indicator_id')
            ->join('academic_years as ay', 'ay.id', '=', 'r.academic_year_id')
            ->leftJoin('prodi as p', 'p.id', '=', 'r.prodi_id')
            ->when($academicYearId, fn ($query) => $query->where('r.academic_year_id', $academicYearId))
            ->when($prodiIds !== null, fn ($query) => $query->whereIn('r.prodi_id', $prodiIds))
            ->orderBy('ay.start_date')
            ->orderByRaw("CASE WHEN r.lingkup_data = 'INSTITUSI' THEN 0 ELSE 1 END")
            ->orderBy('p.name')
            ->get(['r.lingkup_data', 'r.prodi_id', 'p.kode', 'p.name as prodi_name', 'ay.name as tahun', 'i.code', 'r.value', 'r.numerator', 'r.denominator', 'r.is_tercapai'])
            ->groupBy(fn ($row) => $row->lingkup_data.'|'.$row->prodi_id.'|'.$row->tahun);

        return $rows->map(function (Collection $results) {
            $first = $results->first();
            $byCode = $results->keyBy('code');
            $raw = [];
            foreach (self::INPUTS as $key => [, $code, $column]) {
                $raw[$key] = (int) data_get($byCode->get($code), $column, 0);
            }

            return [
                'kode_prodi' => $first->lingkup_data === self::INSTITUSI ? self::INSTITUSI : ($first->kode ?? ''),
                'nama_prodi' => $first->lingkup_data === self::INSTITUSI ? 'Institusi' : $first->prodi_name,
                'tahun_akademik' => $first->tahun,
                'raw' => $raw,
                'values' => $byCode->map(fn ($row) => ['value' => $row->value !== null ? (float) $row->value : null, 'tercapai' => (bool) $row->is_tercapai])->all(),
                'status' => $results->count() === 6 && $results->every(fn ($row) => (bool) $row->is_tercapai) ? 'TERCAPAI' : 'BELUM_TERCAPAI',
            ];
        })->values()->all();
    }

    /**
     * Data chart hitungan SPMI/AMI di Beranda (S5-01, US-3.2), sesuai batas peran.
     *
     *   main    : 6 indikator satu entitas. Semua prodi = INSTITUSI; satu prodi
     *             (kaprodi/dosen) = prodi itu; beberapa prodi (dekan) = null.
     *   byProdi : jumlah indikator tercapai per prodi yang boleh dilihat.
     * Tahun akademik default = tahun terbaru yang punya data dalam batas itu.
     *
     * @param  list<string>|null  $allowed  hasil ProdiScope::allowedProgramIds()
     * @return array<string, mixed>
     */
    public function chart(?array $allowed, ?int $academicYearId = null): array
    {
        $scoped = fn ($query) => $query->when($allowed !== null, fn ($inner) => $inner->whereIn('r.prodi_id', $allowed));

        $years = DB::table('ami_results as r')
            ->join('academic_years as ay', 'ay.id', '=', 'r.academic_year_id')
            ->tap($scoped)
            ->select('ay.id', 'ay.name', 'ay.start_date')
            ->distinct()
            ->orderByDesc('ay.start_date')
            ->get()
            ->map(fn ($year) => ['id' => (int) $year->id, 'name' => $year->name])
            ->all();

        $year = collect($years)->firstWhere('id', $academicYearId) ?? ($years[0] ?? null);
        if ($year === null || $allowed === []) {
            return ['academicYear' => null, 'academicYears' => $years, 'main' => null, 'byProdi' => []];
        }

        $indicators = $this->indicators();
        $results = DB::table('ami_results as r')
            ->join('ami_indicators as i', 'i.id', '=', 'r.indicator_id')
            ->leftJoin('prodi as p', 'p.id', '=', 'r.prodi_id')
            ->where('r.academic_year_id', $year['id'])
            ->tap($scoped)
            ->get(['r.lingkup_data', 'r.prodi_id', 'p.kode', 'p.name as prodi_name', 'i.code', 'r.value', 'r.is_tercapai']);

        $describe = function ($rows, string $label) use ($indicators): array {
            $byCode = collect($rows)->keyBy('code');
            $items = $indicators->values()->map(fn ($indicator) => [
                'code' => $indicator->code,
                'name' => $indicator->name,
                'unit' => $indicator->unit,
                'targetOperator' => $indicator->target_operator,
                'targetValue' => $indicator->target_value !== null ? (float) $indicator->target_value : null,
                'value' => ($value = $byCode->get($indicator->code)?->value) !== null ? (float) $value : null,
                'tercapai' => $byCode->has($indicator->code) && (bool) $byCode[$indicator->code]->is_tercapai,
            ])->all();
            $achieved = count(array_filter($items, fn ($item) => $item['tercapai']));

            return [
                'label' => $label,
                'indicators' => $items,
                'achieved' => $achieved,
                'total' => count($items),
                'status' => $achieved === count($items) && $items !== [] ? 'TERCAPAI' : 'BELUM_TERCAPAI',
            ];
        };

        $main = null;
        if ($allowed === null) {
            $institusi = $results->where('lingkup_data', self::INSTITUSI);
            $main = $institusi->isNotEmpty() ? $describe($institusi, 'Institusi') : null;
        } elseif (count($allowed) === 1) {
            $own = $results->where('prodi_id', $allowed[0]);
            $main = $own->isNotEmpty() ? $describe($own, (string) $own->first()->prodi_name) : null;
        }

        $byProdi = $results->where('lingkup_data', 'PRODI')
            ->groupBy('prodi_id')
            ->map(function ($rows, $prodiId) use ($describe) {
                $summary = $describe($rows, (string) $rows->first()->prodi_name);

                return [
                    'prodiId' => (string) $prodiId,
                    'kode' => $rows->first()->kode,
                    'name' => $summary['label'],
                    'achieved' => $summary['achieved'],
                    'total' => $summary['total'],
                    'status' => $summary['status'],
                ];
            })
            ->sortBy('name')
            ->values()
            ->all();

        return ['academicYear' => $year, 'academicYears' => $years, 'main' => $main, 'byProdi' => $byProdi];
    }

    /**
     * Membaca dan memeriksa file impor tanpa menyimpan apa pun.
     *
     * @return array{fileErrors: list<string>, rows: list<array<string, mixed>>, counts: array{total: int, baru: int, timpa: int, error: int}}
     */
    public function inspect(string $path): array
    {
        $result = ['fileErrors' => [], 'rows' => [], 'counts' => ['total' => 0, 'baru' => 0, 'timpa' => 0, 'error' => 0]];

        // Nama file sementara Livewire panjang & berisi karakter khusus yang membuat
        // pembaca zip gagal (terutama di Windows), jadi dibaca dari salinan bernama sederhana.
        $copy = tempnam(sys_get_temp_dir(), 'ami');
        try {
            if ($copy === false || ! copy($path, $copy)) {
                throw new \RuntimeException('Gagal menyalin file.');
            }
            $reader = IOFactory::createReader('Xlsx');
            $reader->setReadDataOnly(true);
            $sheet = $reader->load($copy)->getSheet(0);
            // Rumus TIDAK dihitung: fungsi seperti WEBSERVICE() bisa membuat server
            // mengakses URL lain. Sel berisi rumus akan gagal validasi angka.
            $table = $sheet->toArray(null, false, false, false);
        } catch (Throwable) {
            $result['fileErrors'][] = 'File tidak dapat dibaca. Pastikan formatnya .xlsx dari template.';

            return $result;
        } finally {
            if ($copy !== false) {
                @unlink($copy);
            }
        }

        $columns = $this->mapHeader($table[0] ?? []);
        $missing = array_diff_key([...self::KEY_COLUMNS, ...array_map(fn ($input) => $input[0], self::INPUTS)], $columns);
        if ($missing !== []) {
            $result['fileErrors'][] = 'Kolom tidak ditemukan: '.implode(', ', $missing).'. Gunakan template terbaru.';

            return $result;
        }

        $dataRows = array_slice($table, 1, null, true);
        // Baris kosong dan keterangan "Tidak ada data" dari file ekspor kosong diabaikan.
        $dataRows = array_filter($dataRows, function ($row) {
            $filled = array_values(array_filter(array_map(fn ($cell) => trim((string) $cell), $row), fn ($cell) => $cell !== ''));

            return $filled !== [] && $filled !== [ModulCExcelBuilder::NO_DATA];
        });
        if (count($dataRows) > self::MAX_IMPORT_ROWS) {
            $result['fileErrors'][] = 'Maksimal '.self::MAX_IMPORT_ROWS.' baris per file.';

            return $result;
        }
        if ($dataRows === []) {
            $result['fileErrors'][] = 'File tidak berisi data.';

            return $result;
        }

        $prodis = DB::table('prodi')->whereNotNull('kode')->get(['id', 'kode', 'name'])->keyBy(fn ($prodi) => Str::upper($prodi->kode));
        $years = DB::table('academic_years')->get(['id', 'name'])->keyBy('name');
        $indicators = $this->indicators();
        $seen = [];

        foreach ($dataRows as $index => $cells) {
            $errors = [];
            $kode = Str::upper(trim((string) ($cells[$columns['kode_prodi']] ?? '')));
            $tahun = trim((string) ($cells[$columns['tahun_akademik']] ?? ''));

            $isInstitusi = $kode === self::INSTITUSI;
            $prodi = $isInstitusi ? null : $prodis->get($kode);
            if ($kode === '') {
                $errors[] = 'Kode Prodi wajib diisi.';
            } elseif (! $isInstitusi && ! $prodi) {
                $errors[] = "Kode Prodi \"{$kode}\" tidak dikenal.";
            }

            $year = $years->get($tahun);
            if ($tahun === '') {
                $errors[] = 'Tahun Akademik wajib diisi.';
            } elseif (! $year) {
                $errors[] = "Tahun Akademik \"{$tahun}\" tidak terdaftar.";
            }

            $raw = [];
            foreach (self::INPUTS as $key => [$label]) {
                $value = $this->wholeNumber($cells[$columns[$key]] ?? null);
                if ($value === null) {
                    $errors[] = "{$label} harus bilangan bulat ≥ 0.";
                }
                $raw[$key] = $value ?? 0;
            }
            foreach (self::PARTS as [$part, $whole]) {
                if ($raw[$part] > $raw[$whole]) {
                    $errors[] = self::INPUTS[$part][0].' tidak boleh melebihi '.self::INPUTS[$whole][0].'.';
                }
            }

            $identity = $kode.'|'.$tahun;
            if ($kode !== '' && $tahun !== '' && isset($seen[$identity])) {
                $errors[] = "Duplikat dengan baris {$seen[$identity]}.";
            }
            $seen[$identity] ??= $index + 1;

            $action = null;
            if ($errors === []) {
                $action = $this->existingQuery($isInstitusi, $prodi?->id, (int) $year->id)->exists() ? 'timpa' : 'baru';
            }

            $result['rows'][] = [
                'row' => $index + 1,
                'kodeProdi' => $kode,
                'namaProdi' => $isInstitusi ? 'Institusi' : $prodi?->name,
                'prodiId' => $prodi?->id,
                'tahunAkademik' => $tahun,
                'academicYearId' => $year?->id,
                'raw' => $raw,
                'values' => $errors === [] ? $this->calculate($raw, $indicators) : null,
                'action' => $action,
                'errors' => $errors,
            ];
            $result['counts'][$errors === [] ? $action : 'error']++;
        }
        $result['counts']['total'] = count($result['rows']);

        return $result;
    }

    /**
     * Menyimpan hasil inspect() yang bebas error. Data lama prodi + tahun yang sama ditimpa.
     *
     * @param  array{rows: list<array<string, mixed>>}  $inspected
     */
    public function import(array $inspected, ?string $userId): void
    {
        $indicators = $this->indicators();

        DB::transaction(function () use ($inspected, $userId, $indicators) {
            foreach ($inspected['rows'] as $row) {
                $prodiId = $row['kodeProdi'] === self::INSTITUSI ? null : $row['prodiId'];
                $this->store($prodiId, (int) $row['academicYearId'], $row['values'], self::SOURCE_IMPORT, $userId, $indicators);
            }
        });
    }

    /**
     * Menyimpan 6 nilai indikator satu entitas (prodi, atau institusi bila $prodiId null)
     * pada satu tahun akademik. Data lama entitas + tahun itu ditimpa. Panggil di dalam transaksi.
     *
     * @param  array<string, array{value: ?float, numerator: ?int, denominator: ?int, tercapai: bool}>  $values  hasil calculate()
     * @param  array<string, list<int>>  $documents  naskah_id yang dihitung per kode indikator (ami_result_documents)
     */
    public function store(?string $prodiId, int $academicYearId, array $values, string $source, ?string $userId, ?Collection $indicators = null, array $documents = []): void
    {
        $indicators ??= $this->indicators();
        $this->existingQuery($prodiId === null, $prodiId, $academicYearId)->delete();

        foreach ($values as $code => $result) {
            $id = (string) Str::uuid();
            DB::table('ami_results')->insert([
                'id' => $id,
                'lingkup_data' => $prodiId === null ? 'INSTITUSI' : 'PRODI',
                'prodi_id' => $prodiId,
                'academic_year_id' => $academicYearId,
                'indicator_id' => $indicators[$code]->id,
                'value' => $result['value'],
                'numerator' => $result['numerator'],
                'denominator' => $result['denominator'],
                'is_tercapai' => $result['tercapai'],
                'sumber' => $source,
                'calculated_at' => now(),
                'calculated_by' => $userId,
            ]);

            $naskahIds = array_values(array_unique($documents[$code] ?? []));
            if ($naskahIds !== []) {
                DB::table('ami_result_documents')->insert(array_map(fn (int $naskahId) => ['result_id' => $id, 'naskah_id' => $naskahId], $naskahIds));
            }
        }
    }

    private function meetsTarget(float $value, object $indicator): bool
    {
        if ($indicator->target_value === null) {
            return false;
        }

        $target = (float) $indicator->target_value;

        return match ($indicator->target_operator) {
            '>' => $value > $target,
            '<' => $value < $target,
            '<=' => $value <= $target,
            default => $value >= $target,
        };
    }

    private function existingQuery(bool $isInstitusi, ?string $prodiId, int $academicYearId)
    {
        return DB::table('ami_results')
            ->where('academic_year_id', $academicYearId)
            ->where('lingkup_data', $isInstitusi ? 'INSTITUSI' : 'PRODI')
            ->when($isInstitusi, fn ($query) => $query->whereNull('prodi_id'), fn ($query) => $query->where('prodi_id', $prodiId));
    }

    /**
     * Posisi kolom berdasarkan judul (tidak peka huruf besar/kecil & spasi).
     *
     * @param  list<mixed>  $header
     * @return array<string, int>
     */
    private function mapHeader(array $header): array
    {
        $normalize = fn ($text) => Str::lower(preg_replace('/\s+/', ' ', trim((string) $text)));
        $wanted = [];
        foreach ([...self::KEY_COLUMNS, ...array_map(fn ($input) => $input[0], self::INPUTS)] as $key => $label) {
            $wanted[$normalize($label)] = $key;
        }

        $columns = [];
        foreach ($header as $position => $label) {
            $key = $wanted[$normalize($label)] ?? null;
            if ($key !== null && ! isset($columns[$key])) {
                $columns[$key] = $position;
            }
        }

        return $columns;
    }

    private function wholeNumber(mixed $cell): ?int
    {
        if (is_int($cell)) {
            return $cell >= 0 ? $cell : null;
        }
        if (is_float($cell)) {
            return $cell >= 0 && floor($cell) === $cell ? (int) $cell : null;
        }
        $text = trim((string) $cell);

        return preg_match('/^\d{1,9}$/', $text) ? (int) $text : null;
    }
}
