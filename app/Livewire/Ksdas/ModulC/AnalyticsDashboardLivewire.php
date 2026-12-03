<?php

namespace App\Livewire\Ksdas\ModulC;

use App\Livewire\Ksdas\RoleScopedLivewire;
use App\Services\ModulC\DashboardAnalyticsService;
use App\Services\ModulC\NaskahAnalyticsService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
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
 *
 * Kaprodi otomatis dibatasi ke prodinya sendiri (options.lockedProgramIds).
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
            return [...$props, 'options' => $this->options($documents), 'filter' => null, 'dashboard' => null, 'message' => $message];
        }
        $filter = $this->restrict($this->emptyFilter());

        return [
            ...$props,
            'options' => $this->options($documents),
            'filter' => $filter,
            'dashboard' => $this->build($documents, $filter),
            'message' => null,
        ];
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

        return app(DashboardAnalyticsService::class)->dashboard($documents, $filter, now(), $names);
    }

    /**
     * @param  list<array<string, mixed>>  $documents
     * @return array<string, mixed>
     */
    private function options(array $documents): array
    {
        $years = array_map(fn ($document) => (int) substr($document['startDate'], 0, 4), $documents);
        $label = fn (array $labels) => array_map(fn ($id, $text) => ['id' => $id, 'label' => $text], array_keys($labels), $labels);

        return [
            'programs' => DB::table('prodi')->where('is_active', true)->orderBy('name')->get(['id', 'kode', 'name'])->all(),
            'types' => NaskahAnalyticsService::TYPES,
            'years' => $years === [] ? [] : range(max($years), min($years)),
            'statuses' => $label(NaskahAnalyticsService::STATUSES),
            'scopes' => $label(NaskahAnalyticsService::SCOPES),
            'categories' => $label(DashboardAnalyticsService::CATEGORIES),
            'lockedProgramIds' => ($own = $this->ownProdi()) !== null ? [$own] : [],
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
     * Kaprodi hanya melihat prodinya sendiri, apa pun yang dikirim browser.
     *
     * @param  array<string, mixed>  $filter
     * @return array<string, mixed>
     */
    private function restrict(array $filter): array
    {
        if ($own = $this->ownProdi()) {
            $filter['programIds'] = [$own];
        }

        return $filter;
    }

    private function ownProdi(): ?string
    {
        $user = $this->actingUser();

        return $user !== null && $user->role === 'kaprodi' ? $user->prodi_id : null;
    }

    /** Kaprodi yang belum terhubung ke prodi tidak boleh melihat data semua prodi. */
    private function accessError(): ?string
    {
        $user = $this->actingUser();

        return $user !== null && $user->role === 'kaprodi' && $user->prodi_id === null
            ? 'Akun kaprodi belum terhubung ke prodi.'
            : null;
    }

    private function actingUser(): ?object
    {
        if (! is_string($this->actingUserId) || ! Str::isUuid($this->actingUserId)) {
            return null;
        }

        return DB::table('users as u')
            ->leftJoin('roles as r', 'r.id', '=', 'u.role_id')
            ->where('u.id', $this->actingUserId)
            ->first(['r.name as role', 'u.prodi_id']);
    }
}
