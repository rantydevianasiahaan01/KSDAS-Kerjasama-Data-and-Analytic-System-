<?php

namespace App\Livewire\Ksdas;

use App\Livewire\ReactPageLivewire;

/**
 * Halaman yang dipakai admin dan user. Peran & judul berasal dari route (bukan database).
 */
abstract class RoleScopedLivewire extends ReactPageLivewire
{
    public string $role = 'admin';

    public string $title = '';

    protected function reactProps(): array
    {
        return [
            'role' => $this->role,
            'title' => $this->title,
        ];
    }
}
