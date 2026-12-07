<?php

namespace App\Livewire\ModulB\User;

use App\Livewire\ReactPageLivewire;
use App\Services\ModulB\FrontendDataService;

/**
 * Modul B — Daftar naskah User (/{mou,pks,ia}?peran=…), terhubung ke PostgreSQL.
 */
class NaskahUserLivewire extends ReactPageLivewire
{
    public string $jenis = 'mou';

    public string $peran = 'dekan';

    protected function reactPage(): string
    {
        return "modul-b/user/{$this->jenis}";
    }

    protected function reactProps(): array
    {
        return app(FrontendDataService::class)->userListProps($this->jenis, $this->peran);
    }
}
