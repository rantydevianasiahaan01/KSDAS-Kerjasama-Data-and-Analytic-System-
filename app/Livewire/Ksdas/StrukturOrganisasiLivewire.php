<?php

namespace App\Livewire\Ksdas;

use App\Helper\DemoAuthHelper;
use App\Services\OrgStructureService;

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

    protected function reactProps(): array
    {
        $props = parent::reactProps();

        if (DemoAuthHelper::user()) {
            return $props;
        }

        $org = app(OrgStructureService::class)->getFrontendData();

        return array_merge($props, [
            'periods' => $org['periods'],
            'signatories' => $org['signatories'],
            'positions' => $org['positions'],
            'faculties' => $org['faculties'],
        ]);
    }
}
