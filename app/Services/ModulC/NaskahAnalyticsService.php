<?php

namespace App\Services\ModulC;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Data naskah & ringkasan halaman Analisis (US-1.1), dipakai bersama oleh
 * ekspor Excel (S4-04) dan AnalysisReportService (H3).
 *
 * Aturan hitung SAMA dengan resources/js/lib/modul-c/analytics.js
 * (summarizeDocuments); ubah keduanya bersamaan.
 *
 * Filter: ['programIds' => list<uuid>, 'type' => string|null, 'year' => int|null]
 *   programIds kosong = semua prodi; type/year null = semua.
 */
class NaskahAnalyticsService
{
    public const TYPES = ['LoI', 'MoU', 'MoA', 'PKS', 'CA', 'IA'];

    /** Jenis pada desain Figma; selalu tampil walau 0. */
    public const MAIN_TYPES = ['MoU', 'PKS', 'IA'];

    /** Batas "akan berakhir" (hari), sama dengan kartu Beranda. */
    public const EXPIRING_DAYS = 30;

    public const STATUSES = ['active' => 'Aktif', 'expiring' => 'Akan berakhir', 'expired' => 'Kedaluwarsa'];

    public const SCOPES = ['nasional' => 'Nasional', 'lokal' => 'Lokal', 'internasional' => 'Internasional'];

    /**
     * Bidang mitra; kode & label sama dengan PARTNER_CATEGORIES di analytics.js. Kode = UPPER(bidang_mitra) Modul B
     * (NaskahModulB), jadi wajib memuat semua pilihan Mitra::BIDANG_OPTIONS. Bidang yang tidak ada di sini tidak
     * terhitung di grafik mana pun (BUG-C-001: "Lainnya" sempat hilang).
     */
    public const CATEGORIES = [
        'PENDIDIKAN' => 'Pendidikan',
        'INDUSTRI' => 'Industri',
        'PEMERINTAH' => 'Pemerintah',
        'ORGANISASI' => 'Organisasi',
        'LEMBAGA' => 'Lembaga',
        'YAYASAN' => 'Yayasan',
        'UMKM' => 'UMKM',
        'LAINNYA' => 'Lainnya',
    ];

    /**
     * Semua naskah dalam bentuk yang dipakai halaman Analisis.
     *
     * @return list<array{id: int, type: string, number: ?string, title: string, partnerId: ?int, partner: ?string,
     *   partnerScope: ?string, partnerCategory: ?string,
     *   startDate: string, endDate: ?string, programIds: list<string>, programNames: list<string>}>
     */
    public function documents(): array
    {
        $programs = DB::table('naskah_prodi as np')
            ->join('prodi as p', 'p.id', '=', 'np.prodi_id')
            ->orderBy('p.name')
            ->get(['np.naskah_id', 'p.id', 'p.name'])
            ->groupBy('naskah_id');

        // Tabel naskah/mitra milik Modul B (kunci id); kolom dipetakan lewat NaskahModulB. Draft tidak dihitung.
        return DB::table('naskah as n')
            ->leftJoin('mitra as m', 'm.id', '=', 'n.mitra_id')
            ->whereRaw(NaskahModulB::terbit())
            ->orderBy('n.tgl_mulai')
            ->orderBy('n.id')
            ->get(['n.id as naskah_id', 'n.jenis', 'n.nomor_dokumen as nomor', 'n.judul', 'n.tgl_mulai', 'n.tgl_berakhir', 'm.id as mitra_id', 'm.nama',
                DB::raw(NaskahModulB::skala().' as skala_wilayah'), DB::raw(NaskahModulB::kategori().' as kategori_mitra')])
            ->map(function ($row) use ($programs) {
                $linked = $programs->get($row->naskah_id, collect());

                return [
                    'id' => (int) $row->naskah_id,
                    'type' => $row->jenis,
                    'number' => $row->nomor,
                    'title' => $row->judul,
                    'partnerId' => $row->mitra_id !== null ? (int) $row->mitra_id : null,
                    'partner' => $row->nama,
                    'partnerScope' => $row->skala_wilayah !== null ? strtolower($row->skala_wilayah) : null,
                    'partnerCategory' => $row->kategori_mitra,
                    'startDate' => substr((string) $row->tgl_mulai, 0, 10),
                    'endDate' => $row->tgl_berakhir !== null ? substr((string) $row->tgl_berakhir, 0, 10) : null,
                    'programIds' => $linked->pluck('id')->values()->all(),
                    'programNames' => $linked->pluck('name')->values()->all(),
                ];
            })
            ->all();
    }

