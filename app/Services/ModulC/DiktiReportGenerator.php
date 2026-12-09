<?php

namespace App\Services\ModulC;

use App\Models\BenefitModel;
use App\Models\EvidenceFileModel;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Generator laporan format akreditasi Dikti per prodi (S5-05, US-2.13/2.14).
 *
 * Mengikuti LKPS Tabel 1 "Kerja Sama Tridharma" (Pendidikan / Penelitian / PkM):
 *   No | Lembaga Mitra | Tingkat | Judul Kegiatan Kerja Sama | Manfaat bagi PS |
 *   Waktu dan Durasi | Bukti Kerja Sama | Tahun Berakhir
 * Periode TS-2 s.d. TS: naskah prodi yang masa berlakunya beririsan dengan periode itu
 * (naskah Draft Modul B belum terbit, tidak dimuat). Isian yang kosong ditandai "Data belum lengkap".
 */
class DiktiReportGenerator
{
    public const MISSING = 'Data belum lengkap';

    public const SECTIONS = [
        // Penomoran mengikuti layar Modul C (desain Figma "Tabel 1.a").
        'pendidikan' => 'Tabel 1.a — Kerja Sama Pendidikan',
        'penelitian' => 'Tabel 1.b — Kerja Sama Penelitian',
        'pengabdian' => 'Tabel 1.c — Kerja Sama PkM',
        'belum_dikategorikan' => 'Kerja Sama Belum Dikategorikan Tridharma',
    ];

    public const COLUMNS = [
        'mitra' => 'Lembaga Mitra',
        'tingkat' => 'Tingkat',
        'judul' => 'Judul Kegiatan Kerja Sama',
        'manfaat' => 'Manfaat bagi PS yang Diakreditasi',
        'waktu' => 'Waktu dan Durasi',
        'bukti' => 'Bukti Kerja Sama',
        'tahunBerakhir' => 'Tahun Berakhirnya Kerja Sama',
    ];

    private const TINGKAT = ['INTERNASIONAL' => 'Internasional', 'NASIONAL' => 'Nasional', 'LOKAL' => 'Wilayah/Lokal'];

    /**
     * @return array<string, mixed>
     */
    public function build(string $prodiId, int $academicYearId): array
    {
        $prodi = DB::table('prodi')->where('id', $prodiId)->first(['id', 'kode', 'name', 'jenjang']);
        $year = DB::table('academic_years')->where('id', $academicYearId)->first(['id', 'name', 'start_date', 'end_date']);
        abort_if($prodi === null || $year === null, 404, 'Prodi atau tahun akademik tidak ditemukan.');

        $end = Carbon::parse($year->end_date)->startOfDay();
        $start = Carbon::parse($year->start_date)->startOfDay()->subYears(2);
        $documents = $this->documents($prodiId, $start, $end);
        $activities = $this->activities(array_column($documents, 'id'));

        $sections = array_fill_keys(array_keys(self::SECTIONS), []);
        foreach ($documents as $document) {
            $row = $this->row($document, $activities[$document['id']] ?? []);
            $targets = $document['tridharma'] !== [] ? $document['tridharma'] : ['belum_dikategorikan'];
            foreach ($targets as $section) {
                $sections[$section][] = $row;
            }
        }

        $missing = [];
        $result = [];
        foreach (self::SECTIONS as $key => $title) {
            $rows = [];
            foreach ($sections[$key] as $index => $row) {
                $row['no'] = $index + 1;
                foreach ($row['missing'] as $field) {
                    $missing[] = ['section' => $title, 'no' => $row['no'], 'naskah' => $row['judulAsli'], 'field' => self::COLUMNS[$field] ?? 'Kategori Tridharma'];
                }
                $rows[] = $row;
            }
            if ($key === 'belum_dikategorikan' && $rows === []) {
                continue;
            }
            $result[] = ['key' => $key, 'title' => $title, 'rows' => $rows, 'byTingkat' => $this->byTingkat($rows)];
        }

        return [
            'prodi' => ['id' => $prodi->id, 'kode' => $prodi->kode, 'name' => $prodi->name, 'jenjang' => $prodi->jenjang],
            'academicYear' => ['id' => (int) $year->id, 'name' => $year->name],
            'period' => ['start' => $start->toDateString(), 'end' => $end->toDateString(), 'label' => 'TS-2 s.d. TS ('.$this->yearLabel($start).' s.d. '.$year->name.')'],
            'sections' => $result,
            'documentCount' => count($documents),
            'progress' => $this->progress($result, $missing),
            'missingFields' => $missing,
            'isComplete' => $documents !== [] && $missing === [],
            'generatedAt' => now()->toIso8601String(),
        ];
    }

