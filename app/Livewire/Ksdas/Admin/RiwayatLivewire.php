<?php

namespace App\Livewire\Ksdas\Admin;

use App\Helper\DemoAuthHelper;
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
        // Login dummy memakai log contoh dari resources/js/mocks/audit-log.js.
        if (DemoAuthHelper::user()) {
            return [];
        }

        return [
            'entries' => app(ModuleADashboardService::class)->auditEntries(),
            'layout' => [
                'user' => $this->authUser,
                'notifications' => [],
            ],
        ];
    }
}
