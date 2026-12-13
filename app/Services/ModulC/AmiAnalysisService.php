<?php

namespace App\Services\ModulC;

use App\Models\BenefitModel;
use Illuminate\Support\Facades\DB;

/**
 * Data halaman penuh Analisis SPMI & AMI (S5-03, US-3.1/3.2/3.3):
 * kotak rumus, bar chart 6 indikator & MoU unik, drawer bukti, dan tren tahunan.
 *
 * Entitas = 'INSTITUSI' atau UUID prodi. Batas per peran diterapkan pemanggil (ProdiScope).
 */
class AmiAnalysisService
{
    public const INSTITUSI = AmiService::INSTITUSI;

    public function __construct(private AmiService $ami) {}

    /**
     * Rumus & target tiap indikator untuk kotak formula.
     *
     * @return list<array{code: string, name: string, description: ?string, formula: ?string, unit: ?string, targetOperator: string, targetValue: ?float}>
     */
    public function formulas(): array
    {
        return $this->ami->indicators()->values()->map(fn ($indicator) => [
            'code' => $indicator->code,
            'name' => $indicator->name,
            'description' => $indicator->description,
            'formula' => $indicator->formula_note,
            'unit' => $indicator->unit,
            'targetOperator' => $indicator->target_operator,
            'targetValue' => $indicator->target_value !== null ? (float) $indicator->target_value : null,
        ])->all();
    }

    /**
     * Pilihan entitas sesuai batas peran: admin/wr = institusi + semua prodi aktif.
     *
     * @param  list<string>|null  $allowed
     * @return list<array{id: string, label: string}>
     */
    public function entities(?array $allowed): array
    {
        $prodis = DB::table('prodi')->where('is_active', true)
            ->when($allowed !== null, fn ($query) => $query->whereIn('id', $allowed))
            ->orderBy('name')->get(['id', 'name'])
            ->map(fn ($prodi) => ['id' => $prodi->id, 'label' => $prodi->name])->all();

        return $allowed === null ? [['id' => self::INSTITUSI, 'label' => 'Institusi'], ...$prodis] : $prodis;
    }

    /**
     * @return list<array{id: int, name: string}> urut lama ke baru
     */
    public function academicYears(): array
    {
        return DB::table('academic_years')->orderBy('start_date')->get(['id', 'name'])
            ->map(fn ($year) => ['id' => (int) $year->id, 'name' => $year->name])->all();
    }

    /**
     * Nilai 6 indikator satu entitas pada satu TS (bar chart & MoU unik).
     * Indikator tanpa data: value/numerator/denominator null. Penyebut 0: hanya value yang null.
     *
     * @return array<string, mixed>
     */
    public function detail(string $entity, int $academicYearId): array
    {
        $rows = $this->results($entity)->where('r.academic_year_id', $academicYearId)
            ->get(['i.code', 'r.value', 'r.numerator', 'r.denominator', 'r.is_tercapai', 'r.sumber', 'r.calculated_at'])
            ->keyBy('code');

        $indicators = array_map(function (array $formula) use ($rows) {
            $row = $rows->get($formula['code']);

            return [
                'code' => $formula['code'],
                'name' => $formula['name'],
                'unit' => $formula['unit'],
                'targetOperator' => $formula['targetOperator'],
                'targetValue' => $formula['targetValue'],
                'value' => $row?->value !== null ? (float) $row->value : null,
                'numerator' => $row !== null && $row->numerator !== null ? (int) $row->numerator : null,
                'denominator' => $row !== null && $row->denominator !== null ? (int) $row->denominator : null,
                'tercapai' => $row !== null && (bool) $row->is_tercapai,
            ];
        }, $this->formulas());

        $first = $rows->first();
        $hasData = $rows->isNotEmpty();
        $achieved = count(array_filter($indicators, fn ($indicator) => $indicator['tercapai']));
        $mou = collect($indicators)->firstWhere('code', 'IND-6');

        return [
            'hasData' => $hasData,
            'source' => $first?->sumber,
            'calculatedAt' => $first?->calculated_at !== null ? (string) $first->calculated_at : null,
            'achieved' => $hasData ? $achieved : null,
            'total' => count($indicators),
            'status' => $hasData ? ($achieved === count($indicators) ? 'TERCAPAI' : 'BELUM_TERCAPAI') : null,
            'indicators' => $indicators,
            // MoU unik (IND-6): MoU yang ditindaklanjuti vs seluruh MoU unik.
            'mou' => $mou !== null && $mou['denominator'] !== null
                ? ['followed' => $mou['numerator'], 'total' => $mou['denominator'], 'notFollowed' => $mou['denominator'] - $mou['numerator'], 'percent' => $mou['value']]
                : null,
        ];
    }

