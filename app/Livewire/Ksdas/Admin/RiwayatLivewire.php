<?php

namespace App\Livewire\Ksdas\Admin;

use App\Helper\DemoAuthHelper;
use App\Livewire\ReactPageLivewire;
use App\Services\AuditLogService;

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
            'entries' => app(AuditLogService::class)->entries(),
            'source' => 'db',
            'layout' => [
                'user' => $this->authUser,
                'notifications' => [],
            ],
        ];
    }
}
