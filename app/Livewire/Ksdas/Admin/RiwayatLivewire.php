<?php

namespace App\Livewire\Ksdas\Admin;

use App\Livewire\ReactPageLivewire;
use App\Services\ModuleADashboardService;

class RiwayatLivewire extends ReactPageLivewire
{
    protected function reactPage(): string
    {
        return 'admin/riwayat';
    }

    protected function reactProps(): array
    {
        return [
            'entries' => app(ModuleADashboardService::class)->auditEntries(),
            'layout' => [
                'user' => $this->authUser,
                'notifications' => [],
            ],
        ];
    }
}