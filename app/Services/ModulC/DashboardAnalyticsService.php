<?php

namespace App\Services\ModulC;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Query dasbor analitik Beranda (S4-05): search-filter satu baris, checkbox
 * prodi, grafik per kategori mitra (bidang) & skop, peta pin mitra, dan tab
 * per prodi. Ringkasan dasarnya memakai NaskahAnalyticsService, jadi angka
 * total/status/jenis/tahun sama dengan halaman Analisis dan ekspor Excel.
 *
 * Filter:
 *   programIds list<uuid>  kosong = semua prodi
 *   type       ?string     LoI/MoU/MoA/PKS/CA/IA
 *   year       ?int        tahun mulai berlaku
 *   status     ?string     active/expiring/expired
 *   scope      ?string     nasional/lokal/internasional
 *   category   ?string     PENDIDIKAN/INDUSTRI/... (kategori_mitra)
 *   search     ?string     kata kunci judul, nomor, atau nama mitra (semua kata harus cocok)
 */
class DashboardAnalyticsService
{
    public const CATEGORIES = [
        'PENDIDIKAN' => 'Pendidikan',
        'INDUSTRI' => 'Industri',
        'PEMERINTAH' => 'Pemerintah',
        'ORGANISASI' => 'Organisasi',
        'LEMBAGA' => 'Lembaga',
        'YAYASAN' => 'Yayasan',
        'UMKM' => 'UMKM',
    ];

    public const MAX_RESULTS = 20;

    /** Nilai mitra.negara yang dianggap dalam negeri. */
    private const DOMESTIC = ['indonesia', 'id', 'idn', 'ri'];

    public function __construct(private NaskahAnalyticsService $analytics) {}

