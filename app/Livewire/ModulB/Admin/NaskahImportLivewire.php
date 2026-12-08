<?php

namespace App\Livewire\ModulB\Admin;

use App\Livewire\ReactPageLivewire;
use App\Services\ModulB\FrontendDataService;

/**
 * Modul B — Impor Excel/CSV naskah (/admin/{mou,pks,ia}/impor), terhubung ke PostgreSQL.
 */
class NaskahImportLivewire extends ReactPageLivewire
{
    public string $jenis = 'mou';

    protected function reactPage(): string
    {
        return "modul-b/admin/{$this->jenis}-import";
    }

    protected function reactProps(): array
    {
        // Bawaan: data mock frontend (Fase 1). MODUL_B_USE_API=true untuk data PostgreSQL.
        if (! config('modul-b.use_api')) {
            return ['type' => $this->jenis];
        }

        return app(FrontendDataService::class)->importProps($this->jenis);
    }
}
