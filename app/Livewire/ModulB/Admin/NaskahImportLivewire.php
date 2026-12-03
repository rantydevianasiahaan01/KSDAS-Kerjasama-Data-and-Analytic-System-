<?php

namespace App\Livewire\ModulB\Admin;

use App\Livewire\ReactPageLivewire;

/**
 * Modul B — Impor Excel naskah (Figma MoU 2001:3438–3950, PKS 2001:7941–8508). Simulasi.
 * `jenis` = mou | pks | ia (divalidasi di route). Fase 1: data dari mock resources/js/mocks/modul-b/.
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
        return ['type' => $this->jenis];
    }
}
