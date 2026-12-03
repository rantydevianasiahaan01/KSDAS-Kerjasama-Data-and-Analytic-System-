<?php

namespace App\Livewire\ModulB\Admin;

use App\Livewire\ReactPageLivewire;

/**
 * Modul B — Daftar naskah Admin (Figma MoU 2001:6/44, PKS 2001:4576).
 * `jenis` = mou | pks | ia (divalidasi di route). Fase 1: data dari mock resources/js/mocks/modul-b/.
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
        return ['type' => $this->jenis];
    }
}
