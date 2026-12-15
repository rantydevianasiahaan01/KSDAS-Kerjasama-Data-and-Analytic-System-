<?php

namespace App\Http\Controllers;

use App\Helper\ToolsHelper;
use App\Livewire\Profile\ProfileLivewire;
use Illuminate\Http\Request;

class AppController extends Controller
{
    public function umumBeranda(Request $request)
    {
        $auth = $request->attributes->get('auth');
        if (ToolsHelper::hasFullMenuAccess($auth->roles ?? [], $auth->akses ?? [])) {
            return redirect()->route('admin.dashboard');
        }

        if (! empty($auth->limited_access)) {
            return redirect()->route('user.struktur-organisasi');
        }

        return redirect()->route('user.dashboard');
    }

    public function hakAkses(Request $request)
    {
        $auth = $request->attributes->get('auth');
        if (ToolsHelper::hasFullMenuAccess($auth->roles ?? [], $auth->akses ?? [])) {
            return redirect()->route('admin.hak-akses');
        }

        return redirect()->route('user.dashboard');
    }

    public function profile(Request $request)
    {
        return view('pages.app', [
            'auth' => $request->attributes->get('auth'),
            'title' => 'Profile',
            'livewire' => ProfileLivewire::getComponentName(),
        ]);
    }

    public function privacy(Request $request)
    {
        return view('features.legal.privacy-page', [
            'auth' => $request->attributes->get('auth'),
        ]);
    }

    public function terms(Request $request)
    {
        return view('features.legal.terms-page', [
            'auth' => $request->attributes->get('auth'),
        ]);
    }
}
