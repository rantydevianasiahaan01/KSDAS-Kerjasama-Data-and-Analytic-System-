<?php

namespace App\Livewire\ModulB\Admin;

use App\Livewire\ReactPageLivewire;

/**
 * Modul B — Catat / Lanjutkan Draf naskah (Figma MoU 2001:1829/2229, PKS 2001:6336/6753). `naskahId` kosong = Catat baru.
 * `jenis` = mou | pks | ia (divalidasi di route). Fase 1: data dari mock resources/js/mocks/modul-b/.
 */
class NaskahFormLivewire extends ReactPageLivewire
{
    public string $jenis = 'mou';

    public string $naskahId = '';

    protected function reactPage(): string
    {
        return "modul-b/admin/{$this->jenis}-form";
    }

    protected function reactProps(): array
    {
        return $this->naskahId === '' ? ['type' => $this->jenis] : ['type' => $this->jenis, 'id' => $this->naskahId];
    }
}