    /**
     * Menyimpan arsip laporan ke accreditation_reports.
     *
     * @param  array<string, mixed>  $report
     */
    public function archive(array $report, ?string $userId): string
    {
        $id = (string) Str::uuid();
        DB::table('accreditation_reports')->insert([
            'id' => $id,
            'prodi_id' => $report['prodi']['id'],
            'academic_year_id' => $report['academicYear']['id'],
            'report_data' => json_encode($report),
            'missing_fields' => json_encode($report['missingFields']),
            'is_complete' => $report['isComplete'],
            'generated_by' => $userId,
            'generated_at' => now(),
        ]);

        return $id;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function documents(string $prodiId, Carbon $start, Carbon $end): array
    {
        // Nilai tridharma Modul B (Pendidikan/Penelitian/PKM) dipetakan ke kunci SECTIONS.
        $tridharma = DB::table('naskah_tridharma')->get(['naskah_id', 'tridharma'])
            ->map(fn ($row) => (object) ['naskah_id' => (int) $row->naskah_id, 'tridharma' => NaskahModulB::tridharma($row->tridharma)])
            ->groupBy('naskah_id');

        return DB::table('naskah as n')
            ->join('naskah_prodi as np', 'np.naskah_id', '=', 'n.id')
            ->leftJoin('mitra as m', 'm.id', '=', 'n.mitra_id')
            ->where('np.prodi_id', $prodiId)
            ->whereRaw(NaskahModulB::terbit())
            ->where('n.tgl_mulai', '<=', $end->toDateString())
            ->where(fn ($query) => $query->where('n.is_tanpa_batas_waktu', true)->orWhereNull('n.tgl_berakhir')->orWhere('n.tgl_berakhir', '>=', $start->toDateString()))
            ->orderBy('n.tgl_mulai')->orderBy('n.id')
            ->get(['n.id as naskah_id', 'n.jenis', 'n.nomor_dokumen as nomor', 'n.judul', 'n.tgl_mulai', 'n.tgl_berakhir', 'n.is_tanpa_batas_waktu', 'm.nama',
                DB::raw(NaskahModulB::skala().' as skala_wilayah')])
            ->map(fn ($row) => [
                'id' => (int) $row->naskah_id,
                'type' => $row->jenis,
                'number' => $row->nomor,
                'title' => $row->judul,
                'start' => Carbon::parse($row->tgl_mulai),
                'end' => $row->tgl_berakhir !== null ? Carbon::parse($row->tgl_berakhir) : null,
                'unlimited' => (bool) $row->is_tanpa_batas_waktu,
                'partner' => $row->nama,
                'scope' => $row->skala_wilayah,
                'tridharma' => array_values(array_intersect(array_keys(self::SECTIONS), $tridharma->get((int) $row->naskah_id, collect())->pluck('tridharma')->all())),
            ])
            ->all();
    }

    /**
     * Bukti kegiatan per naskah: entri manfaat di naskah itu dan di IA turunannya (S5-04).
     *
     * @param  list<int>  $ids
     * @return array<int, list<BenefitModel>>
     */
    private function activities(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        // IA turunan (anak/cucu; Modul B: MoU -> PKS -> IA) -> daftar naskah akar yang dimuat.
        $roots = NaskahModulB::turunan($ids, BenefitEvidenceService::EVIDENCE_DOCUMENT_TYPES)
            ->groupBy(fn ($row) => (int) $row->naskah_id)
            ->map(fn ($rows) => $rows->pluck('akar_id')->map(fn ($id) => (int) $id)->unique()->all());

        // Bukti di IA tampil di baris IA itu sendiri (bila IA dimuat) dan di baris naskah leluhurnya.
        $listed = array_flip($ids);
        $result = [];
        BenefitModel::with('evidenceFiles')
            ->whereIn('naskah_id', [...$ids, ...$roots->keys()->all()])
            ->orderBy('tanggal_manfaat')
            ->get()
            ->each(function (BenefitModel $benefit) use (&$result, $roots, $listed) {
                $id = (int) $benefit->naskah_id;
                if (isset($listed[$id])) {
                    $result[$id][] = $benefit;
                }
                foreach ($roots->get($id, []) as $root) {
                    if ($root !== $id && isset($listed[$root])) {
                        $result[$root][] = $benefit;
                    }
                }
            });

        return $result;
    }

    /**
     * @param  array<string, mixed>  $document
     * @param  list<BenefitModel>  $activities
     * @return array<string, mixed>
     */
    private function row(array $document, array $activities): array
    {
        $manfaat = array_values(array_unique(array_filter(array_map(fn (BenefitModel $benefit) => trim($benefit->description), $activities))));

        $bukti = [];
        if (filled($document['number'])) {
            $bukti[] = "{$document['type']} No. {$document['number']}";
        }
        foreach ($activities as $benefit) {
            foreach ($benefit->evidenceFiles as $file) {
                /** @var EvidenceFileModel $file */
                $bukti[] = $file->is_tautan ? $file->file_url : $file->file_name;
            }
        }

        $values = [
            'mitra' => filled($document['partner']) ? $document['partner'] : null,
            'tingkat' => self::TINGKAT[$document['scope']] ?? null,
            'judul' => filled($document['title']) ? $document['title'] : null,
            'manfaat' => $manfaat !== [] ? implode('; ', $manfaat) : null,
            'waktu' => $this->duration($document),
            'bukti' => $bukti !== [] ? implode('; ', array_values(array_unique($bukti))) : null,
            'tahunBerakhir' => $document['unlimited'] ? 'Tanpa batas' : $document['end']?->format('Y'),
        ];

        $missing = array_keys(array_filter($values, fn ($value) => $value === null));
        if ($document['tridharma'] === []) {
            $missing[] = 'tridharma';
        }

        return [
            'naskahId' => $document['id'],
            'jenis' => $document['type'],
            'judulAsli' => $document['title'],
            ...array_map(fn ($value) => $value ?? self::MISSING, $values),
            'missing' => $missing,
        ];
    }

    /**
     * Progres penyusunan: isian terisi dibanding seluruh isian (7 kolom per baris,
     * ditambah kategori tridharma untuk baris yang belum dikategorikan).
     *
     * @param  list<array<string, mixed>>  $sections
     * @param  list<array<string, mixed>>  $missing
     * @return array{filled: int, total: int, percent: int}
     */
    private function progress(array $sections, array $missing): array
    {
        $total = 0;
        foreach ($sections as $section) {
            $total += count($section['rows']) * count(self::COLUMNS);
            if ($section['key'] === 'belum_dikategorikan') {
                $total += count($section['rows']);
            }
        }
        $filled = $total - count($missing);

        return ['filled' => $filled, 'total' => $total, 'percent' => $total > 0 ? (int) floor($filled / $total * 100) : 0];
    }

    private function duration(array $document): ?string
    {
        $start = $document['start']->format('d/m/Y');
        if ($document['unlimited']) {
            return "{$start} s.d. tanpa batas";
        }
        if ($document['end'] === null) {
            return null;
        }

        $months = (int) $document['start']->diffInMonths($document['end']);
        $years = intdiv($months, 12);
        $rest = $months % 12;
        $length = trim(($years > 0 ? "{$years} tahun " : '').($rest > 0 || $years === 0 ? "{$rest} bulan" : ''));

        return "{$start} s.d. {$document['end']->format('d/m/Y')} ({$length})";
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, int>
     */
    private function byTingkat(array $rows): array
    {
        $counts = array_fill_keys(array_values(self::TINGKAT), 0);
        foreach ($rows as $row) {
            if (isset($counts[$row['tingkat']])) {
                $counts[$row['tingkat']]++;
            }
        }

        return $counts;
    }

    private function yearLabel(Carbon $start): string
    {
        return DB::table('academic_years')->where('start_date', '<=', $start->toDateString())->where('end_date', '>=', $start->toDateString())->value('name')
            ?? $start->format('Y').'/'.($start->year + 1);
    }
}
