<?php

namespace App\Services\ModulC;

use Carbon\CarbonInterface;
use Illuminate\Support\Str;

/**
 * Hasil Generate halaman Analisis & Pelaporan (H3 tahap 1): semua angka dihitung di server, sehingga daftar naskah
 * tidak perlu dikirim ke browser. Bentuk & aturan hitung SAMA dengan resources/js/lib/modul-c/analytics.js
 * (summarizeDocuments, topPartners, crossProgramDocuments, programContribution) dan lib/modul-c/partnerMap.js.
 *
 * Filter: programIds list<uuid> (kosong = semua yang boleh dilihat), type ?string, academicYearId ?int, status ?string.
 */
class AnalysisReportService
{
    /** Baris "Mitra Kerja Sama Teratas" pada desain. */
    public const TOP_PARTNERS = 4;

    /** Baris per halaman tabel rincian (H10). */
    public const PER_PAGE = 10;

    public const NO_PARTNER_NAME = '(Nama mitra belum diisi)';

    public function __construct(private NaskahAnalyticsService $analytics) {}

    /**
     * @param  list<array<string, mixed>>  $documents  semua naskah yang boleh dilihat pengguna (sumber sumbu tahun)
     * @param  array{programIds: list<string>, type: ?string, academicYearId: ?int, status: ?string}  $filter
     * @return array{summary: array<string, mixed>, topPartners: list<array<string, mixed>>, crossProgram: array<string, mixed>,
     *   contribution: list<array<string, mixed>>, mapCounts: list<array<string, mixed>>, results: array<string, mixed>}
     */
    public function build(array $documents, array $filter, CarbonInterface $now): array
    {
        $base = ['programIds' => $filter['programIds'], 'type' => $filter['type'], 'year' => null];
        $narrowed = $this->analytics->narrow($documents, $filter['academicYearId'], $filter['status'], $now);
        $selected = $this->analytics->filter($narrowed, $base);
        $summary = $this->analytics->summarize($narrowed, $base, $now, $documents);

        return [
            'summary' => [
                'total' => $summary['total'],
                'active' => $summary['active'],
                'expiring' => $summary['expiring'],
                'expired' => $summary['expired'],
                'partners' => count(array_unique(array_filter(array_column($selected, 'partnerId'), fn ($id) => $id !== null))),
                'byType' => $summary['byType'],
                'byYear' => $summary['byYear'],
                'byCategory' => $this->countBy($selected, 'partnerCategory', NaskahAnalyticsService::CATEGORIES, 'Tanpa kategori'),
                'byScope' => $this->countBy($selected, 'partnerScope', NaskahAnalyticsService::SCOPES, 'Belum diisi'),
            ],
            'topPartners' => $this->topPartners($selected),
            'crossProgram' => $this->crossProgram($selected),
            'contribution' => $this->contribution($selected),
            'mapCounts' => $this->mapCounts($selected, $now),
            'results' => $this->page($selected, 1, $now),
        ];
    }

    /**
     * Satu halaman tabel rincian (H10) tanpa menghitung ulang grafik. Filter & urutan sama dengan build().
     *
     * @param  list<array<string, mixed>>  $documents
     * @param  array{programIds: list<string>, type: ?string, academicYearId: ?int, status: ?string}  $filter
     * @return array{items: list<array<string, mixed>>, total: int, page: int, perPage: int, lastPage: int}
     */
    public function results(array $documents, array $filter, int $page, CarbonInterface $now): array
    {
        $narrowed = $this->analytics->narrow($documents, $filter['academicYearId'], $filter['status'], $now);

        return $this->page($this->analytics->filter($narrowed, ['programIds' => $filter['programIds'], 'type' => $filter['type'], 'year' => null]), $page, $now);
    }

    /**
     * Halaman di luar jangkauan dibulatkan ke halaman terakhir (mis. naskah berkurang setelah Generate).
     *
     * @param  list<array<string, mixed>>  $selected
     * @return array{items: list<array<string, mixed>>, total: int, page: int, perPage: int, lastPage: int}
     */
    private function page(array $selected, int $page, CarbonInterface $now): array
    {
        $lastPage = max(1, (int) ceil(count($selected) / self::PER_PAGE));
        $page = min($page, $lastPage);

        return [
            'items' => $this->rows($selected, $now, ($page - 1) * self::PER_PAGE, self::PER_PAGE),
            'total' => count($selected),
            'page' => $page,
            'perPage' => self::PER_PAGE,
            'lastPage' => $lastPage,
        ];
    }

    /**
     * Baris tabel rincian, tanggal mulai terbaru dulu.
     *
     * @param  list<array<string, mixed>>  $documents
     * @return list<array<string, mixed>>
     */
    private function rows(array $documents, CarbonInterface $now, int $offset, int $limit): array
    {
        usort($documents, fn ($a, $b) => [$b['startDate'], $b['id']] <=> [$a['startDate'], $a['id']]);

        return array_map(fn (array $document) => [
            'id' => $document['id'],
            'type' => $document['type'],
            'number' => $document['number'],
            'title' => $document['title'],
            'partner' => $document['partner'],
            'status' => $this->analytics->status($document, $now),
            'startDate' => $document['startDate'],
            'endDate' => $document['endDate'],
            'programNames' => $document['programNames'],
        ], array_slice($documents, $offset, $limit));
    }

