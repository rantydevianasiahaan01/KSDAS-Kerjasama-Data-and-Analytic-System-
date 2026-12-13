<?php

namespace App\Services\ModulC;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Mesin kalkulasi 6 indikator AMI dari data naskah (S5-02, US-3.1/3.2, US-2.12).
 *
 * Aturan (disepakati tim):
 *   - Naskah TS = naskah yang masa berlakunya beririsan dengan tahun akademik:
 *     tgl_mulai <= akhir TS dan (tanpa batas / tgl_berakhir kosong / tgl_berakhir >= awal TS).
 *     Naskah multi-tahun otomatis ikut dihitung di setiap TS (carry-over / retensi).
 *   - Hanya naskah terbit (status Modul B Aktif/Nonaktif); Draft tidak dihitung (NaskahModulB::terbit).
 *   - Hanya naskah Tridharma (punya baris naskah_tridharma), AC US-3.2. Keputusan PM 14/12 (H1):
 *     naskah tanpa Tri Dharma tidak dihitung dan PKS/IA tidak mewarisi Tri Dharma MoU induknya,
 *     tetapi PKS/IA tanpa Tri Dharma tetap menjadikan MoU induknya "ditindaklanjuti" (IND-6).
 *   - Dihitung per prodi (lewat naskah_prodi) dan untuk INSTITUSI (semua naskah, unik).
 *
 * Indikator (angka mentah yang sama dengan impor Excel S4-04):
 *   IND-1..3  jumlah naskah TS dengan mitra INTERNASIONAL / NASIONAL / LOKAL (mitra.asal_mitra Modul B)
 *   IND-4     mitra unik (nama dinormalisasi) ber-naskah MBKM / seluruh mitra unik
 *   IND-5     (jumlah naskah TS - jumlah naskah TS-1) / jumlah naskah TS-1; TS-1 = periode setahun sebelumnya
 *   IND-6     COUNT DISTINCT MoU TS yang punya turunan PKS/IA (naskah.induk_id) / COUNT DISTINCT MoU TS
 *
 * Hasil ditulis ke ami_results (sumber KALKULASI) + ami_result_documents (naskah yang dihitung),
 * dan carry-over ke document_year_carryovers. Menjalankan ulang aman: hasil lama ditimpa.
 */
class AmiCalculationService
{
    private const SCOPE_INPUTS = [
        'INTERNASIONAL' => ['kerjasama_internasional', 'IND-1'],
        'NASIONAL' => ['kerjasama_nasional', 'IND-2'],
        'LOKAL' => ['kerjasama_lokal', 'IND-3'],
    ];

    public function __construct(private AmiService $ami) {}

    /** Tahun akademik berjalan: is_current, lalu yang memuat hari ini, lalu yang terbaru. */
    public function currentAcademicYearId(): ?int
    {
        $today = now()->toDateString();
        $id = DB::table('academic_years')->where('is_current', true)->value('id')
            ?? DB::table('academic_years')->where('start_date', '<=', $today)->where('end_date', '>=', $today)->value('id')
            ?? DB::table('academic_years')->orderByDesc('start_date')->value('id');

        return $id !== null ? (int) $id : null;
    }

