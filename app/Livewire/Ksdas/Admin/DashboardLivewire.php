<?php

namespace App\Livewire\Ksdas\Admin;

use App\Livewire\ReactPageLivewire;

class DashboardLivewire extends ReactPageLivewire
{
    protected function reactPage(): string
    {
        return 'admin/dashboard';
    }
}