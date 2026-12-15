<?php

namespace App\Livewire\Ksdas;

use App\Livewire\ReactPageLivewire;

class LoginLivewire extends ReactPageLivewire
{
    protected function reactPage(): string
    {
        return 'auth/login';
    }
}