    /**
     * Menghitung & menyimpan 6 indikator untuk semua prodi aktif + institusi pada satu TS.
     *
     * withoutTridharma = naskah terbit yang aktif di TS tetapi tidak dihitung karena belum punya kategori Tri Dharma.
     *
     * @return array{academicYear: array{id: int, name: string}, entities: list<array<string, mixed>>, carryovers: int, withoutTridharma: int}
     */
    public function calculate(int $academicYearId, ?string $userId = null): array
    {
        $year = DB::table('academic_years')->where('id', $academicYearId)->first();
        abort_if($year === null, 404, 'Tahun akademik tidak ditemukan.');

        $start = Carbon::parse($year->start_date)->startOfDay();
        $end = Carbon::parse($year->end_date)->startOfDay();
        $documents = $this->documents();
        $tridharma = array_values(array_filter($documents, fn ($doc) => $doc['tridharma']));

        $active = array_values(array_filter($tridharma, fn ($doc) => $this->isActive($doc, $start, $end)));
        $previous = array_values(array_filter($tridharma, fn ($doc) => $this->isActive($doc, $start->copy()->subYear(), $end->copy()->subYear())));
        // Tindak lanjut MoU dilihat dari semua turunan terbit, termasuk PKS/IA yang belum punya Tri Dharma (keputusan PM 14/12).
        $followedMou = $this->followedMouIds($documents, $end);
        $withoutTridharma = count(array_filter($documents, fn ($doc) => ! $doc['tridharma'] && $this->isActive($doc, $start, $end)));

        $prodis = DB::table('prodi')->where('is_active', true)->orderBy('name')->get(['id', 'kode', 'name']);
        $indicators = $this->ami->indicators();
        $entities = [];

        DB::transaction(function () use ($prodis, $active, $previous, $followedMou, $indicators, $academicYearId, $userId, &$entities) {
            $targets = [['id' => null, 'kode' => AmiService::INSTITUSI, 'name' => 'Institusi']];
            foreach ($prodis as $prodi) {
                $targets[] = ['id' => $prodi->id, 'kode' => $prodi->kode, 'name' => $prodi->name];
            }

            foreach ($targets as $target) {
                $of = fn (array $docs) => $target['id'] === null
                    ? $docs
                    : array_values(array_filter($docs, fn ($doc) => in_array($target['id'], $doc['prodiIds'], true)));

                [$raw, $counted] = $this->rawNumbers($of($active), $of($previous), $followedMou);
                $values = $this->ami->calculate($raw, $indicators);
                $this->ami->store($target['id'], $academicYearId, $values, AmiService::SOURCE_CALCULATION, $userId, $indicators, $counted);

                $achieved = count(array_filter($values, fn ($value) => $value['tercapai']));
                $entities[] = [
                    'lingkup' => $target['id'] === null ? 'INSTITUSI' : 'PRODI',
                    'prodiId' => $target['id'],
                    'kode' => $target['kode'],
                    'name' => $target['name'],
                    'raw' => $raw,
                    'achieved' => $achieved,
                    'total' => count($values),
                    'status' => $achieved === count($values) ? 'TERCAPAI' : 'BELUM_TERCAPAI',
                ];
            }
        });

        return [
            'academicYear' => ['id' => (int) $year->id, 'name' => $year->name],
            'entities' => $entities,
            'carryovers' => $this->syncCarryovers($academicYearId, $active, $start),
            'withoutTridharma' => $withoutTridharma,
        ];
    }

    /**
     * Naskah terbit beserta mitra, prodi, dan tanda Tri Dharma-nya. Naskah tanpa Tri Dharma tetap dimuat
     * karena dipakai untuk tindak lanjut MoU (IND-6); penyaringannya di calculate().
     *
     * @return list<array<string, mixed>>
     */
    private function documents(): array
    {
        $prodi = DB::table('naskah_prodi')->get(['naskah_id', 'prodi_id'])->groupBy('naskah_id');

        return DB::table('naskah as n')
            ->leftJoin('mitra as m', 'm.id', '=', 'n.mitra_id')
            ->whereRaw(NaskahModulB::terbit())
            ->orderBy('n.id')
            ->get(['n.id as naskah_id', 'n.jenis', 'n.tgl_mulai', 'n.tgl_berakhir', 'n.is_tanpa_batas_waktu', 'n.is_magang',
                'n.induk_id as parent_id', 'm.id as mitra_id', 'm.nama', DB::raw(NaskahModulB::namaNormal().' as nama_normalisasi'),
                DB::raw(NaskahModulB::skala().' as skala_wilayah'),
                DB::raw('EXISTS (SELECT 1 FROM naskah_tridharma t WHERE t.naskah_id = n.id) as has_tridharma')])
            ->map(fn ($row) => [
                'id' => (int) $row->naskah_id,
                'type' => $row->jenis,
                'start' => Carbon::parse($row->tgl_mulai)->startOfDay(),
                'end' => $row->tgl_berakhir !== null ? Carbon::parse($row->tgl_berakhir)->startOfDay() : null,
                'unlimited' => (bool) $row->is_tanpa_batas_waktu,
                // IND-4: magang dihitung sebagai MBKM (keputusan PM 13/12). Flag is_magang diisi Modul B (form, impor, perpanjangan).
                'mbkm' => (bool) $row->is_magang,
                'tridharma' => (bool) $row->has_tridharma,
                'parentId' => $row->parent_id !== null ? (int) $row->parent_id : null,
                'partnerKey' => $this->partnerKey($row),
                'scope' => $row->skala_wilayah,
                'prodiIds' => $prodi->get($row->naskah_id, collect())->pluck('prodi_id')->all(),
            ])
            ->all();
    }

    /** Mitra yang sama dihitung sekali walau tercatat dua kali (nama_normalisasi, lalu nama). */
    private function partnerKey(object $row): ?string
    {
        if ($row->mitra_id === null) {
            return null;
        }
        $name = Str::lower(trim((string) ($row->nama_normalisasi ?: $row->nama)));

        return $name !== '' ? $name : 'mitra-'.$row->mitra_id;
    }

