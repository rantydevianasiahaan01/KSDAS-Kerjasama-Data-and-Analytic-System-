<?php

namespace App\Livewire\Dev;

use App\Livewire\ReactPageLivewire;

class TokensLivewire extends ReactPageLivewire
{
    protected function reactPage(): string
    {
        return 'dev/tokens';
    }
}
