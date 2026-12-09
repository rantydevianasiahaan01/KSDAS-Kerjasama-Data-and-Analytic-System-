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
        // Bawaan: data mock frontend (Fase 1). MODUL_B_USE_API=true untuk data PostgreSQL.
        if (! config('modul-b.use_api')) {
            return ['type' => $this->jenis, 'role' => $this->peran];
        }

        return app(FrontendDataService::class)->userListProps($this->jenis, $this->peran);
    }
}
