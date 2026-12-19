<?php

namespace App\Http\Controllers\ModulC;

use App\Http\Controllers\Controller;
use App\Services\ModulC\AmiService;
use App\Services\ModulC\DiktiReportGenerator;
use App\Services\ModulC\LoginUser;
use App\Services\ModulC\ModulCAccess;
use App\Services\ModulC\ModulCExcelBuilder;
use App\Services\ModulC\NaskahAnalyticsService;
use App\Services\ModulC\ProdiScope;
use Closure;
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
 *   GET /modul-c/ekspor/naskah?prodi[]=<uuid>&jenis=PKS&tahun=2025&tahun_akademik=<id>&status=active&cari=<teks>&id=12,15
 *   POST /modul-c/ekspor/naskah   body { jenis, id: "12,15,..." }   (tombol Ekspor di daftar MoU/PKS/IA, N26)
 *   GET /modul-c/ekspor/ami?tahun_akademik=<id>&prodi=<uuid>
 *   GET /modul-c/ami/template
 *   GET /modul-c/laporan-dikti?prodi=<uuid>&tahun_akademik=<id>   (S5-05)
 *
 * Parameter kosong atau "Semua" = tanpa filter. Semua rute wajib login (grup check.auth);
 * identitas dari pengguna login (LoginUser). Keputusan PM 14/12 (N14, N22):
 *   - ekspor naskah dengan `id=` (tombol di daftar MoU/PKS/IA) mengikuti daftar: semua pengguna login, Draft tidak ikut,
 *     tidak dipersempit ProdiScope;
 *   - ekspor naskah tanpa `id=` (halaman Analisis), capaian AMI, dan Laporan Dikti dibatasi ProdiScope/ModulCAccess
 *     (admin & pejabat semua, dekan fakultasnya, kaprodi prodinya, peran lain ditolak).
 */
class ModulCExportController extends Controller
{
    private const ALL = 'Semua';

    /** Ekspor dari daftar MoU/PKS/IA (`id=`): daftar terbuka untuk semua pengguna login, hanya Draft yang tidak ikut (N14). */
    private const LIST_NOTE = 'Naskah Draft tidak disertakan.';

    /** Pencarian tanpa `id=` tetap dibatasi hak akses prodi. */
    private const SCOPED_NOTE = 'Naskah Draft dan naskah di luar hak akses Anda tidak disertakan.';

