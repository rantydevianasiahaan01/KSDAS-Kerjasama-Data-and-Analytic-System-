<?php

namespace App\Livewire\Ksdas\ModulC;

use App\Livewire\Ksdas\RoleScopedLivewire;
use App\Services\ModulC\AmiService;
use App\Services\ModulC\AnalysisLink;
use App\Services\ModulC\DashboardAnalyticsService;
use App\Services\ModulC\NaskahAnalyticsService;
use App\Services\ModulC\ProdiScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Throwable;

/**
 * Backend dasbor analitik Beranda (S4-05).
 *
 * Dipasang di Beranda dengan Blade: livewire('ksdas.modul-c.analytics-dashboard-livewire',
 *   ['role' => 'admin', 'title' => 'Beranda', 'actingUserId' => $id]) diawali tanda @.
 *
 * Data awal (props React): options (pilihan filter), filter awal, dashboard.
 * Setiap kali filter/kata kunci berubah, React memanggil:
 *   wire().call('muat', { programIds, type, year, status, scope, category, search })
 * -> { ok: true, filter, dashboard }  atau  { ok: false, message, errors }
 * dashboard.detailUrl dan dashboard.tabs[].detailUrl = "Lihat Detail" ke halaman Analisis.
 *
 * Chart hitungan SPMI/AMI (S5-01, US-3.2): props `ami`; ganti tahun akademik dengan
 *   wire().call('muatAmi', academicYearId)  -> { ok: true, ami }
 * ami.detailUrl dan ami.byProdi[].detailUrl mengarah ke halaman Analisis (drill-down prodi).
 *
 * Batas per peran (ProdiScope): dekan = prodi di fakultasnya, kaprodi/dosen = prodinya
 * (options.lockedProgramIds), admin/wr = semua.
 */
class AnalyticsDashboardLivewire extends RoleScopedLivewire
{
    #[Locked]
    public string $role = 'admin';

    /** Fase 1: user contoh (preview). Saat SSO dipakai, isi dari pengguna login. */
    #[Locked]
    public ?string $actingUserId = null;

    protected function reactPage(): string
    {
        return 'modul-c/analytics-dashboard';
    }

    protected function reactProps(): array
    {
        $props = parent::reactProps();

        try {
            if (! Schema::hasTable('naskah')) {
                return $props;
            }
        } catch (Throwable) {
            return $props;
        }

        $documents = app(NaskahAnalyticsService::class)->documents();
        if ($message = $this->accessError()) {
            return [...$props, 'options' => $this->options($documents), 'filter' => null, 'dashboard' => null, 'ami' => null, 'message' => $message];
        }
        $filter = $this->restrict($this->emptyFilter());

        return [
            ...$props,
            'options' => $this->options($documents),
            'filter' => $filter,
            'dashboard' => $this->build($documents, $filter),
            'ami' => $this->ami(null),
            'message' => null,
        ];
    }

