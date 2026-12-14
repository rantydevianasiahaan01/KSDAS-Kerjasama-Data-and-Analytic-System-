<?php

namespace App\Livewire\ModulB\Admin;

use App\Livewire\ReactPageLivewire;
use App\Services\ModulB\FrontendDataService;

/**
 * Modul B — Adendum naskah Admin (/admin/{mou,pks,ia}/{id}/adendum).
 * Data sama dengan Detail. Bila use_api aktif, Simpan lewat REST API (audit F11); selain itu simulasi di browser.
 */
class NaskahAdendumLivewire extends ReactPageLivewire
{
    public string $jenis = 'mou';

    public string $naskahId = '';

    protected function reactPage(): string
    {
        return "modul-b/admin/{$this->jenis}-adendum";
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
