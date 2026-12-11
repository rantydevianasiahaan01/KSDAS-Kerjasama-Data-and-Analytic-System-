<?php

namespace App\Livewire\ModulB\User;

use App\Livewire\Ksdas\ModulC\Concerns\WithNaskahComments;
use App\Livewire\ReactPageLivewire;
use App\Services\ModulB\FrontendDataService;

/**
 * Modul B — Daftar naskah User (/{mou,pks,ia}?peran=…), terhubung ke PostgreSQL.
 */
class NaskahUserLivewire extends ReactPageLivewire
{
    // Modul C (UI-C10, US-5.4): panel komentar ketidaksesuaian di bawah daftar naskah (dipasang Modul C atas izin Modul B, 09/12).
    use WithNaskahComments;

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
            return ['type' => $this->jenis, 'role' => $this->peran, 'naskahComments' => $this->naskahCommentProps($this->jenis)];
        }

        return [
            ...app(FrontendDataService::class)->userListProps($this->jenis, $this->peran),
            'naskahComments' => $this->naskahCommentProps($this->jenis),
        ];
    }
}
