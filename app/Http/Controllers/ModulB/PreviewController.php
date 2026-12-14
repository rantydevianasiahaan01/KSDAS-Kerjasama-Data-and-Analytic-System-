<?php

namespace App\Http\Controllers\ModulB;

use App\Http\Controllers\Controller;
use App\Livewire\ModulB\Admin\NaskahAdendumLivewire;
use App\Livewire\ModulB\Admin\NaskahDetailLivewire;
use App\Livewire\ModulB\Admin\NaskahEditLivewire;
use App\Livewire\ModulB\Admin\NaskahFormLivewire;
use App\Livewire\ModulB\Admin\NaskahImportLivewire;
use App\Livewire\ModulB\Admin\NaskahListLivewire;
use App\Livewire\ModulB\User\NaskahUserLivewire;
use Illuminate\Http\Request;

/**
 * Modul B — Fase 1: route preview halaman React (tanpa auth dan tanpa database).
 * Dipisah dari PreviewController bersama agar tidak bentrok dengan kelompok lain.
 * `$jenis` (mou | pks | ia) dibatasi oleh pola route di routes/modul-b.php.
 */
class PreviewController extends Controller
{
    private const LABELS = ['mou' => 'MoU', 'pks' => 'PKS', 'ia' => 'IA'];

    /** Peran preview sisi User (Fase 1, tanpa login). */
    private const PREVIEW_ROLES = ['dekan', 'dekan-terkunci', 'rektor', 'akreditator'];

    public function adminList(string $jenis)
    {
        return $this->page(self::LABELS[$jenis], NaskahListLivewire::getComponentName(), ['jenis' => $jenis]);
    }

    public function adminDetail(string $jenis, string $id)
    {
        return $this->page(self::LABELS[$jenis]." {$id}", NaskahDetailLivewire::getComponentName(), ['jenis' => $jenis, 'naskahId' => $id]);
    }

    public function adminCreate(string $jenis)
    {
        return $this->page('Catat '.self::LABELS[$jenis], NaskahFormLivewire::getComponentName(), ['jenis' => $jenis]);
    }

    public function adminDraft(string $jenis, string $id)
    {
        return $this->page("Lanjutkan Draf {$id}", NaskahFormLivewire::getComponentName(), ['jenis' => $jenis, 'naskahId' => $id]);
    }

    /** Adendum naskah yang masih berlaku (Aktif / Akan berakhir). */
    public function adminAddendum(string $jenis, string $id)
    {
        return $this->page("Adendum {$id}", NaskahAdendumLivewire::getComponentName(), ['jenis' => $jenis, 'naskahId' => $id]);
    }

    /** Edit (koreksi data) naskah yang masih berlaku (Aktif / Akan berakhir), Figma 594:46324 dkk. */
    public function adminEdit(string $jenis, string $id)
    {
        return $this->page("Edit {$id}", NaskahEditLivewire::getComponentName(), ['jenis' => $jenis, 'naskahId' => $id]);
    }

    public function adminImport(string $jenis)
    {
        return $this->page('Impor Excel '.self::LABELS[$jenis], NaskahImportLivewire::getComponentName(), ['jenis' => $jenis]);
    }

    /** Daftar naskah User. Peran dari query `?peran=`. */
    public function userList(Request $request, string $jenis)
    {
        $peran = (string) $request->query('peran', 'dekan');

        return $this->page(self::LABELS[$jenis], NaskahUserLivewire::getComponentName(), [
            'jenis' => $jenis,
            'peran' => in_array($peran, self::PREVIEW_ROLES, true) ? $peran : 'dekan',
        ]);
    }

    /**
     * @param  array<string, string>  $params
     */
    private function page(string $title, string $livewire, array $params)
    {
        return view('pages.react', ['title' => $title, 'livewire' => $livewire, 'params' => $params]);
    }
}
