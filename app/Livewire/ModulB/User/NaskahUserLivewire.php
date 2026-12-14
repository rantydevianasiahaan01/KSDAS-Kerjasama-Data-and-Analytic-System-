<?php

namespace App\Livewire\ModulB\User;

use App\Http\Middleware\CheckAuthMiddleware;
use App\Livewire\Ksdas\ModulC\Concerns\WithNaskahComments;
use App\Livewire\ReactPageLivewire;
use App\Services\ModulB\FrontendDataService;

/**
 * Modul B — Daftar naskah User (/{mou,pks,ia}), terhubung ke PostgreSQL.
 * Peran & cakupan selalu dari akun yang login, tidak bisa dipilih dari alamat.
 */
class NaskahUserLivewire extends ReactPageLivewire
{
    // Modul C (UI-C10, US-5.4): panel komentar ketidaksesuaian di bawah daftar naskah (dipasang Modul C atas izin Modul B, 09/12).
    use WithNaskahComments;

    public string $jenis = 'mou';

    protected function reactPage(): string
    {
        return "modul-b/user/{$this->jenis}";
    }

    protected function reactProps(): array
    {
        $auth = request()->attributes->get('auth') ?? app(CheckAuthMiddleware::class)->resolveSessionAuth();
        $data = app(FrontendDataService::class);

        // Bawaan: data mock frontend (Fase 1). MODUL_B_USE_API=true untuk data PostgreSQL.
        if (! config('modul-b.use_api')) {
            return ['type' => $this->jenis, 'viewer' => $data->viewerProps($auth), 'naskahComments' => $this->naskahCommentProps($this->jenis)];
        }

        return [
            ...$data->userListProps($this->jenis, $auth),
            'naskahComments' => $this->naskahCommentProps($this->jenis),
        ];
    }
}
