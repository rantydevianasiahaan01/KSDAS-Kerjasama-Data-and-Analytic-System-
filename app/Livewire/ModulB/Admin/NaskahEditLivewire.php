<?php

namespace App\Livewire\ModulB\Admin;

use App\Livewire\ReactPageLivewire;
use App\Services\ModulB\FrontendDataService;

/**
 * Modul B — Edit (koreksi data) naskah Admin (/admin/{mou,pks,ia}/{id}/edit), Figma 594:46324 dkk.
 * Data sama dengan Detail. Simpan: PUT /api/modul-b/naskah/{id} bila MODUL_B_USE_API=true, selain itu simulasi di browser.
 */
class NaskahEditLivewire extends ReactPageLivewire
{
    public string $jenis = 'mou';

    public string $naskahId = '';

    protected function reactPage(): string
    {
        return "modul-b/admin/{$this->jenis}-edit";
    }

    protected function reactProps(): array
    {
        // Bawaan: data mock frontend (Fase 1). MODUL_B_USE_API=true untuk data PostgreSQL (data sama dengan Detail).
        if (! config('modul-b.use_api')) {
            return ['type' => $this->jenis, 'id' => $this->naskahId];
        }

        return app(FrontendDataService::class)->detailProps($this->jenis, $this->naskahId);
    }
}