    /**
     * Daftar prodi aktif untuk filter (urut nama). `$only` membatasi ke prodi tertentu (lihat ProdiScope).
     *
     * @param  list<string>|null  $only
     * @return list<array{id: string, kode: ?string, name: string}>
     */
    public function programs(?array $only = null): array
    {
        return DB::table('prodi')
            ->where('is_active', true)
            ->when($only !== null, fn ($query) => $query->whereIn('id', $only))
            ->orderBy('name')
            ->get(['id', 'kode', 'name'])
            ->map(fn ($row) => ['id' => $row->id, 'kode' => $row->kode, 'name' => $row->name])
            ->all();
    }

    /**
     * Naskah yang lolos filter. Naskah lintas prodi masuk bila salah satu prodinya terpilih.
     *
     * @param  list<array<string, mixed>>  $documents
     * @param  array{programIds: list<string>, type: ?string, year: ?int}  $filter
     * @return list<array<string, mixed>>
     */
    public function filter(array $documents, array $filter): array
    {
        return array_values(array_filter($documents, fn (array $document) => ($filter['programIds'] === [] || array_intersect($document['programIds'], $filter['programIds']) !== [])
            && ($filter['type'] === null || $document['type'] === $filter['type'])
            && ($filter['year'] === null || $this->startYear($document) === $filter['year'])));
    }

    /**
     * Naskah berlaku pada satu tahun akademik (filter TA halaman Analisis & ekspor, S4-05). Aturan sama dengan
     * "naskah TS" di AmiCalculationService: tgl_mulai <= akhir TA dan (tanpa tanggal berakhir / tgl_berakhir >= awal TA).
     * Tanggal berformat Y-m-d, jadi cukup dibandingkan sebagai teks.
     */
    public function inAcademicYear(array $document, string $start, string $end): bool
    {
        return $document['startDate'] <= substr($end, 0, 10)
            && ($document['endDate'] === null || $document['endDate'] >= substr($start, 0, 10));
    }

    /**
     * Naskah yang cocok dengan kotak pencarian daftar MoU/PKS/IA (N14). Aturan sama dengan matchesQuery di
     * naskah-utils.js: seluruh teks dicari di kode dokumen (DOC-xx), nomor, judul, atau nama mitra.
     *
     * @param  list<array<string, mixed>>  $documents
     * @return list<array<string, mixed>>
     */
    public function search(array $documents, ?string $query): array
    {
        $query = Str::lower(trim((string) $query));
        if ($query === '') {
            return $documents;
        }

        return array_values(array_filter($documents, function (array $document) use ($query) {
            // Sama dengan kolom kode_dokumen Modul B (dibuat dari id).
            $code = 'DOC-'.str_pad((string) $document['id'], 2, '0', STR_PAD_LEFT);
            foreach ([$code, $document['number'], $document['title'], $document['partner']] as $value) {
                if (str_contains(Str::lower((string) $value), $query)) {
                    return true;
                }
            }

            return false;
        }));
    }

