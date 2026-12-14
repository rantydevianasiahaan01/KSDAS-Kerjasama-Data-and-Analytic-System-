<?php

namespace App\Livewire\Ksdas\ModulC;

use App\Livewire\Ksdas\RoleScopedLivewire;
use App\Services\ModulC\AcademicYearService;
use App\Services\ModulC\AnalysisReportService;
use App\Services\ModulC\ModulCAccess;
use App\Services\ModulC\NaskahAnalyticsService;
use App\Services\ModulC\ProdiScope;
use App\Services\ModuleADashboardService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Throwable;

/**
 * Halaman Analisis Modul C (US-1.1). Data naskah dari NaskahAnalyticsService (milik BE).
 *
 * Props ke React (resources/js/pages/modul-c/AnalysisPage.jsx):
 *   programs          : [{ id: uuid, kode, name }]  daftar prodi untuk filter Fakultas/Prodi
 *   documents         : bentuk NaskahAnalyticsService::documents(); dihapus di H3 tahap 3 setelah React memakai muat()
 *   typeOptions       : pilihan filter Jenis (jenis yang ada di naskah yang boleh dilihat + MoU/PKS/IA), tanpa "Semua"
 *   defaultProgramIds : prodi yang langsung tercentang: drill-down dari Beranda (?prodi[]=),
 *                       atau prodi sendiri untuk kaprodi/dosen
 *   lockedProgramIds  : prodi yang tidak boleh dilepas (kaprodi/dosen: prodinya sendiri) (S5-01)
 *   exportUrl         : alamat ekspor Excel (route modul-c.ekspor.naskah, S4-04)
 *   academicYears     : [{ id, name, startDate, endDate }] tahun akademik untuk filter TA (S4-05)
 *   defaultAcademicYearId : TA berjalan (desain KSDAS: filter TA bawaan = TA berjalan); null bila belum ada TA
 *   partnerMap        : { tileUrl, attribution, markers[] } peta sebaran mitra, SAMA dengan Beranda: pin dari
 *                       ModuleADashboardService::partnerMap() (Modul A, hanya dipanggil), dibatasi ke mitra dari
 *                       naskah yang boleh dilihat pengguna. Angka per pin dihitung ulang di React sesuai filter.
 *   canGenerateDikti  : boleh membuat Laporan Dikti (ModulCAccess: Admin & Kaprodi, AC US-2.14); false = tombol
 *                       "Buat Laporan Dikti" nonaktif dengan alasan (S5-05)
 *   message           : pesan bila pengguna tidak boleh melihat data, selain itu null
 *
 * Aksi (H3 tahap 1, angka dihitung di server):
 *   wire().call('muat', { programIds, type, academicYearId, status })
 *   -> { ok: true, filter, summary, topPartners, crossProgram, contribution, mapCounts, results }  (AnalysisReportService)
 *   wire().call('muatRincian', filter, page) -> { ok: true, results }   halaman lain tabel rincian (H10)
 *      results: { items: [{ id, type, number, title, partner, status, startDate, endDate, programNames }], total, page, perPage, lastPage }
 *   -> { ok: false, message, errors }  filter tidak valid atau pengguna tidak boleh melihat data
 *
 * Batas per peran dari ProdiScope: dekan = prodi di fakultasnya, kaprodi/dosen = prodinya.
 * Prodi & naskah di luar batas tidak dikirim ke browser.
 * Bila database belum siap (tabel belum ada atau prodi kosong), hanya role & title
 * yang dikirim sehingga React memakai data mock.
 */
class AnalysisLivewire extends RoleScopedLivewire
{
    /** Dikunci agar peran tidak bisa diganti dari browser. */
    #[Locked]
    public string $role = 'admin';

    /** Pengguna login (halaman user); null di halaman admin = tidak dibatasi. */
    #[Locked]
    public ?string $actingUserId = null;