    /**
     * Jumlah naskah per nilai kunci; urutan mengikuti $labels, sisanya "tanpa nilai" bila ada.
     *
     * @param  list<array<string, mixed>>  $documents
     * @param  array<string, string>  $labels
     * @return list<array{id: string|null, label: string, value: int}>
     */
    private function countBy(array $documents, string $key, array $labels, string $emptyLabel): array
    {
        $items = [];
        foreach ($labels as $id => $label) {
            $items[] = ['id' => $id, 'label' => $label, 'value' => count(array_filter($documents, fn ($document) => $document[$key] === $id))];
        }
        $empty = count(array_filter($documents, fn ($document) => $document[$key] === null));
        if ($empty > 0) {
            $items[] = ['id' => null, 'label' => $emptyLabel, 'value' => $empty];
        }

        return $items;
    }

    /**
     * Mitra dengan naskah terbanyak; seri diurutkan nama A-Z. Naskah tanpa mitra dilewati.
     *
     * @param  list<array<string, mixed>>  $selected
     * @return list<array{id: int, name: string, count: int, types: list<string>}>
     */
    private function topPartners(array $selected): array
    {
        $partners = [];
        foreach ($selected as $document) {
            if ($document['partnerId'] === null) {
                continue;
            }
            $name = trim((string) $document['partner']);
            $partners[$document['partnerId']] ??= ['id' => $document['partnerId'], 'name' => $name !== '' ? $name : self::NO_PARTNER_NAME, 'count' => 0, 'types' => []];
            $partners[$document['partnerId']]['count']++;
            $partners[$document['partnerId']]['types'][$document['type']] = true;
        }
        usort($partners, fn ($a, $b) => $b['count'] <=> $a['count'] ?: $this->compareNames($a['name'], $b['name']) ?: $a['id'] <=> $b['id']);

        return array_map(function (array $partner) {
            $types = array_keys($partner['types']);

            return [...$partner, 'types' => [...array_values(array_intersect(NaskahAnalyticsService::TYPES, $types)), ...array_values(array_diff($types, NaskahAnalyticsService::TYPES))]];
        }, array_slice($partners, 0, self::TOP_PARTNERS));
    }

    /**
     * Naskah yang terhubung ke >= 2 prodi, dengan SEMUA prodinya. `total` = seluruh naskah hasil filter.
     *
     * @param  list<array<string, mixed>>  $selected
     * @return array{total: int, items: list<array<string, mixed>>}
     */
    private function crossProgram(array $selected): array
    {
        $items = array_values(array_filter($selected, fn (array $document) => count($document['programIds']) >= 2));
        usort($items, fn ($a, $b) => [count($b['programIds']), $b['startDate'], $b['id']] <=> [count($a['programIds']), $a['startDate'], $a['id']]);

        return [
            'total' => count($selected),
            'items' => array_map(fn (array $document) => [
                'id' => $document['id'],
                'type' => $document['type'],
                'title' => (string) $document['title'],
                'partner' => $document['partner'],
                'startDate' => $document['startDate'],
                'programNames' => $document['programNames'],
            ], $items),
        ];
    }

    /**
     * Setiap naskah menambah +1 ke SETIAP prodinya (AC US-2.12, tidak dibagi), termasuk prodi yang tidak dicentang.
     *
     * @param  list<array<string, mixed>>  $selected
     * @return list<array{id: string, label: string, value: int}>
     */
    private function contribution(array $selected): array
    {
        $programs = [];
        foreach ($selected as $document) {
            foreach ($document['programIds'] as $index => $id) {
                $programs[$id] ??= ['id' => $id, 'label' => $document['programNames'][$index], 'value' => 0];
                $programs[$id]['value']++;
            }
        }
        usort($programs, fn ($a, $b) => $b['value'] <=> $a['value'] ?: $this->compareNames($a['label'], $b['label']));

        return $programs;
    }

    /**
     * Angka "kerja sama aktif" per pin peta (aktif + akan berakhir). Mitra yang semua naskahnya kedaluwarsa tetap dikirim (0).
     *
     * @param  list<array<string, mixed>>  $selected
     * @return list<array{partnerId: int, activeAgreements: int}>
     */
    private function mapCounts(array $selected, CarbonInterface $now): array
    {
        $counts = [];
        foreach ($selected as $document) {
            if ($document['partnerId'] !== null) {
                $counts[$document['partnerId']] = ($counts[$document['partnerId']] ?? 0) + ($this->analytics->status($document, $now) === 'expired' ? 0 : 1);
            }
        }

        return array_map(fn (int $id, int $count) => ['partnerId' => $id, 'activeAgreements' => $count], array_keys($counts), $counts);
    }

    /** Urutan A-Z tanpa membedakan huruf besar/kecil, seperti localeCompare di React. */
    private function compareNames(string $a, string $b): int
    {
        return strcmp(Str::lower($a), Str::lower($b)) ?: strcmp($a, $b);
    }
}
