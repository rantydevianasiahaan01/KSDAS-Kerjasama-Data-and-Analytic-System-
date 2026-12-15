<?php

namespace App\Http\Controllers;

use App\Livewire\Dev\TokensLivewire;

/**
 * Route preview pengembang (design tokens).
 */
class PreviewController extends Controller
{
    public function tokens()
    {
        return view('pages.react', [
            'title' => 'Design Tokens',
            'livewire' => TokensLivewire::getComponentName(),
            'params' => [],
        ]);
    }
}
