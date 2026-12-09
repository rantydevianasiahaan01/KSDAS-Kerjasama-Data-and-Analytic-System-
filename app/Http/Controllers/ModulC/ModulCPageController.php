<?php

namespace App\Http\Controllers\ModulC;

use App\Helper\ToolsHelper;
use App\Http\Controllers\Controller;
use App\Livewire\Ksdas\ModulC\AmiAnalysisLivewire;
use App\Livewire\Ksdas\ModulC\AmiImportLivewire;
use App\Livewire\Ksdas\ModulC\AnalysisLivewire;
use App\Livewire\Ksdas\ModulC\BenefitEvidenceLivewire;
use App\Livewire\Ksdas\ModulC\DiktiReportLivewire;
use App\Livewire\Ksdas\ModulC\NaskahCommentLivewire;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Halaman React Modul C (Analisis, Bukti Manfaat, Komentar, SPMI & AMI, Laporan Dikti).
 * Dipindah dari PreviewController saat hotfix/develop mewajibkan login (check.auth) untuk semua
 * halaman; polanya mengikuti KsdasController (Modul A): halaman admin hanya untuk admin, selain itu
 * dialihkan ke dashboard user. Peran halaman dari route default `role`, bukan dari browser.
 *
 * `?sebagai=` (pengguna contoh) hanyalah kontrol pratinjau Fase 1 dan harus dihapus bersama BE
 * (Dimas) sebelum dipakai nyata, karena identitas seharusnya dari pengguna login.
 */
class ModulCPageController extends Controller
{
    public function analysis(Request $request)
    {
        if ($redirect = $this->redirectIfNotAdmin($request)) {
            return $redirect;
        }

        $title = 'Analisis & Pelaporan';
        // Pratinjau: ?sebagai=<uuid user contoh> untuk mencoba pembatasan peran sampai SSO dipakai.
        $sebagai = $request->query('sebagai');
        // Drill-down dari "Lihat Detail" Beranda (S5-01): ?prodi[]=<uuid>. Nilai yang bukan UUID dibuang.
        $prodi = $request->query('prodi');
        $prodi = is_array($prodi) ? array_values(array_filter($prodi, fn ($id) => is_string($id) && Str::isUuid($id))) : [];

        return $this->reactPage($title, AnalysisLivewire::getComponentName(), [
            'role' => $request->route('role'),
            'title' => $title,
            'actingUserId' => is_string($sebagai) && Str::isUuid($sebagai) ? $sebagai : null,
            'requestedProgramIds' => array_slice(array_unique($prodi), 0, 50),
        ]);
    }

    public function benefitEvidence(Request $request)
    {
        if ($redirect = $this->redirectIfNotAdmin($request)) {
            return $redirect;
        }

        $title = 'Bukti Manfaat';

        return $this->reactPage($title, BenefitEvidenceLivewire::getComponentName(), ['role' => $request->route('role'), 'title' => $title]);
    }

    /**
     * Pratinjau komentar ketidaksesuaian (Modul C, US-5.4). Naskah & pengguna dari ?naskah=&sebagai=
     * sampai panel dipasang di Detail Naskah dan login SSO dipakai.
     */
    public function naskahComments(Request $request)
    {
        if ($redirect = $this->redirectIfNotAdmin($request)) {
            return $redirect;
        }

        $title = 'Komentar Ketidaksesuaian';
        $naskah = $request->integer('naskah');
        $sebagai = $request->query('sebagai');

        return $this->reactPage($title, NaskahCommentLivewire::getComponentName(), [
            'role' => $request->route('role'),
            'title' => $title,
            'naskahId' => $naskah > 0 ? $naskah : null,
            'actingUserId' => is_string($sebagai) && Str::isUuid($sebagai) ? $sebagai : null,
        ]);
    }

    /** Impor/ekspor data perhitungan SPMI/AMI (Modul C, S4-04). Admin saja. */
    public function spmiAmi(Request $request)
    {
        if ($redirect = $this->redirectIfNotAdmin($request)) {
            return $redirect;
        }

        $title = 'SPMI & AMI';

        return $this->reactPage($title, AmiImportLivewire::getComponentName(), ['role' => $request->route('role'), 'title' => $title]);
    }

    /**
     * Halaman SPMI & AMI: capaian 6 indikator, tren, carry-over (Modul C, S5-03). Admin & user.
     * Pratinjau: ?sebagai=<uuid user contoh> untuk mencoba pembatasan peran sampai SSO dipakai.
     */
    public function amiAnalysis(Request $request)
    {
        if ($redirect = $this->redirectIfNotAdmin($request)) {
            return $redirect;
        }

        $title = 'SPMI & AMI';
        $sebagai = $request->query('sebagai');

        return $this->reactPage($title, AmiAnalysisLivewire::getComponentName(), [
            'role' => $request->route('role'),
            'title' => $title,
            'actingUserId' => is_string($sebagai) && Str::isUuid($sebagai) ? $sebagai : null,
        ]);
    }

    /**
     * Halaman Laporan Dikti (Modul C, S5-05, US-2.14), dibuka dari "Buat Laporan Dikti" di Analisis:
     * ?prodi=<uuid>&tahun_akademik=<id> dibaca halaman React lalu dikirim ke DiktiReportLivewire::pratinjau.
     * Pratinjau: ?sebagai=<uuid user contoh> untuk mencoba pembatasan peran sampai SSO dipakai.
     */
    public function diktiReport(Request $request)
    {
        if ($redirect = $this->redirectIfNotAdmin($request)) {
            return $redirect;
        }

        $title = 'Laporan Dikti';
        $sebagai = $request->query('sebagai');

        return $this->reactPage($title, DiktiReportLivewire::getComponentName(), [
            'role' => $request->route('role'),
            'title' => $title,
            'actingUserId' => is_string($sebagai) && Str::isUuid($sebagai) ? $sebagai : null,
        ]);
    }

    /** Halaman berperan admin hanya untuk admin (seperti KsdasController); halaman berperan user terbuka untuk semua yang login. */
    private function redirectIfNotAdmin(Request $request): ?RedirectResponse
    {
        if ((string) $request->route('role') !== 'admin') {
            return null;
        }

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
