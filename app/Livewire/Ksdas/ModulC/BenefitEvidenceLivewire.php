<?php

namespace App\Livewire\Ksdas\ModulC;

use App\Livewire\Ksdas\RoleScopedLivewire;

class BenefitEvidenceLivewire extends RoleScopedLivewire
{
    protected function reactPage(): string
    {
        return 'modul-c/benefit-evidence';
    }
}
