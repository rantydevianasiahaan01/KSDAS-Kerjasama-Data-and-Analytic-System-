<?php

namespace App\Http\Controllers\ModulC;

use App\Http\Controllers\Controller;
use App\Services\ModulC\AmiService;
use App\Services\ModulC\DiktiReportGenerator;
use App\Services\ModulC\ModulCAccess;
use App\Services\ModulC\ModulCExcelBuilder;
use App\Services\ModulC\NaskahAnalyticsService;
use App\Services\ModulC\ProdiScope;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Unduh Excel Modul C (S4-04).
 *
 *   GET /modul-c/ekspor/naskah?prodi[]=<uuid>&jenis=PKS&tahun=2025&tahun_akademik=<id>&status=active
 *   GET /modul-c/ekspor/ami?tahun_akademik=<id>&prodi=<uuid>
 *   GET /modul-c/ami/template
 *   GET /modul-c/laporan-dikti?prodi=<uuid>&tahun_akademik=<id>   (S5-05)
 *
 * Parameter kosong atau "Semua" = tanpa filter. Fase 1 (preview) memakai
 * ?sebagai=<uuid user contoh> sebagai identitas: kaprodi otomatis dibatasi
 * ke prodinya sendiri. Saat SSO dipakai, ganti actor() dengan pengguna login.
 */
class ModulCExportController extends Controller
{
    private const ALL = 'Semua';

    public function naskah(Request $request, NaskahAnalyticsService $analytics, ModulCExcelBuilder $builder): StreamedResponse
    {
        $input = $this->validated($request, [
            'prodi' => ['nullable', 'array', 'max:100'],
            'prodi.*' => ['uuid'],
            'jenis' => ['nullable', 'string', Rule::in([self::ALL, ...NaskahAnalyticsService::TYPES])],
            'tahun' => ['nullable', 'string', 'regex:/^(Semua|(19|20)\d{2})$/'],
            // Filter TA & status halaman Analisis (S4-05), agar isi file sama dengan layar.
            'tahun_akademik' => ['nullable', 'integer', Rule::exists('academic_years', 'id')],
            'status' => ['nullable', 'string', Rule::in([self::ALL, ...array_keys(NaskahAnalyticsService::STATUSES)])],
        ]);
        $actor = $this->actor($request);

        $filter = [
            'programIds' => array_values(array_unique($input['prodi'] ?? [])),
            'type' => ($input['jenis'] ?? self::ALL) === self::ALL ? null : $input['jenis'],
            'year' => ($input['tahun'] ?? self::ALL) === self::ALL ? null : (int) $input['tahun'],
        ];
        $filter['programIds'] = app(ProdiScope::class)->narrow($filter['programIds'], $this->allowed($actor));
        $period = isset($input['tahun_akademik']) ? DB::table('academic_years')->where('id', $input['tahun_akademik'])->first(['id', 'name', 'start_date', 'end_date']) : null;
        $status = ($input['status'] ?? self::ALL) === self::ALL ? null : $input['status'];

        $now = now();
        $documents = $analytics->documents();
        // TA & status dipersempit dulu; sumbu "per tahun mulai" tetap memakai seluruh naskah.
        $narrowed = $period === null && $status === null ? $documents : array_values(array_filter($documents, fn (array $document) => ($period === null || $analytics->inAcademicYear($document, (string) $period->start_date, (string) $period->end_date))
            && ($status === null || $analytics->status($document, $now) === $status)));
        $selected = $analytics->filter($narrowed, $filter);
        $summary = $analytics->summarize($narrowed, $filter, $now, $documents);

        $programNames = $filter['programIds'] === []
            ? 'Semua prodi'
            : DB::table('prodi')->whereIn('id', $filter['programIds'])->orderBy('name')->pluck('name')->implode(', ');
        $filterLines = [
            ['Prodi', $programNames ?: '-'],
            ['Tahun akademik', $period !== null ? 'TA '.$period->name : 'Semua periode'],
            ['Jenis', $filter['type'] ?? self::ALL],
            ['Status', $status !== null ? NaskahAnalyticsService::STATUSES[$status] : self::ALL],
            ['Tahun mulai', $filter['year'] !== null ? (string) $filter['year'] : self::ALL],
            ['Diunduh', $now->format('Y-m-d H:i')],
        ];

        // Kunci TA & status hanya dicatat bila dipakai (bentuk log lama tetap sama).
        $logFilters = [...$filter, ...array_filter(['academicYearId' => $period !== null ? (int) $period->id : null, 'status' => $status], fn ($value) => $value !== null)];
        $this->log($actor, 'EXCEL_NASKAH', $logFilters, count($selected));

        return $this->download(
            $builder->naskah($filterLines, $summary, $selected, fn (array $document) => $analytics->status($document, $now)),
            'analisis-kerjasama-'.$now->format('Ymd-His').'.xlsx',
        );
    }

