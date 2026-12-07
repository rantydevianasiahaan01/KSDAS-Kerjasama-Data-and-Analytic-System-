<?php

namespace App\Livewire\ModulB\Admin;

use App\Livewire\ReactPageLivewire;
use App\Services\ModulB\FrontendDataService;

/**
 * Modul B — Daftar naskah Admin (/admin/{mou,pks,ia}), terhubung ke PostgreSQL.
 */
class NaskahListLivewire extends ReactPageLivewire
{
    public string $jenis = 'mou';

    protected function reactPage(): string
    {
        return "modul-b/admin/{$this->jenis}";
    }

    protected function reactProps(): array
    {
        return app(FrontendDataService::class)->listProps($this->jenis);
    }
}
