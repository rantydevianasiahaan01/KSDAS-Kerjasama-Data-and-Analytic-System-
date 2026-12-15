<?php

namespace App\Livewire\Ksdas;

use App\Services\GuideService;
use Livewire\Attributes\Locked;

class PanduanSopLivewire extends RoleScopedLivewire
{
    /** Dikunci: menentukan apakah panduan Admin Biro & arsip ikut dikirim ke browser. */
    #[Locked]
    public string $role = 'admin';

    protected function reactPage(): string
    {
        return "{$this->role}/panduan-sop";
    }

    protected function reactProps(): array
    {
        return array_merge(parent::reactProps(), [
            'guides' => app(GuideService::class)->listGuides($this->role === 'admin'),
        ]);
    }
}
