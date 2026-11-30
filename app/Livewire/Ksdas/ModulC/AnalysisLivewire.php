<?php

namespace App\Livewire\Ksdas\ModulC;

use App\Livewire\Ksdas\RoleScopedLivewire;

class AnalysisLivewire extends RoleScopedLivewire
{
    protected function reactPage(): string
    {
        return 'modul-c/analysis';
    }
}
