<?php

namespace App\Livewire\Ksdas;

use App\Services\GuideService;
use Illuminate\Http\UploadedFile;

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
            // Batas aplikasi 10 MB, atau lebih kecil bila php.ini membatasinya.
            'maxUploadBytes' => (int) min(10 * 1024 * 1024, UploadedFile::getMaxFilesize()),
        ]);
    }
}