    /**
     * GET dari halaman Analisis (filter di alamat). Tombol Ekspor di daftar MoU/PKS/IA memakai POST dengan `id` di body (audit N26):
     * daftar ribuan naskah membuat alamat GET melebihi batas reverse proxy (nginx bawaan ±8 KB, galat 414).
     */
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
            // Kotak pencarian daftar MoU/PKS/IA (N14).
            'cari' => ['nullable', 'string', 'max:100'],
            // Naskah yang sedang tampil di daftar MoU/PKS/IA (items[].dbId, dipisah koma), agar semua filter daftar ikut (N14).
            // GET: maks. 6.000 karakter (±1.200 naskah ber-id 4 digit) agar alamat tetap di bawah batas proxy.
            // POST: maks. 100.000 karakter, cukup untuk 10.000 naskah walau id-nya 9 digit.
            // Format diperiksa tanpa regex: pola berulang kehabisan stack PCRE JIT di sekitar 4.900 id (audit N26).
            'id' => ['nullable', 'string', 'max:'.($request->isMethod('GET') ? 6000 : 100000), function (string $attribute, mixed $value, Closure $fail) {
                if (! self::isIdList($value)) {
                    $fail('Format id naskah tidak valid: angka 1-9 digit dipisah koma.');
                }
            }],
        ]);
        $actor = LoginUser::from($request);
        abort_if($actor->isDeactivated(), 403, ProdiScope::INACTIVE_MESSAGE);

        // `id=` kosong berarti daftar di layar kosong, bukan tanpa filter.
        $ids = array_key_exists('id', $this->input($request)) ? array_values(array_unique(array_map('intval', array_filter(explode(',', $input['id'] ?? ''), static fn (string $value): bool => $value !== '')))) : null;
        // Dari daftar MoU/PKS/IA (`id=`): tidak dipersempit ProdiScope. Dari Analisis: dibatasi prodi; peran tanpa prodi ditolak (403).
        $requested = array_values(array_unique($input['prodi'] ?? []));

        $filter = [
            'programIds' => $ids !== null ? $requested : app(ProdiScope::class)->narrow($requested, $this->allowed($actor)),
            'type' => ($input['jenis'] ?? self::ALL) === self::ALL ? null : $input['jenis'],
            'year' => ($input['tahun'] ?? self::ALL) === self::ALL ? null : (int) $input['tahun'],
        ];
        $period = isset($input['tahun_akademik']) ? DB::table('academic_years')->where('id', $input['tahun_akademik'])->first(['id', 'name']) : null;
        $status = ($input['status'] ?? self::ALL) === self::ALL ? null : $input['status'];

        $search = trim($input['cari'] ?? '');

        $now = now();
        $documents = $analytics->documents();
        // TA & status dipersempit dulu (fungsi yang sama dengan layar Analisis); sumbu "per tahun mulai" tetap memakai seluruh naskah.
        $narrowed = $analytics->narrow($documents, $period !== null ? (int) $period->id : null, $status, $now);
        $narrowed = $analytics->search($narrowed, $search);
        if ($ids !== null) {
            $shown = array_flip($ids);
            $narrowed = array_values(array_filter($narrowed, fn (array $document) => isset($shown[$document['id']])));
        }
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
            ...($search !== '' ? [['Pencarian', $search]] : []),
            ...($ids !== null ? [['Filter daftar', count($selected).' dari '.count($ids).' naskah yang tampil di daftar']] : []),
            ...($ids !== null ? [['Catatan', self::LIST_NOTE]] : ($search !== '' ? [['Catatan', self::SCOPED_NOTE]] : [])),
            ['Diunduh', $now->format('Y-m-d H:i')],
        ];

        // Kunci TA, status, pencarian & ID hanya dicatat bila dipakai (bentuk log lama tetap sama).
        $logFilters = [...$filter, ...array_filter(['academicYearId' => $period !== null ? (int) $period->id : null, 'status' => $status, 'search' => $search !== '' ? $search : null, 'documentIds' => $ids], fn ($value) => $value !== null)];
        $this->log($actor, 'EXCEL_NASKAH', $logFilters, count($selected));

        return $this->download(
            $builder->naskah($filterLines, $summary, $selected, fn (array $document) => $analytics->status($document, $now)),
            'analisis-kerjasama-'.$now->format('Ymd-His').'.xlsx',
        );
    }

    public function ami(Request $request, AmiService $ami, ModulCExcelBuilder $builder): StreamedResponse
    {
        $actor = LoginUser::from($request);
        // Capaian AMI untuk peran ModulCAccess::CAPAIAN_ROLES (keputusan PM 14/12), ditentukan dari pengguna login; baris dibatasi ProdiScope.
        // Peran diperiksa sebelum validasi agar penolakan selalu 403 dan tercatat.
        if (! app(ModulCAccess::class)->canViewCapaian($actor->scopeUserId(), $actor->routeRole())) {
            app(ModulCAccess::class)->recordDenied($actor->scopeUserId(), 'ami_results', 'ekspor', $request->query('prodi'));
            abort(403, ModulCAccess::CAPAIAN_MESSAGE);
        }
        $input = $this->validated($request, [
            'tahun_akademik' => ['nullable', 'integer', Rule::exists('academic_years', 'id')],
            'prodi' => ['nullable', 'uuid'],
        ]);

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

        $bytes = $pdf->output();
        $sha256 = hash('sha256', $bytes);

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$name}.pdf\"",
            'X-Content-SHA256' => $sha256,
            'X-Integrity-Algorithm' => 'SHA-256',
        ]);
    }

    /**
     * Validasi, cek akses, susun laporan, arsipkan, dan catat log ekspor.
     *
     * @return array{0: array<string, mixed>, 1: string} laporan & nama berkas tanpa ekstensi
     */
    private function diktiReport(Request $request, DiktiReportGenerator $generator, string $format): array
    {
        $actor = LoginUser::from($request);
        if (! app(ModulCAccess::class)->canGenerateDikti($actor->scopeUserId(), $actor->routeRole())) {
            app(ModulCAccess::class)->recordDenied($actor->scopeUserId(), 'accreditation_reports', "unduh {$format}", $request->query('prodi'));
            abort(403, ModulCAccess::DIKTI_MESSAGE);
        }
        $input = $this->validated($request, [
            'prodi' => ['required', 'uuid', Rule::exists('prodi', 'id')],
            'tahun_akademik' => ['required', 'integer', Rule::exists('academic_years', 'id')],
        ], [
            'prodi.required' => 'Pilih program studi.',
            'tahun_akademik.required' => 'Pilih tahun akademik.',
        ]);

        $allowed = $this->allowed($actor);
        abort_if($allowed !== null && ! in_array($input['prodi'], $allowed, true), 403, 'Anda tidak memiliki akses ke prodi ini.');

        $report = $generator->build($input['prodi'], (int) $input['tahun_akademik']);
        $archiveId = $generator->archive($report, $actor->usersId());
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
        $validator = Validator::make($this->input($request), $rules, $messages);
        abort_if($validator->fails(), 422, $validator->errors()->first());

        return $validator->validated();
    }

    /**
     * Batas prodi per peran (ProdiScope): dekan = fakultasnya, kaprodi = prodinya.
     * Pengguna yang belum terhubung ke prodi/fakultas ditolak.
     *
     * @return list<string>|null
     */
    private function allowed(LoginUser $actor): ?array
    {
        $scope = app(ProdiScope::class);
        $allowed = $scope->allowedProgramIds($actor->scopeUserId());
        abort_if($allowed === [], 403, (string) $scope->message($actor->scopeUserId()));

        return $allowed;
    }

    /** "12,15,1003": tiap bagian 1-9 digit, dipisah koma, tanpa spasi. */
    private static function isIdList(mixed $value): bool
    {
        if (! is_string($value) || $value === '') {
            return false;
        }
        foreach (explode(',', $value) as $part) {
            if (strlen($part) > 9 || ! ctype_digit($part)) {
                return false;
            }
        }

        return true;
    }

    /**
     * GET: hanya query string. POST (ekspor daftar, N26): query string + body JSON/form.
     *
     * @return array<string, mixed>
     */
    private function input(Request $request): array
    {
        return $request->isMethod('GET') ? $request->query() : $request->input();
    }

    /**
     * user_id hanya bisa diisi akun yang ada di tabel users (FK). Master admin dan akun demo tidak ada di sana,
     * jadi identitas loginnya disimpan di filters.login agar ekspor tetap bisa ditelusuri (audit M9).
     *
     * @param  array<string, mixed>  $filters
     */
    private function log(LoginUser $actor, string $type, array $filters, int $rowCount): void
    {
        $userId = $actor->usersId();
        if ($userId === null) {
            $filters['login'] = ['id' => $actor->id, 'name' => $actor->name];
        }

        DB::table('export_logs')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => $userId,
            'export_type' => $type,
            'filters' => json_encode($filters),
            'row_count' => $rowCount,
            'created_at' => now(),
        ]);
    }

    private function download(Spreadsheet $spreadsheet, string $filename): StreamedResponse
    {
        $stream = fopen('php://temp', 'r+b');
        try {
            (new Xlsx($spreadsheet))->save($stream);
            rewind($stream);
            $bytes = (string) stream_get_contents($stream);
        } finally {
            fclose($stream);
            $spreadsheet->disconnectWorksheets();
        }

        $sha256 = hash('sha256', $bytes);

        return response()->streamDownload(function () use ($bytes) {
            echo $bytes;
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'X-Content-SHA256' => $sha256,
            'X-Integrity-Algorithm' => 'SHA-256',
        ]);
    }
}