    /**
     * Persempit ke satu tahun akademik dan/atau status (null = tanpa batas). Dipakai bersama layar Analisis (muat) dan
     * ekspor Excel, sehingga kartu Total selalu sama dengan jumlah baris file.
     *
     * @param  list<array<string, mixed>>  $documents
     * @return list<array<string, mixed>>
     */
    public function narrow(array $documents, ?int $academicYearId, ?string $status, CarbonInterface $now): array
    {
        $year = $academicYearId !== null ? DB::table('academic_years')->where('id', $academicYearId)->first(['start_date', 'end_date']) : null;
        if ($academicYearId !== null && $year === null) {
            return [];
        }

        return array_values(array_filter($documents, fn (array $document) => ($year === null || $this->inAcademicYear($document, (string) $year->start_date, (string) $year->end_date))
            && ($status === null || $this->status($document, $now) === $status)));
    }

    /**
     * Pilihan filter Jenis: jenis yang ada datanya + MAIN_TYPES, urut TYPES (sama dengan typeOptions di React, tanpa "Semua").
     *
     * @param  list<array<string, mixed>>  $documents
     * @return list<string>
     */
    public function typeOptions(array $documents): array
    {
        return array_values(array_intersect(self::TYPES, [...self::MAIN_TYPES, ...array_column($documents, 'type')]));
    }

    /** Status saling lepas. Tanpa tanggal berakhir = tanpa batas waktu (aktif). */
    public function status(array $document, CarbonInterface $now): string
    {
        if ($document['endDate'] === null) {
            return 'active';
        }

        $days = (int) $now->copy()->startOfDay()->diffInDays(Carbon::parse($document['endDate'])->startOfDay(), false);
        if ($days < 0) {
            return 'expired';
        }

        return $days <= self::EXPIRING_DAYS ? 'expiring' : 'active';
    }

    /**
     * Ringkasan sesuai filter. Rentang tahun memakai seluruh data agar sumbu tetap.
     *
     * @param  list<array<string, mixed>>  $documents  seluruh naskah (belum difilter)
     * @param  array{programIds: list<string>, type: ?string, year: ?int}  $filter
     * @param  list<array<string, mixed>>|null  $axisDocuments  sumber rentang tahun bila $documents sudah dipersempit
     * @return array<string, mixed>
     */
    public function summarize(array $documents, array $filter, CarbonInterface $now, ?array $axisDocuments = null): array
    {
        $selected = $this->filter($documents, $filter);
        $countBy = fn (callable $key, $id) => count(array_filter($selected, fn ($document) => $key($document) === $id));

        $status = [];
        foreach (array_keys(self::STATUSES) as $id) {
            $status[$id] = $countBy(fn ($document) => $this->status($document, $now), $id);
        }

        $scopeByPartner = [];
        foreach ($selected as $document) {
            $scopeByPartner[$document['partnerId'] ?? 'tanpa-mitra-'.$document['id']] = $document['partnerScope'];
        }

        $byType = [];
        foreach (self::TYPES as $type) {
            $value = $countBy(fn ($document) => $document['type'], $type);
            if ($value > 0 || in_array($type, self::MAIN_TYPES, true)) {
                $byType[] = ['id' => $type, 'label' => $type, 'value' => $value];
            }
        }

        return [
            'total' => count($selected),
            ...$status,
            'byType' => $byType,
            'byStatus' => array_map(fn ($id, $label) => ['id' => $id, 'label' => $label, 'value' => $status[$id]], array_keys(self::STATUSES), self::STATUSES),
            'partnersByScope' => array_map(fn ($id, $label) => ['id' => $id, 'label' => $label, 'value' => count(array_filter($scopeByPartner, fn ($scope) => $scope === $id))], array_keys(self::SCOPES), self::SCOPES),
            'byYear' => array_map(fn (int $year) => ['id' => $year, 'label' => (string) $year, 'value' => $countBy(fn ($document) => $this->startYear($document), $year)], $this->yearRange($axisDocuments ?? $documents)),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $documents
     * @return list<int>
     */
    private function yearRange(array $documents): array
    {
        if ($documents === []) {
            return [];
        }
        $years = array_map(fn ($document) => $this->startYear($document), $documents);

        return range(min($years), max($years));
    }

    private function startYear(array $document): int
    {
        return (int) substr($document['startDate'], 0, 4);
    }
}
