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
        // Bawaan: data mock frontend (Fase 1). MODUL_B_USE_API=true untuk data PostgreSQL.
        if (! config('modul-b.use_api')) {
            return ['type' => $this->jenis, 'id' => $this->naskahId];
        }

        return app(FrontendDataService::class)->detailProps($this->jenis, $this->naskahId);
    }
}
