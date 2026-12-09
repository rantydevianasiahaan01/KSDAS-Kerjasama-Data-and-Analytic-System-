<?php

namespace App\Livewire\Ksdas\ModulC;

use App\Livewire\Ksdas\RoleScopedLivewire;
use App\Services\ModulC\AmiCalculationService;
use App\Services\ModulC\DiktiReportGenerator;
use App\Services\ModulC\ModulCAccess;
use App\Services\ModulC\NaskahAnalyticsService;
use App\Services\ModulC\ProdiScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Throwable;

/**
 * Backend modal "Laporan Dikti" (S5-05, US-2.13/2.14): generator laporan format akreditasi per prodi.
 *
 * Props React (kunci halaman: 'modul-c/dikti-report'):
 *   programs      : prodi yang boleh dipilih (batas peran ProdiScope)
 *   academicYears : [{ id, name }];  defaultAcademicYearId: tahun akademik berjalan
 *   downloadUrl   : GET /modul-c/laporan-dikti  (+ ?prodi=&tahun_akademik=[&sebagai=])          Excel
 *   pdfUrl        : GET /modul-c/laporan-dikti/pdf  (parameter sama)                          PDF
 *   canGenerate   : true untuk Admin & Kaprodi (AC US-2.14); selain itu programs/history kosong
 *   history       : 10 ekspor laporan Dikti terakhir dari export_logs
 *   message       : pesan bila pengguna tidak boleh melihat data
 *
 * Aksi:
 *   wire().call('pratinjau', prodiId, academicYearId)
 *   -> { ok, report: { prodi, academicYear, period, sections[{ title, rows[], byTingkat }],
 *        progress: { filled, total, percent }, missingFields[], isComplete }, downloadUrl, pdfUrl }
 *   Ditolak karena peran: { ok: false, status: 403, message }
 *   Isian kosong bernilai "Data belum lengkap" dan nama kolomnya ada di rows[].missing.
 * Pratinjau tidak dicatat; unduhan (downloadUrl) dicatat di export_logs & diarsipkan.
 */
class DiktiReportLivewire extends RoleScopedLivewire
{
    #[Locked]
    public string $role = 'admin';

    /** Fase 1: user contoh dari ?sebagai= (preview). Saat SSO dipakai, isi dari pengguna login. */
    #[Locked]
    public ?string $actingUserId = null;

    protected function reactPage(): string
    {
        return 'modul-c/dikti-report';
    }

    protected function reactProps(): array
    {
        $props = parent::reactProps();

        try {
            if (! Schema::hasTable('accreditation_reports')) {
                return $props;
            }
        } catch (Throwable) {
            return $props;
        }

        $scope = app(ProdiScope::class);
        $canGenerate = app(ModulCAccess::class)->canGenerateDikti($this->actingUserId, $this->role);
        $message = $scope->message($this->actingUserId) ?? ($canGenerate ? null : ModulCAccess::DIKTI_MESSAGE);

        return [
            ...$props,
            'programs' => $message === null ? app(NaskahAnalyticsService::class)->programs($scope->allowedProgramIds($this->actingUserId)) : [],
            'academicYears' => DB::table('academic_years')->orderByDesc('start_date')->get(['id', 'name'])->map(fn ($y) => ['id' => (int) $y->id, 'name' => $y->name])->all(),
            'defaultAcademicYearId' => app(AmiCalculationService::class)->currentAcademicYearId(),
            'canGenerate' => $canGenerate,
            'downloadUrl' => route('modul-c.laporan.dikti', array_filter(['sebagai' => $this->actingUserId]), false),
            'pdfUrl' => route('modul-c.laporan.dikti.pdf', array_filter(['sebagai' => $this->actingUserId]), false),
            'history' => $message === null ? $this->history() : [],
            'message' => $message,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    #[Renderless]
    public function pratinjau(mixed $prodiId, mixed $academicYearId, DiktiReportGenerator $generator): array
    {
        if (! app(ModulCAccess::class)->canGenerateDikti($this->actingUserId, $this->role)) {
            return ['ok' => false, 'status' => 403, 'message' => ModulCAccess::DIKTI_MESSAGE];
        }

        $scope = app(ProdiScope::class);
        if ($message = $scope->message($this->actingUserId)) {
            return ['ok' => false, 'message' => $message];
        }

        $allowed = $scope->allowedProgramIds($this->actingUserId);
        if (! is_string($prodiId) || ! Str::isUuid($prodiId) || ! DB::table('prodi')->where('id', $prodiId)->exists()) {
            return ['ok' => false, 'message' => 'Pilih program studi.'];
        }
        if ($allowed !== null && ! in_array($prodiId, $allowed, true)) {
            return ['ok' => false, 'message' => 'Anda tidak memiliki akses ke prodi ini.'];
        }
        if (filter_var($academicYearId, FILTER_VALIDATE_INT) === false || ! DB::table('academic_years')->where('id', (int) $academicYearId)->exists()) {
            return ['ok' => false, 'message' => 'Pilih tahun akademik.'];
        }

        return [
            'ok' => true,
            'report' => $generator->build($prodiId, (int) $academicYearId),
            'downloadUrl' => route('modul-c.laporan.dikti', $query = array_filter([
                'prodi' => $prodiId,
                'tahun_akademik' => (int) $academicYearId,
                'sebagai' => $this->actingUserId,
            ]), false),
            'pdfUrl' => route('modul-c.laporan.dikti.pdf', $query, false),
        ];
    }

    /**
     * Riwayat ekspor laporan Dikti (log_ekspor_laporan), dibatasi ke prodi yang boleh dilihat.
     *
     * @return list<array<string, mixed>>
     */
    private function history(): array
    {
        $allowed = app(ProdiScope::class)->allowedProgramIds($this->actingUserId);
        $names = DB::table('prodi')->pluck('name', 'id');
        $years = DB::table('academic_years')->pluck('name', 'id');

        return DB::table('export_logs as l')
            ->leftJoin('users as u', 'u.id', '=', 'l.user_id')
            ->where('l.export_type', 'LAPORAN_DIKTI')
            ->when($allowed !== null, fn ($query) => $query->whereIn(DB::raw("l.filters->>'prodiId'"), $allowed))
            ->orderByDesc('l.created_at')
            ->limit(10)
            ->get(['l.filters', 'l.row_count', 'l.created_at', 'u.email'])
            ->map(function ($log) use ($names, $years) {
                $filters = json_decode((string) $log->filters, true) ?: [];

                return [
                    'prodi' => $names[$filters['prodiId'] ?? ''] ?? '-',
                    'academicYear' => $years[$filters['academicYearId'] ?? 0] ?? '-',
                    'isComplete' => (bool) ($filters['isComplete'] ?? false),
                    'missing' => (int) ($filters['missing'] ?? 0),
                    'rows' => (int) $log->row_count,
                    'by' => $log->email,
                    'at' => (string) $log->created_at,
                ];
            })
            ->all();
    }
}