    public function ami(Request $request, AmiService $ami, ModulCExcelBuilder $builder): StreamedResponse
    {
        $input = $this->validated($request, [
            'tahun_akademik' => ['nullable', 'integer', Rule::exists('academic_years', 'id')],
            'prodi' => ['nullable', 'uuid'],
        ]);
        $actor = $this->actor($request);
        // Capaian AMI hanya untuk Admin (S5-04/US-3.5). Tanpa ?sebagai= = pratinjau admin.
        abort_unless(app(ModulCAccess::class)->canViewCapaian($actor?->id, 'admin'), 403, ModulCAccess::CAPAIAN_MESSAGE);

        $allowed = $this->allowed($actor);
        $requested = isset($input['prodi']) ? [$input['prodi']] : [];
        // Tanpa batas & tanpa pilihan = semua baris, termasuk INSTITUSI.
        $prodiIds = $allowed === null && $requested === [] ? null : app(ProdiScope::class)->narrow($requested, $allowed);
        $academicYearId = isset($input['tahun_akademik']) ? (int) $input['tahun_akademik'] : null;
        $rows = $ami->exportRows($academicYearId, $prodiIds);

        $this->log($actor, 'EXCEL_AMI', ['academicYearId' => $academicYearId, 'prodiIds' => $prodiIds], count($rows));

        return $this->download($builder->ami($rows, $ami->indicators()), 'data-ami-'.now()->format('Ymd-His').'.xlsx');
    }

    /**
     * Laporan format akreditasi Dikti per prodi (S5-05): diunduh, diarsipkan di
     * accreditation_reports, dan dicatat di export_logs (LAPORAN_DIKTI).
     *
     *   GET /modul-c/laporan-dikti?prodi=<uuid>&tahun_akademik=<id>       (Excel)
     *   GET /modul-c/laporan-dikti/pdf?prodi=<uuid>&tahun_akademik=<id>   (PDF)
     * Hanya Admin & Kaprodi (AC US-2.14); Kaprodi hanya prodinya sendiri.
     */
    public function laporanDikti(Request $request, DiktiReportGenerator $generator, ModulCExcelBuilder $builder): StreamedResponse
    {
        [$report, $name] = $this->diktiReport($request, $generator, 'xlsx');

        return $this->download($builder->dikti($report), "{$name}.xlsx");
    }