    private function isActive(array $doc, Carbon $start, Carbon $end): bool
    {
        return $doc['start']->lte($end) && ($doc['unlimited'] || $doc['end'] === null || $doc['end']->gte($start));
    }

    /**
     * MoU yang sudah ditindaklanjuti: punya turunan PKS/IA yang dimulai paling lambat akhir TS.
     *
     * @param  list<array<string, mixed>>  $documents
     * @return array<int, true>
     */
    private function followedMouIds(array $documents, Carbon $end): array
    {
        $followed = [];
        foreach ($documents as $doc) {
            if ($doc['parentId'] !== null && in_array($doc['type'], ['PKS', 'IA'], true) && $doc['start']->lte($end)) {
                $followed[$doc['parentId']] = true;
            }
        }

        return $followed;
    }

    /**
     * @param  list<array<string, mixed>>  $active
     * @param  list<array<string, mixed>>  $previous
     * @param  array<int, true>  $followedMou
     * @return array{0: array<string, int>, 1: array<string, list<int>>} angka mentah & naskah yang dihitung per indikator
     */
    private function rawNumbers(array $active, array $previous, array $followedMou): array
    {
        $ids = fn (array $docs) => array_column($docs, 'id');
        $raw = [];
        $counted = [];

        foreach (self::SCOPE_INPUTS as $scope => [$key, $code]) {
            $docs = array_filter($active, fn ($doc) => $doc['scope'] === $scope);
            $raw[$key] = count($docs);
            $counted[$code] = $ids($docs);
        }

        $partners = array_filter($active, fn ($doc) => $doc['partnerKey'] !== null);
        $mbkm = array_filter($partners, fn ($doc) => $doc['mbkm']);
        $raw['total_mitra'] = count(array_unique(array_column($partners, 'partnerKey')));
        $raw['mitra_mbkm'] = count(array_unique(array_column($mbkm, 'partnerKey')));
        $counted['IND-4'] = $ids($mbkm);

        $raw['kerjasama_ts'] = count($active);
        $raw['kerjasama_ts_lalu'] = count($previous);
        $counted['IND-5'] = $ids($active);

        // MoU unik: dihitung per naskah MoU, sekali saja walau punya banyak PKS/IA atau banyak prodi.
        $mou = array_values(array_unique($ids(array_filter($active, fn ($doc) => $doc['type'] === 'MoU'))));
        $raw['total_mou'] = count($mou);
        $raw['mou_ditindaklanjuti'] = count(array_filter($mou, fn ($id) => isset($followedMou[$id])));
        $counted['IND-6'] = $mou;

        return [$raw, $counted];
    }

    /**
     * Retensi otomatis: naskah aktif yang dimulai sebelum TS dicatat sebagai carry-over ke TS ini.
     * Catatan otomatis lama untuk TS ini diganti; catatan manual (is_auto = false) dibiarkan.
     *
     * @param  list<array<string, mixed>>  $active
     */
    private function syncCarryovers(int $academicYearId, array $active, Carbon $start): int
    {
        $years = DB::table('academic_years')->get(['id', 'start_date', 'end_date']);
        $sourceYear = function (Carbon $date) use ($years): ?int {
            $year = $years->first(fn ($year) => $date->betweenIncluded(Carbon::parse($year->start_date), Carbon::parse($year->end_date)));

            return $year !== null ? (int) $year->id : null;
        };

        $rows = [];
        foreach ($active as $doc) {
            if ($doc['start']->gte($start)) {
                continue;
            }
            foreach ($doc['prodiIds'] as $prodiId) {
                $rows[] = [
                    'id' => (string) Str::uuid(),
                    'naskah_id' => $doc['id'],
                    'prodi_id' => $prodiId,
                    'academic_year_id' => $academicYearId,
                    'source_year_id' => $sourceYear($doc['start']),
                    'is_auto' => true,
                    'created_at' => now(),
                ];
            }
        }

        return DB::transaction(function () use ($academicYearId, $rows) {
            DB::table('document_year_carryovers')->where('academic_year_id', $academicYearId)->where('is_auto', true)->delete();
            foreach (array_chunk($rows, 500) as $chunk) {
                DB::table('document_year_carryovers')->insertOrIgnore($chunk);
            }

            return DB::table('document_year_carryovers')->where('academic_year_id', $academicYearId)->count();
        });
    }
}
