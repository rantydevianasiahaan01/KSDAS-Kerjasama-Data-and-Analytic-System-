<?php

namespace App\Http\Controllers;

use App\Livewire\Dev\TokensLivewire;
use App\Livewire\Ksdas\Admin\DashboardLivewire as AdminDashboardLivewire;
use App\Livewire\Ksdas\Admin\HakAksesLivewire;
use App\Livewire\Ksdas\Admin\RiwayatLivewire;
use App\Livewire\Ksdas\LoginLivewire;
use App\Livewire\Ksdas\ModulC\AmiAnalysisLivewire;
use App\Livewire\Ksdas\ModulC\AmiImportLivewire;
use App\Livewire\Ksdas\ModulC\AnalysisLivewire;
use App\Livewire\Ksdas\ModulC\BenefitEvidenceLivewire;
use App\Livewire\Ksdas\ModulC\DiktiReportLivewire;
use App\Livewire\Ksdas\ModulC\NaskahCommentLivewire;
use App\Livewire\Ksdas\PlaceholderLivewire;
use App\Livewire\Ksdas\StrukturOrganisasiLivewire;
use App\Livewire\Ksdas\User\DashboardLivewire as UserDashboardLivewire;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Fase 1: route preview halaman React (tanpa auth dan tanpa database).
 */
class PreviewController extends Controller
{
    /** Judul halaman placeholder per slug (K-3). */
    private const PLACEHOLDERS = [
        'mou' => 'MoU',
        'pks' => 'PKS',
        'ia' => 'IA',
        'analisis' => 'Analisis',
        'spmi-ami' => 'SPMI & AMI',
        'petunjuk' => 'Petunjuk',
    ];

    public function tokens()
    {
        return $this->reactPage('Design Tokens', TokensLivewire::getComponentName());
    }

    public function login()
    {
        return $this->reactPage('Masuk', LoginLivewire::getComponentName());
    }

    public function adminDashboard()
    {
        return $this->reactPage('Beranda', AdminDashboardLivewire::getComponentName());
    }

    public function hakAkses()
    {
        return $this->reactPage('Hak Akses', HakAksesLivewire::getComponentName());
    }

    public function riwayat()
    {
        return $this->reactPage('Riwayat', RiwayatLivewire::getComponentName());
    }

    public function userDashboard()
    {
        return $this->reactPage('Beranda', UserDashboardLivewire::getComponentName());
    }

    public function strukturOrganisasi(Request $request)
    {
        $title = 'Struktur Organisasi & Dokumen';

        return $this->reactPage($title, StrukturOrganisasiLivewire::getComponentName(), ['role' => $request->route('role'), 'title' => $title]);
    }

    public function analysis(Request $request)
    {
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
        $title = 'Bukti Manfaat';

        return $this->reactPage($title, BenefitEvidenceLivewire::getComponentName(), ['role' => $request->route('role'), 'title' => $title]);
    }

    /**
     * Pratinjau komentar ketidaksesuaian (Modul C, US-5.4). Naskah & pengguna dari ?naskah=&sebagai=
     * sampai panel dipasang di Detail Naskah dan login SSO dipakai.
     */
    public function naskahComments(Request $request)
    {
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
        $title = 'SPMI & AMI';

        return $this->reactPage($title, AmiImportLivewire::getComponentName(), ['role' => $request->route('role'), 'title' => $title]);
    }

    /**
     * Halaman SPMI & AMI: capaian 6 indikator, tren, carry-over (Modul C, S5-03). Admin & user.
     * Pratinjau: ?sebagai=<uuid user contoh> untuk mencoba pembatasan peran sampai SSO dipakai.
     */
    public function amiAnalysis(Request $request)
    {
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
        $title = 'Laporan Dikti';
        $sebagai = $request->query('sebagai');

        return $this->reactPage($title, DiktiReportLivewire::getComponentName(), [
            'role' => $request->route('role'),
            'title' => $title,
            'actingUserId' => is_string($sebagai) && Str::isUuid($sebagai) ? $sebagai : null,
        ]);
    }

    public function placeholder(Request $request)
    {
        // Ambil per nama: parameter default (role) dan URI (slug) tidak dijamin berurutan.
        $role = (string) $request->route('role');
        $slug = (string) $request->route('slug');
        abort_unless(isset(self::PLACEHOLDERS[$slug]), 404);
        $title = self::PLACEHOLDERS[$slug];

        return $this->reactPage($title, PlaceholderLivewire::getComponentName(), ['role' => $role, 'title' => $title]);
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
