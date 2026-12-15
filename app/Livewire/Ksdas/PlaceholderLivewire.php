<?php

namespace App\Livewire\Ksdas;

/**
 * K-3: halaman di sidebar yang belum punya desain (MoU, PKS, IA, Analisis, SPMI & AMI).
 */
class PlaceholderLivewire extends RoleScopedLivewire
{
    protected function reactPage(): string
    {
        return 'placeholder';
    }
}