    /**
     * Tren antar tahun: semua tahun akademik, nilai null bila tahun itu tanpa data atau
     * persentasenya tidak bisa dihitung karena penyebut 0 (tampil "–").
     *
     * @return list<array{academicYear: array{id: int, name: string}, values: array<string, ?float>, achieved: ?int}>
     */
    public function trend(string $entity): array
    {
        $rows = $this->results($entity)->get(['r.academic_year_id', 'i.code', 'r.value', 'r.is_tercapai'])->groupBy('academic_year_id');
        $codes = array_column($this->formulas(), 'code');

        return array_map(function (array $year) use ($rows, $codes) {
            $byCode = $rows->get($year['id'], collect())->keyBy('code');
            $values = [];
            foreach ($codes as $code) {
                $value = $byCode->get($code)?->value;
                $values[$code] = $value !== null ? (float) $value : null;
            }

            return [
                'academicYear' => $year,
                'values' => $values,
                'achieved' => $byCode->isEmpty() ? null : $byCode->filter(fn ($row) => (bool) $row->is_tercapai)->count(),
            ];
        }, $this->academicYears());
    }

    /**
     * Drawer drill-down: naskah yang dihitung pada satu indikator (dari kalkulasi otomatis).
     * Hasil impor Excel tidak punya daftar naskah.
     *
     * @return array{source: ?string, documents: list<array<string, mixed>>}
     */
    public function evidence(string $entity, int $academicYearId, string $code): array
    {
        $result = $this->results($entity)->where('r.academic_year_id', $academicYearId)->where('i.code', $code)->first(['r.id', 'r.sumber']);
        if ($result === null) {
            return ['source' => null, 'documents' => []];
        }

        $prodi = DB::table('naskah_prodi as np')->join('prodi as p', 'p.id', '=', 'np.prodi_id')
            ->orderBy('p.name')->get(['np.naskah_id', 'p.name'])->groupBy('naskah_id');

        $documents = DB::table('ami_result_documents as d')
            ->join('naskah as n', 'n.id', '=', 'd.naskah_id')
            ->leftJoin('mitra as m', 'm.id', '=', 'n.mitra_id')
            ->where('d.result_id', $result->id)
            ->orderBy('n.tgl_mulai')->orderBy('n.id')
            ->get(['n.id as naskah_id', 'n.jenis', 'n.nomor_dokumen as nomor', 'n.judul', 'n.tgl_mulai', 'n.tgl_berakhir', 'n.is_tanpa_batas_waktu',
                'n.status as status_validasi', 'n.is_magang', 'n.induk_id as parent_id', 'm.nama',
                DB::raw(NaskahModulB::skala().' as skala_wilayah')])
            ->map(fn ($row) => [
                'id' => (int) $row->naskah_id,
                'type' => $row->jenis,
                'number' => $row->nomor,
                'title' => $row->judul,
                'partner' => $row->nama,
                'partnerScope' => $row->skala_wilayah,
                'startDate' => substr((string) $row->tgl_mulai, 0, 10),
                'endDate' => $row->tgl_berakhir !== null ? substr((string) $row->tgl_berakhir, 0, 10) : null,
                'unlimited' => (bool) $row->is_tanpa_batas_waktu,
                'validation' => $row->status_validasi,
                'mbkm' => (bool) $row->is_magang,   // sama dengan sumber IND-4 di AmiCalculationService
                'programNames' => $prodi->get($row->naskah_id, collect())->pluck('name')->all(),
            ])
            ->all();

        return ['source' => $result->sumber, 'documents' => $this->withActivities($documents)];
    }