    public function laporanDiktiPdf(Request $request, DiktiReportGenerator $generator): Response
    {
        [$report, $name] = $this->diktiReport($request, $generator, 'pdf');

        $pdf = new Dompdf(['defaultFont' => 'DejaVu Sans']);
        $pdf->loadHtml(view('modul-c.laporan-dikti-pdf', ['report' => $report])->render(), 'UTF-8');
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$name}.pdf\"",
        ]);
    }

    /**
     * Validasi, cek akses, susun laporan, arsipkan, dan catat log ekspor.
     *
     * @return array{0: array<string, mixed>, 1: string} laporan & nama berkas tanpa ekstensi
     */
    private function diktiReport(Request $request, DiktiReportGenerator $generator, string $format): array
    {
        $input = $this->validated($request, [
            'prodi' => ['required', 'uuid', Rule::exists('prodi', 'id')],
            'tahun_akademik' => ['required', 'integer', Rule::exists('academic_years', 'id')],
        ], [
            'prodi.required' => 'Pilih program studi.',
            'tahun_akademik.required' => 'Pilih tahun akademik.',
        ]);
        $actor = $this->actor($request);
        abort_unless(app(ModulCAccess::class)->canGenerateDikti($actor?->id, 'admin'), 403, ModulCAccess::DIKTI_MESSAGE);

        $allowed = $this->allowed($actor);
        abort_if($allowed !== null && ! in_array($input['prodi'], $allowed, true), 403, 'Anda tidak memiliki akses ke prodi ini.');

        $report = $generator->build($input['prodi'], (int) $input['tahun_akademik']);
        $archiveId = $generator->archive($report, $actor?->id);
        $rowCount = array_sum(array_map(fn ($section) => count($section['rows']), $report['sections']));
        $this->log($actor, 'LAPORAN_DIKTI', [
            'prodiId' => $input['prodi'],
            'academicYearId' => (int) $input['tahun_akademik'],
            'format' => $format,
            'isComplete' => $report['isComplete'],
            'missing' => count($report['missingFields']),
            'reportId' => $archiveId,
        ], $rowCount);

        return [$report, 'laporan-dikti-'.Str::slug(($report['prodi']['kode'] ?: $report['prodi']['name']).' '.$report['academicYear']['name'])];
    }

    public function amiTemplate(AmiService $ami, ModulCExcelBuilder $builder): StreamedResponse
    {
        $prodis = DB::table('prodi')->whereNotNull('kode')->orderBy('name')->get(['kode', 'name']);
        $years = DB::table('academic_years')->orderBy('start_date')->get(['name']);

        return $this->download($builder->amiTemplate($prodis, $years, $ami->indicators()), 'template-impor-ami.xlsx');
    }

    /**
     * @param  array<string, mixed>  $rules
     * @return array<string, mixed>
     */
    private function validated(Request $request, array $rules, array $messages = []): array
    {
        $validator = Validator::make($request->query(), [...$rules, 'sebagai' => ['nullable', 'uuid']], $messages);
        abort_if($validator->fails(), 422, $validator->errors()->first());

        return $validator->validated();
    }

    /**
     * Fase 1: identitas dari ?sebagai=. Tanpa parameter = tidak dibatasi (mode preview).
     *
     * @return object{id: string, role: ?string, prodi_id: ?string}|null
     */
    private function actor(Request $request): ?object
    {
        $id = $request->query('sebagai');
        if (! is_string($id) || ! Str::isUuid($id)) {
            return null;
        }

        $actor = DB::table('users as u')
            ->leftJoin('roles as r', 'r.id', '=', 'u.role_id')
            ->where('u.id', $id)
            ->first(['u.id', 'r.name as role', 'u.prodi_id']);
        abort_if($actor === null, 422, 'Pengguna tidak ditemukan.');

        return $actor;
    }

    /**
     * Batas prodi per peran (ProdiScope): dekan = fakultasnya, kaprodi/dosen = prodinya.
     * Pengguna yang belum terhubung ke prodi/fakultas ditolak.
     *
     * @return list<string>|null
     */
    private function allowed(?object $actor): ?array
    {
        $scope = app(ProdiScope::class);
        $allowed = $scope->allowedProgramIds($actor?->id);
        abort_if($allowed === [], 403, (string) $scope->message($actor?->id));

        return $allowed;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function log(?object $actor, string $type, array $filters, int $rowCount): void
    {
        DB::table('export_logs')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => $actor?->id,
            'export_type' => $type,
            'filters' => json_encode($filters),
            'row_count' => $rowCount,
            'created_at' => now(),
        ]);
    }

    private function download(Spreadsheet $spreadsheet, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
