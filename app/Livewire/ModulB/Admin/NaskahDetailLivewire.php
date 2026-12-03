<?php

namespace App\Livewire\ModulB\Admin;

use App\Livewire\ReactPageLivewire;

/**
 * Modul B — Detail naskah Admin (Figma MoU 2001:1116, PKS 2001:5681).
 * `jenis` = mou | pks | ia (divalidasi di route). Fase 1: data dari mock resources/js/mocks/modul-b/.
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
        return ['type' => $this->jenis, 'id' => $this->naskahId];
    }
}