    /**
     * Tab "Naskah Carry-over" (US-3.1): status tiap naskah entitas pada satu TS.
     * Aturan sama dengan AmiCalculationService (naskah Draft dan naskah tanpa Tri Dharma tidak dihitung):
     *   BARU         aktif di TS dan dimulai di dalam TS
     *   TERBAWA      aktif di TS tetapi dimulai sebelum TS (carry-over otomatis)
     *   KEDALUWARSA  aktif di TS-1 tetapi sudah berakhir sebelum TS dimulai
     * sourceAcademicYear = tahun akademik tempat naskah mulai tercatat.
     *
     * @return array{academicYear: array{id: int, name: string}, previousAcademicYear: array{id: int, name: string}|null, documents: list<array<string, mixed>>}|null
     */
    public function carryover(string $entity, int $academicYearId): ?array
    {
        $years = DB::table('academic_years')->orderBy('start_date')->get(['id', 'name', 'start_date', 'end_date']);
        $year = $years->firstWhere('id', $academicYearId);
        if ($year === null) {
            return null;
        }

        $start = $year->start_date;
        $previous = $years->filter(fn ($item) => $item->end_date < $start)->last();
        $prevStart = date('Y-m-d', strtotime($start.' -1 year'));
        $yearOf = function (string $date) use ($years): ?array {
            $found = $years->first(fn ($item) => $item->start_date <= $date && $item->end_date >= $date);

            return $found !== null ? ['id' => (int) $found->id, 'name' => $found->name] : null;
        };
        $sources = DB::table('document_year_carryovers')->where('academic_year_id', $academicYearId)
            ->whereNotNull('source_year_id')->pluck('source_year_id', 'naskah_id');

        $documents = DB::table('naskah as n')
            ->leftJoin('mitra as m', 'm.id', '=', 'n.mitra_id')
            ->when($entity !== self::INSTITUSI, fn ($query) => $query->whereExists(fn ($exists) => $exists->from('naskah_prodi as np')
                ->whereColumn('np.naskah_id', 'n.id')->where('np.prodi_id', $entity)))
            ->whereRaw(NaskahModulB::terbit())
            ->whereExists(fn ($exists) => $exists->from('naskah_tridharma as t')->whereColumn('t.naskah_id', 'n.id'))   // H1
            ->where('n.tgl_mulai', '<=', $year->end_date)
            ->where(fn ($query) => $query->where('n.is_tanpa_batas_waktu', true)->orWhereNull('n.tgl_berakhir')->orWhere('n.tgl_berakhir', '>=', $prevStart))
            ->orderBy('n.tgl_mulai')->orderBy('n.id')
            ->get(['n.id as naskah_id', 'n.jenis', 'n.judul', 'n.tgl_mulai', 'n.tgl_berakhir', 'n.is_tanpa_batas_waktu', 'm.nama'])
            ->map(function ($row) use ($start, $prevStart, $yearOf, $years, $sources) {
                $begin = substr((string) $row->tgl_mulai, 0, 10);
                $end = $row->tgl_berakhir !== null ? substr((string) $row->tgl_berakhir, 0, 10) : null;
                $activeInTs = $row->is_tanpa_batas_waktu || $end === null || $end >= $start;

                if ($activeInTs) {
                    $status = $begin >= $start ? 'BARU' : 'TERBAWA';
                } elseif ($begin < $start && $end >= $prevStart) {
                    $status = 'KEDALUWARSA';
                } else {
                    return null;
                }

                $source = $sources->has($row->naskah_id) ? $years->firstWhere('id', $sources[$row->naskah_id]) : null;

                return [
                    'id' => (int) $row->naskah_id,
                    'type' => $row->jenis,
                    'title' => $row->judul,
                    'partner' => $row->nama,
                    'startDate' => $begin,
                    'endDate' => $end,
                    'unlimited' => (bool) $row->is_tanpa_batas_waktu,
                    'sourceAcademicYear' => $source !== null ? ['id' => (int) $source->id, 'name' => $source->name] : $yearOf($begin),
                    'status' => $status,
                ];
            })
            ->filter()
            ->sortBy(fn ($doc) => [array_search($doc['status'], ['TERBAWA', 'BARU', 'KEDALUWARSA'], true), $doc['startDate'], $doc['id']])
            ->values()
            ->all();

        return [
            'academicYear' => ['id' => (int) $year->id, 'name' => $year->name],
            'previousAcademicYear' => $previous !== null ? ['id' => (int) $previous->id, 'name' => $previous->name] : null,
            'documents' => $documents,
        ];
    }

    /**
     * S5-04: tautkan bukti kegiatan (entri manfaat + link/PDF) ke setiap naskah di drawer.
     * Bukti ditempatkan di naskah IA, jadi naskah induk (mis. MoU) ikut menampilkan bukti
     * dari IA turunannya.
     *
     * @param  list<array<string, mixed>>  $documents
     * @return list<array<string, mixed>>
     */
    private function withActivities(array $documents): array
    {
        $ids = array_column($documents, 'id');
        if ($ids === []) {
            return $documents;
        }

        // Semua IA turunan (anak/cucu): di Modul B hierarkinya MoU -> PKS -> IA.
        $children = NaskahModulB::turunan($ids, BenefitEvidenceService::EVIDENCE_DOCUMENT_TYPES);

        $benefits = app(BenefitEvidenceService::class);
        $entries = BenefitModel::with('evidenceFiles')
            ->whereIn('naskah_id', [...$ids, ...$children->pluck('naskah_id')->map(fn ($id) => (int) $id)->unique()->all()])
            ->orderByDesc('tanggal_manfaat')
            ->get()
            ->groupBy('naskah_id');

        return array_map(function (array $document) use ($children, $entries, $benefits) {
            // naskahId/naskahType/naskahTitle = naskah tempat bukti dicatat (naskah itu sendiri atau IA turunannya).
            $activities = $entries->get($document['id'], collect())
                ->map(fn ($benefit) => [...$benefits->toEntry($benefit), 'naskahId' => $document['id'], 'naskahType' => $document['type'], 'naskahTitle' => $document['title']]);
            foreach ($children->where('akar_id', $document['id']) as $child) {
                $activities = $activities->concat($entries->get($child->naskah_id, collect())
                    ->map(fn ($benefit) => [...$benefits->toEntry($benefit), 'naskahId' => (int) $child->naskah_id, 'naskahType' => $child->jenis, 'naskahTitle' => $child->judul]));
            }

            return [...$document, 'activities' => $activities->sortByDesc('date')->values()->all()];
        }, $documents);
    }

    private function results(string $entity)
    {
        return DB::table('ami_results as r')
            ->join('ami_indicators as i', 'i.id', '=', 'r.indicator_id')
            ->when(
                $entity === self::INSTITUSI,
                fn ($query) => $query->where('r.lingkup_data', 'INSTITUSI'),
                fn ($query) => $query->where('r.lingkup_data', 'PRODI')->where('r.prodi_id', $entity),
            );
    }
}
