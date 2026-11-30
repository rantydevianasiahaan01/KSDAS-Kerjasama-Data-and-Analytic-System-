<?php

namespace App\Livewire;

use App\Helper\WithComponentNameHelper;
use Livewire\Component;

/**
 * Pembungkus Livewire untuk halaman React.
 *
 * Livewire merender titik mount (wire:ignore), lalu resources/js/bridge/mount.jsx
 * me-mount halaman React yang terdaftar dengan nama reactPage().
 */
abstract class ReactPageLivewire extends Component
{
    use WithComponentNameHelper;

    /** Kunci halaman di resources/js/bridge/pages.js. */
    abstract protected function reactPage(): string;

    /**
     * Props untuk halaman React. Fase 1 kosong sehingga React memakai mock;
     * Fase 2 kirim data asli di sini (menimpa mock per kunci).
     *
     * @return array<string, mixed>
     */
    protected function reactProps(): array
    {
        return [];
    }

    public function render()
    {
        return view('components.react-page', [
            'page' => $this->reactPage(),
            'props' => $this->reactProps(),
        ]);
    }
}
