<?php

namespace App\Livewire\Ksdas\ModulC;

use App\Livewire\Ksdas\RoleScopedLivewire;
use App\Services\ModulC\NaskahAnalyticsService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Halaman Analisis Modul C (US-1.1). Data naskah dari NaskahAnalyticsService (milik BE).
 *
 * Props ke React (resources/js/pages/modul-c/AnalysisPage.jsx):
 *   programs  : [{ id: uuid, name }]   daftar prodi untuk filter Fakultas/Prodi
 *   documents : bentuk NaskahAnalyticsService::documents()
 *   exportUrl : alamat ekspor Excel (route modul-c.ekspor.naskah, S4-04)
 * Bila database belum siap (tabel belum ada atau prodi kosong), hanya role & title
 * yang dikirim sehingga React memakai data mock.
 */
class AnalysisLivewire extends RoleScopedLivewire
{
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

        return [
            ...$props,
            'programs' => $this->programs(),
            'documents' => app(NaskahAnalyticsService::class)->documents(),
            // Alamat relatif agar unduhan selalu ke host yang sama dengan halaman.
            'exportUrl' => route('modul-c.ekspor.naskah', [], false),
        ];
    }

    /**
     * Sementara di sini sampai NaskahAnalyticsService punya daftar prodi (catatan untuk BE).
     * Urutan nama, sama dengan NaskahAnalyticsService dan ModulCExportController.
     *
     * @return list<array{id: string, name: string}>
     */
    private function programs(): array
    {
        return DB::table('prodi')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($row) => ['id' => $row->id, 'name' => $row->name])
            ->all();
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
