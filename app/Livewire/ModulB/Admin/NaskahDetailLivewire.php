<?php

namespace App\Livewire\ModulB\Admin;

use App\Livewire\ReactPageLivewire;
use App\Services\ModulB\FrontendDataService;

/**
 * Modul B — Detail naskah Admin (/admin/{mou,pks,ia}/{id}), terhubung ke PostgreSQL.
 */
class NaskahDetailLivewire extends ReactPageLivewire
{
    public string $jenis = 'mou';

    public string $naskahId = '';

    protected function reactPage(): string
    {
        return "modul-b/admin/{$this->jenis}-detail";
    }

    protected function reactProps(): array
    {
        return app(FrontendDataService::class)->detailProps($this->jenis, $this->naskahId);
    }
}
