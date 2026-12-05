<?php

namespace App\Livewire\Ksdas;

/**
 * Bagan struktur organisasi. Admin (admin/struktur-organisasi) bisa mengelola,
 * user (user/struktur-organisasi) hanya melihat.
 */
class StrukturOrganisasiLivewire extends RoleScopedLivewire
{
    protected function reactPage(): string
    {
        return "{$this->role}/struktur-organisasi";
    }
}
