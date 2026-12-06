<?php

namespace App\Livewire\Ksdas\ModulC;

use App\Livewire\Ksdas\RoleScopedLivewire;
use App\Services\ModulC\NaskahAnalyticsService;
use App\Services\ModulC\ProdiScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Locked;
use Throwable;

/**
 * Halaman Analisis Modul C (US-1.1). Data naskah dari NaskahAnalyticsService (milik BE).
 *
 * Props ke React (resources/js/pages/modul-c/AnalysisPage.jsx):
 *   programs          : [{ id: uuid, kode, name }]  daftar prodi untuk filter Fakultas/Prodi
 *   documents         : bentuk NaskahAnalyticsService::documents()
 *   defaultProgramIds : prodi yang langsung tercentang: drill-down dari Beranda (?prodi[]=),
 *                       atau prodi sendiri untuk kaprodi/dosen
 *   lockedProgramIds  : prodi yang tidak boleh dilepas (kaprodi/dosen: prodinya sendiri) (S5-01)
 *   exportUrl         : alamat ekspor Excel (route modul-c.ekspor.naskah, S4-04)
 *   message           : pesan bila pengguna tidak boleh melihat data, selain itu null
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

    /** Fase 1: user contoh dari ?sebagai= (preview). Saat SSO dipakai, isi dari pengguna login. */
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
        $documents = $analytics->documents();
        if ($allowed !== null) {
            // Naskah lain tidak dikirim ke browser sama sekali.
            $documents = $allowed === [] ? [] : $analytics->filter($documents, ['programIds' => $allowed, 'type' => null, 'year' => null]);
        }

        $locked = $allowed !== null && count($allowed) === 1 ? $allowed : [];
        $selected = $this->requestedProgramIds !== [] && $allowed !== []
            ? $scope->narrow($this->requestedProgramIds, $allowed)
            : $locked;
        $programs = $analytics->programs($allowed);

        return [
            ...$props,
            'programs' => $programs,
            'documents' => $documents,
            // Prodi drill-down yang tidak ada (atau tidak aktif) diabaikan.
            'defaultProgramIds' => array_values(array_intersect($selected, array_column($programs, 'id'))),
            'lockedProgramIds' => $locked,
            // Alamat relatif agar unduhan selalu ke host yang sama dengan halaman.
            'exportUrl' => route('modul-c.ekspor.naskah', [], false),
            'message' => $scope->message($this->actingUserId),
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