    /**
     * Ganti tahun akademik pada chart AMI.
     *
     * @return array<string, mixed>
     */
    #[Renderless]
    public function muatAmi(mixed $academicYearId = null): array
    {
        if ($message = $this->accessError()) {
            return ['ok' => false, 'message' => $message, 'errors' => []];
        }
        if ($academicYearId !== null && filter_var($academicYearId, FILTER_VALIDATE_INT) === false) {
            return ['ok' => false, 'message' => 'Tahun akademik tidak valid.', 'errors' => ['academicYearId' => 'Tahun akademik tidak valid.']];
        }

        return ['ok' => true, 'ami' => $this->ami($academicYearId !== null ? (int) $academicYearId : null)];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    #[Renderless]
    public function muat(array $input, NaskahAnalyticsService $analytics): array
    {
        if ($message = $this->accessError()) {
            return ['ok' => false, 'message' => $message, 'errors' => []];
        }

        $validator = Validator::make($input, [
            'programIds' => ['nullable', 'array', 'max:50'],
            'programIds.*' => ['uuid'],
            'type' => ['nullable', Rule::in(NaskahAnalyticsService::TYPES)],
            'year' => ['nullable', 'integer', 'between:1900,2100'],
            'status' => ['nullable', Rule::in(array_keys(NaskahAnalyticsService::STATUSES))],
            'scope' => ['nullable', Rule::in(array_keys(NaskahAnalyticsService::SCOPES))],
            'category' => ['nullable', Rule::in(array_keys(DashboardAnalyticsService::CATEGORIES))],
            'search' => ['nullable', 'string', 'max:100'],
        ], [
            'search.max' => 'Kata kunci maksimal 100 karakter.',
        ]);

        if ($validator->fails()) {
            return [
                'ok' => false,
                'message' => 'Filter tidak valid.',
                'errors' => collect($validator->errors()->messages())->map(fn (array $messages) => $messages[0])->all(),
            ];
        }

        $search = is_string($input['search'] ?? null) ? trim($input['search']) : '';
        $filter = $this->restrict([
            'programIds' => array_values(array_unique($input['programIds'] ?? [])),
            'type' => $input['type'] ?? null,
            'year' => isset($input['year']) ? (int) $input['year'] : null,
            'status' => $input['status'] ?? null,
            'scope' => $input['scope'] ?? null,
            'category' => $input['category'] ?? null,
            'search' => $search === '' ? null : $search,
        ]);

        return ['ok' => true, 'filter' => $filter, 'dashboard' => $this->build($analytics->documents(), $filter)];
    }

    /**
     * @param  list<array<string, mixed>>  $documents
     * @param  array<string, mixed>  $filter
     * @return array<string, mixed>
     */
    private function build(array $documents, array $filter): array
    {
        $names = DB::table('prodi')->whereIn('id', $filter['programIds'])->pluck('name', 'id')->all();
        $dashboard = app(DashboardAnalyticsService::class)->dashboard($documents, $filter, now(), $names);
        $link = app(AnalysisLink::class);

        $dashboard['detailUrl'] = $link->url($this->role, $filter['programIds'], $this->actingUserId);
        foreach ($dashboard['tabs'] as $index => $tab) {
            $dashboard['tabs'][$index]['detailUrl'] = $link->url($this->role, [$tab['programId']], $this->actingUserId);
        }

        return $dashboard;
    }

    /**
     * Chart AMI sesuai batas peran, lengkap dengan alamat drill-down ke Analisis.
     *
     * @return array<string, mixed>
     */
    private function ami(?int $academicYearId): array
    {
        $allowed = $this->allowed();
        $chart = app(AmiService::class)->chart($allowed, $academicYearId);
        $link = app(AnalysisLink::class);

        $chart['detailUrl'] = $link->url($this->role, $allowed !== null && count($allowed) === 1 ? $allowed : [], $this->actingUserId);
        foreach ($chart['byProdi'] as $index => $prodi) {
            $chart['byProdi'][$index]['detailUrl'] = $link->url($this->role, [$prodi['prodiId']], $this->actingUserId);
        }

        return $chart;
    }

    /**
     * @param  list<array<string, mixed>>  $documents
     * @return array<string, mixed>
     */
    private function options(array $documents): array
    {
        $years = array_map(fn ($document) => (int) substr($document['startDate'], 0, 4), $documents);
        $label = fn (array $labels) => array_map(fn ($id, $text) => ['id' => $id, 'label' => $text], array_keys($labels), $labels);

        $allowed = $this->allowed();

        return [
            'programs' => app(NaskahAnalyticsService::class)->programs($allowed),
            'types' => NaskahAnalyticsService::TYPES,
            'years' => $years === [] ? [] : range(max($years), min($years)),
            'statuses' => $label(NaskahAnalyticsService::STATUSES),
            'scopes' => $label(NaskahAnalyticsService::SCOPES),
            'categories' => $label(DashboardAnalyticsService::CATEGORIES),
            // Hanya satu prodi yang dikunci (kaprodi/dosen); dekan bebas memilih di fakultasnya.
            'lockedProgramIds' => $allowed !== null && count($allowed) === 1 ? $allowed : [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyFilter(): array
    {
        return ['programIds' => [], 'type' => null, 'year' => null, 'status' => null, 'scope' => null, 'category' => null, 'search' => null];
    }

    /**
     * Pilihan prodi dipersempit ke batas peran, apa pun yang dikirim browser.
     *
     * @param  array<string, mixed>  $filter
     * @return array<string, mixed>
     */
    private function restrict(array $filter): array
    {
        $filter['programIds'] = app(ProdiScope::class)->narrow($filter['programIds'], $this->allowed());

        return $filter;
    }

    /** Pengguna yang belum terhubung ke prodi/fakultas tidak boleh melihat data. */
    private function accessError(): ?string
    {
        return app(ProdiScope::class)->message($this->actingUserId);
    }

    /**
     * @return list<string>|null lihat ProdiScope
     */
    private function allowed(): ?array
    {
        return app(ProdiScope::class)->allowedProgramIds($this->actingUserId);
    }
}
