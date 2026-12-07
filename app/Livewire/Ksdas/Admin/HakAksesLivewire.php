<?php

namespace App\Livewire\Ksdas\Admin;

use App\Livewire\ReactPageLivewire;
use App\Models\HakAksesModel;

class HakAksesLivewire extends ReactPageLivewire
{
    protected function reactPage(): string
    {
        return 'admin/hak-akses';
    }

    protected function reactProps(): array
    {
        $auth = request()->attributes->get('auth');
        $accounts = HakAksesModel::query()
            ->orderByDesc('is_master_admin')
            ->orderByDesc('updated_at')
            ->get()
            ->map(fn (HakAksesModel $record) => $record->toFrontendArray())
            ->values()
            ->all();

        return [
            'accounts' => $accounts,
            'canManageRoles' => (bool) ($auth->is_master_admin ?? false) || (bool) ($auth->is_demo ?? false),
            'isMasterAdmin' => (bool) ($auth->is_master_admin ?? false),
        ];
    }
}