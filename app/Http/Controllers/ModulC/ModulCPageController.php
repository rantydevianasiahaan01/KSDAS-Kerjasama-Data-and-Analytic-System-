<?php

namespace App\Http\Controllers\ModulC;

use App\Http\Controllers\Controller;
use App\Livewire\Ksdas\ModulC\AmiAnalysisLivewire;
use App\Livewire\Ksdas\ModulC\AmiImportLivewire;
use App\Livewire\Ksdas\ModulC\AnalysisLivewire;
use App\Livewire\Ksdas\ModulC\BenefitEvidenceLivewire;
use App\Livewire\Ksdas\ModulC\DiktiReportLivewire;
use App\Livewire\Ksdas\ModulC\NaskahCommentLivewire;
use App\Services\ModulC\LoginUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Halaman React Modul C (Analisis, Bukti Manfaat, Komentar, SPMI & AMI, Laporan Dikti).
 * Dipindah dari PreviewController saat hotfix/develop mewajibkan login (check.auth) untuk semua
 * halaman; polanya mengikuti KsdasController (Modul A): halaman admin hanya untuk admin, selain itu
 * dialihkan ke dashboard user. Peran halaman dari route default `role`, bukan dari browser.
 *
 * Identitas = pengguna login (LoginUser). Halaman admin tidak dibatasi prodi (actingUserId null);
 * halaman user dibatasi ProdiScope/ModulCAccess memakai id pengguna login.
 */
class ModulCPageController extends Controller
{
    public function analysis(Request $request)
    {
        if ($redirect = $this->redirectIfNotAdmin($request)) {
            return $redirect;
        }

        $title = 'Analisis & Pelaporan';
        // Drill-down dari "Lihat Detail" Beranda (S5-01): ?prodi[]=<uuid>. Nilai yang bukan UUID dibuang.
        $prodi = $request->query('prodi');
        $prodi = is_array($prodi) ? array_values(array_filter($prodi, fn ($id) => is_string($id) && Str::isUuid($id))) : [];

        return $this->reactPage($title, AnalysisLivewire::getComponentName(), [
            'role' => $request->route('role'),
            'title' => $title,
            'actingUserId' => $this->scopeUserId($request),
            'requestedProgramIds' => array_slice(array_unique($prodi), 0, 50),
        ]);
    }

    public function benefitEvidence(Request $request)
    {
        if ($redirect = $this->redirectIfNotAdmin($request)) {
            return $redirect;
        }

        $title = 'Bukti Manfaat';

        return $this->reactPage($title, BenefitEvidenceLivewire::getComponentName(), [
            'role' => $request->route('role'),
            'title' => $title,
            // BUG-C-004: identitas sama dengan LaporanTindakLanjutController::download (admin = null, tidak dibatasi),
            // agar tombol Unduh hanya tampil bila unduhannya memang diizinkan.
            'actingUserId' => LoginUser::from($request)->scopeUserId(),
        ]);
    }

    /**
     * Pratinjau komentar ketidaksesuaian (Modul C, US-5.4). Naskah dari ?naskah=; pemberi komentar
     * (dan admin yang menindaklanjuti) = pengguna login.
     */
    public function naskahComments(Request $request)
    {
        if ($redirect = $this->redirectIfNotAdmin($request)) {
            return $redirect;
        }

        $title = 'Komentar Ketidaksesuaian';
        $naskah = $request->integer('naskah');

        return $this->reactPage($title, NaskahCommentLivewire::getComponentName(), [
            'role' => $request->route('role'),
            'title' => $title,
            'naskahId' => $naskah > 0 ? $naskah : null,
            'actingUserId' => LoginUser::from($request)->id,
        ]);
    }

    /** Impor/ekspor data perhitungan SPMI/AMI (Modul C, S4-04). Admin saja. */
    public function spmiAmi(Request $request)
    {
        if ($redirect = $this->redirectIfNotAdmin($request)) {
            return $redirect;
        }

        $title = 'SPMI & AMI';

        return $this->reactPage($title, AmiImportLivewire::getComponentName(), [
            'role' => $request->route('role'),
            'title' => $title,
            'actingUserId' => LoginUser::from($request)->usersId(),
        ]);
    }

    /**
     * Halaman SPMI & AMI: capaian 6 indikator, tren, carry-over (Modul C, S5-03). Admin & user.
     */
    public function amiAnalysis(Request $request)
    {
        if ($redirect = $this->redirectIfNotAdmin($request)) {
            return $redirect;
        }

        $title = 'SPMI & AMI';

        return $this->reactPage($title, AmiAnalysisLivewire::getComponentName(), [
            'role' => $request->route('role'),
            'title' => $title,
            'actingUserId' => $this->scopeUserId($request),
        ]);
    }

    /**
     * Halaman Laporan Dikti (Modul C, S5-05, US-2.14), dibuka dari "Buat Laporan Dikti" di Analisis:
     * ?prodi=<uuid>&tahun_akademik=<id> dibaca halaman React lalu dikirim ke DiktiReportLivewire::pratinjau.
     */
    public function diktiReport(Request $request)
    {
        if ($redirect = $this->redirectIfNotAdmin($request)) {
            return $redirect;
        }

        $title = 'Laporan Dikti';

        return $this->reactPage($title, DiktiReportLivewire::getComponentName(), [
            'role' => $request->route('role'),
            'title' => $title,
            'actingUserId' => $this->scopeUserId($request),
        ]);
    }

    /** Halaman berperan admin hanya untuk admin (seperti KsdasController); halaman berperan user terbuka untuk semua yang login. */
    private function redirectIfNotAdmin(Request $request): ?RedirectResponse
    {
        if ((string) $request->route('role') !== 'admin') {
            return null;
        }

        if (! LoginUser::from($request)->isAdmin) {
            return redirect()->route('user.dashboard');
        }

        return null;
    }

    /**
     * Halaman admin tidak dibatasi prodi (null); halaman user memakai id pengguna login. Admin yang membuka halaman user
     * tetapi tidak tercatat di tabel users (mis. akun demo) tetap tidak dibatasi (scopeUserId = null).
     */
    private function scopeUserId(Request $request): ?string
    {
        if ((string) $request->route('role') === 'admin') {
            return null;
        }
        $login = LoginUser::from($request);

        return $login->usersId() ?? $login->scopeUserId();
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
