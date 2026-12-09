<?php

namespace App\Livewire\Ksdas\User;

use App\Livewire\ReactPageLivewire;
use App\Services\ModuleADashboardService;

class DashboardLivewire extends ReactPageLivewire
{
    protected function reactPage(): string
    {
        return 'user/dashboard';
    }

    protected function reactProps(): array
    {
        return app(ModuleADashboardService::class)->props(
            (string) ($this->authUser['id'] ?? ''),
            (string) ($this->authUser['name'] ?? 'Pengguna'),
            'user',
            false,
        );
    }
}