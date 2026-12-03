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
        return app(FrontendDataService::class)->importProps($this->jenis);
    }
}
