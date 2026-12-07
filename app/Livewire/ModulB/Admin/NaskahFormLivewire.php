<?php

namespace App\Livewire\ModulB\Admin;

use App\Livewire\ReactPageLivewire;
use App\Services\ModulB\FrontendDataService;

/**
 * Modul B — Catat / Lanjutkan Draf naskah (/admin/{mou,pks,ia}/catat), terhubung ke PostgreSQL.
 */
class NaskahFormLivewire extends ReactPageLivewire
{
    public string $jenis = 'mou';

    public string $naskahId = '';

    protected function reactPage(): string
    {
        return "modul-b/admin/{$this->jenis}-form";
    }

    protected function reactProps(): array
    {
        return app(FrontendDataService::class)->formProps($this->jenis, $this->naskahId);
    }
}
