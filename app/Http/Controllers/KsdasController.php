<?php

namespace App\Http\Controllers;

use App\Helper\ToolsHelper;
use App\Livewire\Ksdas\Admin\DashboardLivewire as AdminDashboardLivewire;
use App\Livewire\Ksdas\Admin\HakAksesLivewire;
use App\Livewire\Ksdas\Admin\RiwayatLivewire;
use App\Livewire\Ksdas\DocumentsLivewire;
use App\Livewire\Ksdas\PanduanSopLivewire;
use App\Livewire\Ksdas\PlaceholderLivewire;
use App\Livewire\Ksdas\StrukturOrganisasiLivewire;
use App\Livewire\Ksdas\User\DashboardLivewire as UserDashboardLivewire;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Halaman React terautentikasi (dibungkus ReactPageLivewire).
 */
class KsdasController extends Controller
{
    /** Judul halaman placeholder per slug. */
    private const PLACEHOLDERS = [
        'mou' => 'MoU',
        'pks' => 'PKS',
        'ia' => 'IA',
        'analisis' => 'Analisis',
        'spmi-ami' => 'SPMI & AMI',
        'petunjuk' => 'Petunjuk',
    ];

    public function adminDashboard(Request $request)
    {
        if ($redirect = $this->redirectIfNotAdmin($request)) {
            return $redirect;
        }

        return $this->reactPage('Beranda', AdminDashboardLivewire::getComponentName());
    }

    public function hakAkses(Request $request)
    {
        if ($redirect = $this->redirectIfNotAdmin($request)) {
            return $redirect;
        }

        return $this->reactPage('Hak Akses', HakAksesLivewire::getComponentName());
    }

    public function riwayat(Request $request)
    {
        if ($redirect = $this->redirectIfNotAdmin($request)) {
            return $redirect;
        }

        return $this->reactPage('Riwayat', RiwayatLivewire::getComponentName());
    }

    public function userDashboard()
    {
        return $this->reactPage('Beranda', UserDashboardLivewire::getComponentName());
    }

    public function strukturOrganisasi(Request $request)
    {
        $role = (string) $request->route('role');
        if ($role === 'admin' && ($redirect = $this->redirectIfNotAdmin($request))) {
            return $redirect;
        }

        $title = 'Struktur Organisasi';

        return $this->reactPage($title, StrukturOrganisasiLivewire::getComponentName(), [
            'role' => $role,
            'title' => $title,
        ]);
    }

    public function panduanSop(Request $request)
    {
        $role = (string) $request->route('role');
        if ($role === 'admin' && ($redirect = $this->redirectIfNotAdmin($request))) {
            return $redirect;
        }

        $title = 'Panduan & SOP';

        return $this->reactPage($title, PanduanSopLivewire::getComponentName(), [
            'role' => $role,
            'title' => $title,
        ]);
    }

    public function documents(Request $request)
    {
        $role = (string) $request->route('role');
        if ($role === 'admin' && ($redirect = $this->redirectIfNotAdmin($request))) {
            return $redirect;
        }

        $slug = (string) $request->route('slug');
        $map = [
            'mou' => 'MoU',
            'pks' => 'PKS',
            'ia' => 'IA',
        ];
        abort_unless(isset($map[$slug]), 404);
        $docType = $map[$slug];

        return $this->reactPage($docType, DocumentsLivewire::getComponentName(), [
            'role' => $role,
            'docType' => $docType,
            'title' => "Naskah {$docType}",
        ]);
    }

    public function placeholder(Request $request)
    {
        $role = (string) $request->route('role');
        if ($role === 'admin' && ($redirect = $this->redirectIfNotAdmin($request))) {
            return $redirect;
        }

        $slug = (string) $request->route('slug');
        abort_unless(isset(self::PLACEHOLDERS[$slug]), 404);
        $title = self::PLACEHOLDERS[$slug];

        return $this->reactPage($title, PlaceholderLivewire::getComponentName(), [
            'role' => $role,
            'title' => $title,
        ]);
    }

    private function redirectIfNotAdmin(Request $request): ?RedirectResponse
    {
        $auth = $request->attributes->get('auth');
        if (! ToolsHelper::hasFullMenuAccess($auth->roles ?? [], $auth->akses ?? [])) {
            return redirect()->route('user.dashboard');
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $params
     */
    private function reactPage(string $title, string $livewire, array $params = [])
    {
        return view('pages.react', [
            'title' => $title,
            'livewire' => $livewire,
            'params' => $params,
        ]);
    }
}
