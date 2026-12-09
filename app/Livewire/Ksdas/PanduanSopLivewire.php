<?php

namespace App\Livewire\Ksdas;

use App\Services\GuideService;

class PanduanSopLivewire extends RoleScopedLivewire
{
    protected function reactPage(): string
    {
        return "{$this->role}/panduan-sop";
    }

    protected function reactProps(): array
    {
        $props = parent::reactProps();
        $isAdmin = $this->role === 'admin';

        return array_merge($props, [
            'guides' => app(GuideService::class)->listGuides($isAdmin),
        ]);
    }
}
