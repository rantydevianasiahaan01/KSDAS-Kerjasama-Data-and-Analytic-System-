<?php

namespace App\Livewire\ModulB\User;

use App\Livewire\ReactPageLivewire;

/**
 * Modul B — Daftar naskah User (Figma MoU 2001:12615–14781, PKS 2001:15058–17947). Peran preview dari `?peran=`.
 * `jenis` = mou | pks | ia (divalidasi di route). Fase 1: data dari mock resources/js/mocks/modul-b/.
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
        return ['type' => $this->jenis, 'role' => $this->peran];
    }
}
