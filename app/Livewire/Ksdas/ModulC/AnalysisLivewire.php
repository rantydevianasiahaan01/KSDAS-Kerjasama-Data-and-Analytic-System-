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
 *   defaultProgramIds : prodi yang otomatis tercentang (kaprodi: prodinya sendiri)
 *   exportUrl         : alamat ekspor Excel (route modul-c.ekspor.naskah, S4-04)
 *   message           : pesan bila pengguna tidak boleh melihat data, selain itu null
 * Kaprodi hanya menerima prodi & naskah prodinya sendiri (ProdiScope).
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
        $allowed = app(ProdiScope::class)->allowedProgramIds($this->actingUserId);
        $documents = $analytics->documents();
        if ($allowed !== null) {
            // Naskah lain tidak dikirim ke browser sama sekali.
            $documents = $allowed === [] ? [] : $analytics->filter($documents, ['programIds' => $allowed, 'type' => null, 'year' => null]);
        }

        return [
            ...$props,
            'programs' => $analytics->programs($allowed),
            'documents' => $documents,
            'defaultProgramIds' => $allowed ?? [],
            // Alamat relatif agar unduhan selalu ke host yang sama dengan halaman.
            'exportUrl' => route('modul-c.ekspor.naskah', [], false),
            'message' => $allowed === [] ? ProdiScope::NO_PRODI_MESSAGE : null,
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
