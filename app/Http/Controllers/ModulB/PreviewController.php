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

/**
 * Modul B — halaman React. Login & peran diperiksa middleware di routes/modul-b.php.
 * Dipisah dari PreviewController bersama agar tidak bentrok dengan kelompok lain.
 * `$jenis` (mou | pks | ia) dibatasi oleh pola route di routes/modul-b.php.
 */
class PreviewController extends Controller
{
    private const LABELS = ['mou' => 'MoU', 'pks' => 'PKS', 'ia' => 'IA'];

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

    /** Daftar naskah User. Peran dari akun yang login. */
    public function userList(string $jenis)
    {
        return $this->page(self::LABELS[$jenis], NaskahUserLivewire::getComponentName(), ['jenis' => $jenis]);
    }

    /**
     * @param  array<string, string>  $params
     */
    private function page(string $title, string $livewire, array $params)
    {
        return view('pages.react', ['title' => $title, 'livewire' => $livewire, 'params' => $params]);
    }
}
