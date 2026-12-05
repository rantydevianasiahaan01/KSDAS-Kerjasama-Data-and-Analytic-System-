<?php

namespace App\Livewire\Ksdas;

class PanduanSopLivewire extends RoleScopedLivewire
{
    protected function reactPage(): string
    {
        return "{$this->role}/panduan-sop";
    }
}