    /**
     * @param  list<array<string, mixed>>  $documents  seluruh naskah (NaskahAnalyticsService::documents())
     * @param  array{programIds: list<string>, type: ?string, year: ?int, status: ?string, scope: ?string, category: ?string, search: ?string}  $filter
     * @param  array<string, string>  $programNames  id => nama prodi, untuk label tab
     * @return array<string, mixed>
     */
    public function dashboard(array $documents, array $filter, CarbonInterface $now, array $programNames = []): array
    {
        $base = ['programIds' => $filter['programIds'], 'type' => $filter['type'], 'year' => $filter['year']];
        $narrowed = $this->applyExtraFilters($documents, $filter, $now);
        $selected = $this->analytics->filter($narrowed, $base);

        $results = $selected;
        usort($results, fn ($a, $b) => [$b['startDate'], $b['id']] <=> [$a['startDate'], $a['id']]);

        return [
            'summary' => $this->analytics->summarize($narrowed, $base, $now, $documents),
            'byCategory' => $this->countBy($selected, 'partnerCategory', self::CATEGORIES, 'Tanpa kategori'),
            'byScope' => $this->countBy($selected, 'partnerScope', NaskahAnalyticsService::SCOPES, 'Belum diisi'),
            'map' => $this->map($selected),
            'tabs' => $this->tabs($narrowed, $base, $now, $programNames),
            'resultCount' => count($selected),
            'results' => array_map(fn (array $document) => [
                'id' => $document['id'],
                'type' => $document['type'],
                'number' => $document['number'],
                'title' => $document['title'],
                'partner' => $document['partner'],
                'status' => $this->analytics->status($document, $now),
                'startDate' => $document['startDate'],
                'endDate' => $document['endDate'],
                'programNames' => $document['programNames'],
            ], array_slice($results, 0, self::MAX_RESULTS)),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $documents
     * @return list<array<string, mixed>>
     */
    private function applyExtraFilters(array $documents, array $filter, CarbonInterface $now): array
    {
        $words = $filter['search'] === null ? [] : preg_split('/\s+/u', Str::lower(trim($filter['search'])), -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_filter($documents, function (array $document) use ($filter, $now, $words) {
            if ($filter['status'] !== null && $this->analytics->status($document, $now) !== $filter['status']) {
                return false;
            }
            if ($filter['scope'] !== null && $document['partnerScope'] !== $filter['scope']) {
                return false;
            }
            if ($filter['category'] !== null && $document['partnerCategory'] !== $filter['category']) {
                return false;
            }
            $haystack = Str::lower(implode(' ', [$document['title'], $document['number'] ?? '', $document['partner'] ?? '']));
            foreach ($words as $word) {
                if (! str_contains($haystack, $word)) {
                    return false;
                }
            }

            return true;
        }));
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
     * Pin peta: mitra dalam negeri per provinsi, luar negeri per negara.
     * Mitra & naskah dihitung unik per pin; mitra tanpa lokasi dihitung di "unmapped".
     *
     * @param  list<array<string, mixed>>  $documents
     * @return array{provinces: list<array<string, mixed>>, countries: list<array<string, mixed>>, unmapped: array{partners: int, documents: int}}
     */
    private function map(array $documents): array
    {
        $provinces = [];
        $countries = [];
        $unmapped = ['partners' => [], 'documents' => 0];

        foreach ($documents as $document) {
            $partner = $document['partnerId'] ?? 'tanpa-mitra-'.$document['id'];
            $country = $document['partnerCountry'];

            if ($document['partnerProvince'] !== null) {
                $provinces[$document['partnerProvince']]['partners'][$partner] = true;
                $provinces[$document['partnerProvince']]['documents'] = ($provinces[$document['partnerProvince']]['documents'] ?? 0) + 1;
            } elseif ($country !== null && ! in_array(Str::lower($country), self::DOMESTIC, true)) {
                $key = Str::lower($country);
                $countries[$key]['name'] ??= $country;
                $countries[$key]['partners'][$partner] = true;
                $countries[$key]['documents'] = ($countries[$key]['documents'] ?? 0) + 1;
            } else {
                $unmapped['partners'][$partner] = true;
                $unmapped['documents']++;
            }
        }

        $reference = $provinces === [] ? collect() : DB::table('provinsi')->whereIn('kode', array_keys($provinces))->get()->keyBy('kode');

        $provinceList = [];
        foreach ($provinces as $code => $data) {
            $province = $reference->get((string) $code);
            if ($province !== null && ($province->lingkup ?? 'nasional') === 'internasional') {
                $key = Str::lower($province->nama);
                $countries[$key]['name'] ??= $province->nama;
                foreach ($data['partners'] as $partner => $v) {
                    $countries[$key]['partners'][$partner] = true;
                }
                $countries[$key]['documents'] = ($countries[$key]['documents'] ?? 0) + $data['documents'];
                continue;
            }
            $provinceList[] = [
                'code' => (string) $code,
                'name' => $province !== null ? $province->nama : (string) $code,
                'latitude' => $province !== null ? (float) $province->latitude : null,
                'longitude' => $province !== null ? (float) $province->longitude : null,
                'partners' => count($data['partners']),
                'documents' => $data['documents'],
            ];
        }
        usort($provinceList, fn ($a, $b) => [$b['partners'], $a['name']] <=> [$a['partners'], $b['name']]);

        $countryList = array_values(array_map(fn ($data) => [
            'name' => $data['name'],
            'partners' => count($data['partners']),
            'documents' => $data['documents'],
        ], $countries));
        usort($countryList, fn ($a, $b) => [$b['partners'], $a['name']] <=> [$a['partners'], $b['name']]);

        return [
            'provinces' => $provinceList,
            'countries' => $countryList,
            'unmapped' => ['partners' => count($unmapped['partners']), 'documents' => $unmapped['documents']],
        ];
    }

    /**
     * Tab per prodi, hanya bila lebih dari satu prodi dipilih.
     *
     * @param  list<array<string, mixed>>  $documents
     * @param  array<string, string>  $programNames
     * @return list<array<string, mixed>>
     */
    private function tabs(array $documents, array $base, CarbonInterface $now, array $programNames): array
    {
        if (count($base['programIds']) < 2) {
            return [];
        }

        $tabs = [];
        foreach ($base['programIds'] as $programId) {
            $summary = $this->analytics->summarize($documents, [...$base, 'programIds' => [$programId]], $now);
            $tabs[] = [
                'programId' => $programId,
                'name' => $programNames[$programId] ?? $programId,
                'total' => $summary['total'],
                'active' => $summary['active'],
                'expiring' => $summary['expiring'],
                'expired' => $summary['expired'],
                'byType' => $summary['byType'],
            ];
        }
        usort($tabs, fn ($a, $b) => strcmp($a['name'], $b['name']));

        return $tabs;
    }
}