    /**
     * Prodi drill-down dari "Lihat Detail" di Beranda (?prodi[]=). Tetap disaring ProdiScope.
     *
     * @var list<string>
     */
    #[Locked]
    public array $requestedProgramIds = [];

    protected function reactPage(): string
    {
        return 'modul-c/analysis';
    }

    protected function reactProps(): array
    {
        $props = parent::reactProps();

        if (! $this->databaseReady()) {
            return $props;
        }

        $analytics = app(NaskahAnalyticsService::class);
        $scope = app(ProdiScope::class);
        $allowed = $scope->allowedProgramIds($this->actingUserId);
        $documents = $this->visibleDocuments();

        $locked = $allowed !== null && count($allowed) === 1 ? $allowed : [];
        $selected = $this->requestedProgramIds !== [] && $allowed !== []
            ? $scope->narrow($this->requestedProgramIds, $allowed)
            : $locked;
        $programs = $analytics->programs($allowed);

        return [
            ...$props,
            'programs' => $programs,
            'documents' => $documents,
            'typeOptions' => $analytics->typeOptions($documents),
            // Prodi drill-down yang tidak ada (atau tidak aktif) diabaikan.
            'defaultProgramIds' => array_values(array_intersect($selected, array_column($programs, 'id'))),
            'lockedProgramIds' => $locked,
            // Alamat relatif agar unduhan selalu ke host yang sama dengan halaman.
            'exportUrl' => route('modul-c.ekspor.naskah', [], false),
            ...$this->academicYearProps(),
            'partnerMap' => $this->partnerMap($documents),
            'canGenerateDikti' => app(ModulCAccess::class)->canGenerateDikti($this->actingUserId, $this->role),
            'message' => $scope->message($this->actingUserId),
        ];
    }

    /**
     * Hasil Generate sesuai filter. `filter` yang dikembalikan sudah dibatasi ProdiScope, apa pun yang dikirim browser.
     *
     * @return array<string, mixed>
     */
    #[Renderless]
    public function muat(mixed $filter, AnalysisReportService $report): array
    {
        $checked = $this->checkFilter($filter);
        if (! $checked['ok']) {
            return $checked;
        }

        return [...$checked, ...$report->build($this->visibleDocuments(), $checked['filter'], now())];
    }

