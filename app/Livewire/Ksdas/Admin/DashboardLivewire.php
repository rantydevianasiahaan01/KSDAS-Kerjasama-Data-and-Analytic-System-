<?php

namespace App\Livewire\Ksdas\Admin;

use App\Livewire\ReactPageLivewire;
use App\Services\ModuleADashboardService;

class DashboardLivewire extends ReactPageLivewire
{
    protected function reactPage(): string
    {
        return 'admin/dashboard';
    }

    protected function reactProps(): array
    {
        return app(ModuleADashboardService::class)->props(
            (string) ($this->authUser['id'] ?? ''),
            (string) ($this->authUser['name'] ?? 'Pengguna'),
            'admin',
            true,
        );
    }
}