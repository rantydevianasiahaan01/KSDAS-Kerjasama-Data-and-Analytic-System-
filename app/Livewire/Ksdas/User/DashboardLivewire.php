<?php

namespace App\Livewire\Ksdas\User;

use App\Livewire\ReactPageLivewire;

class DashboardLivewire extends ReactPageLivewire
{
    protected function reactPage(): string
    {
        return 'user/dashboard';
    }
}