    /**
     * Pindah halaman tabel rincian (H10). `filter` = filter dari hasil muat() terakhir.
     *
     * @return array<string, mixed>
     */
    #[Renderless]
    public function muatRincian(mixed $filter, mixed $page, AnalysisReportService $report): array
    {
        $checked = $this->checkFilter($filter);
        if (! $checked['ok']) {
            return $checked;
        }
        $number = filter_var($page, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($number === false) {
            return ['ok' => false, 'message' => 'Halaman tidak valid.', 'errors' => ['page' => 'Halaman tidak valid.']];
        }

        return ['ok' => true, 'results' => $report->results($this->visibleDocuments(), $checked['filter'], $number, now())];
    }

    /**
     * Cek akses dan validasi filter dari browser, lalu batasi prodinya dengan ProdiScope.
     *
     * @return array{ok: true, filter: array{programIds: list<string>, type: ?string, academicYearId: ?int, status: ?string}}|array{ok: false, message: string, errors: array<string, string>}
     */
    private function checkFilter(mixed $filter): array
    {
        if (! $this->databaseReady()) {
            return ['ok' => false, 'message' => 'Data naskah belum tersedia.', 'errors' => []];
        }

        $scope = app(ProdiScope::class);
        if ($message = $scope->message($this->actingUserId)) {
            return ['ok' => false, 'message' => $message, 'errors' => []];
        }

        if (! is_array($filter)) {
            return ['ok' => false, 'message' => 'Filter tidak valid.', 'errors' => []];
        }
        $validator = Validator::make($filter, [
            'programIds' => ['nullable', 'array', 'max:100'],
            'programIds.*' => ['uuid'],
            'type' => ['nullable', 'string', Rule::in(NaskahAnalyticsService::TYPES)],
            'academicYearId' => ['nullable', 'integer', Rule::in($this->academicYearIds())],
            'status' => ['nullable', 'string', Rule::in(array_keys(NaskahAnalyticsService::STATUSES))],
        ]);
        if ($validator->fails()) {
            return [
                'ok' => false,
                'message' => 'Filter tidak valid.',
                'errors' => collect($validator->errors()->messages())->map(fn (array $messages) => $messages[0])->all(),
            ];
        }

        $input = $validator->validated();

        return ['ok' => true, 'filter' => [
            'programIds' => $scope->narrow(array_values($input['programIds'] ?? []), $scope->allowedProgramIds($this->actingUserId)),
            'type' => $input['type'] ?? null,
            'academicYearId' => isset($input['academicYearId']) ? (int) $input['academicYearId'] : null,
            'status' => $input['status'] ?? null,
        ]];
    }

    /**
     * Naskah yang boleh dilihat pengguna; naskah lain tidak pernah keluar dari server.
     *
     * @return list<array<string, mixed>>
     */
    private function visibleDocuments(): array
    {
        $allowed = app(ProdiScope::class)->allowedProgramIds($this->actingUserId);
        if ($allowed === []) {
            return [];
        }
        $analytics = app(NaskahAnalyticsService::class);
        $documents = $analytics->documents();

        return $allowed === null ? $documents : $analytics->filter($documents, ['programIds' => $allowed, 'type' => null, 'year' => null]);
    }

    /**
     * @return list<int>
     */
    private function academicYearIds(): array
    {
        return Schema::hasTable('academic_years') ? DB::table('academic_years')->pluck('id')->map(fn ($id) => (int) $id)->all() : [];
    }

    /**
     * Peta sebaran mitra dengan aturan Beranda (Modul A): mitra aktif, koordinat mitra atau titik tengah provinsinya.
     * Hanya pin mitra dari naskah yang boleh dilihat (kaprodi tidak menerima mitra prodi lain); pin provinsi lama
     * Modul A (tabel partnerships, id "prov-…") tidak terkait naskah sehingga tidak ikut.
     *
     * @param  list<array<string, mixed>>  $documents
     * @return array{tileUrl: string, attribution: string, markers: list<array<string, mixed>>}
     */
    private function partnerMap(array $documents): array
    {
        $partnerIds = [];
        foreach ($documents as $document) {
            if ($document['partnerId'] !== null) {
                $partnerIds[$document['partnerId']] = true;
            }
        }

        $map = app(ModuleADashboardService::class)->partnerMap();
        $map['markers'] = array_values(array_filter(
            $map['markers'] ?? [],
            fn (array $marker) => is_numeric($marker['id'] ?? null) && isset($partnerIds[(int) $marker['id']]),
        ));

        return $map;
    }

    /**
     * Daftar TA + TA berjalan (pola sama dengan DiktiReportLivewire). Tabel belum ada = filter TA hanya "Semua periode".
     *
     * @return array{academicYears: list<array<string, mixed>>, defaultAcademicYearId: ?int}
     */
    private function academicYearProps(): array
    {
        if (! Schema::hasTable('academic_years')) {
            return ['academicYears' => [], 'defaultAcademicYearId' => null];
        }

        return [
            'academicYears' => DB::table('academic_years')->orderBy('start_date')->get(['id', 'name', 'start_date', 'end_date'])
                ->map(fn ($year) => ['id' => (int) $year->id, 'name' => $year->name, 'startDate' => substr((string) $year->start_date, 0, 10), 'endDate' => substr((string) $year->end_date, 0, 10)])
                ->all(),
            'defaultAcademicYearId' => app(AcademicYearService::class)->currentId(),
        ];
    }

    private function databaseReady(): bool
    {
        try {
            return Schema::hasTable('prodi') && Schema::hasTable('naskah') && DB::table('prodi')->exists();
        } catch (Throwable) {
            return false;
        }
    }
}
