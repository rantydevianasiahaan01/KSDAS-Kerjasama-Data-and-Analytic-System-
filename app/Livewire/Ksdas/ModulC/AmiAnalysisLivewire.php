<?php

namespace App\Livewire\Ksdas\ModulC;

use App\Livewire\Ksdas\RoleScopedLivewire;
use App\Services\ModulC\AcademicYearService;
use App\Services\ModulC\AmiAnalysisService;
use App\Services\ModulC\ModulCAccess;
use App\Services\ModulC\ProdiScope;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Throwable;

/**
 * Backend halaman penuh Analisis SPMI & AMI dan Tren Antar Tahun (S5-03, US-3.1/3.2/3.3).
 *
 * Props React (kunci halaman: 'modul-c/ami-analysis'):
 *   formulas  : kotak rumus { code, name, description, formula, unit, targetOperator, targetValue }
 *   entities  : pilihan entitas sesuai peran [{ id: 'INSTITUSI' | uuid prodi, label }]
 *   academicYears : [{ id, name }] lama ke baru
 *   selected  : { entity, academicYearId }
 *   detail    : bar chart 6 indikator { hasData, source, achieved, total, status, indicators[], mou }
 *   trend     : [{ academicYear, values: { 'IND-1': angka | null, ... }, achieved | null }]  null = tampil "-"
 *   message   : pesan bila pengguna tidak boleh melihat data
 *   exportUrl : alamat ekspor Excel AMI (route modul-c.ekspor.ami); tidak dikirim saat tabel AMI belum ada (FE = data contoh)
 *   canViewCapaian : true untuk admin, wr, dekan, kaprodi (ModulCAccess). Bila false, detail = null & trend = [] (data capaian tidak dikirim)
 *   carryover : tab Naskah Carry-over { academicYear, previousAcademicYear, documents[{ ..., status }] }
 *               (kontrak resources/js/lib/modul-c/carryover.js); dikirim untuk semua peran yang membuka halaman
 *
 * Aksi:
 *   wire().call('muat', entity, academicYearId)        -> { ok, selected, detail, trend, carryover }   peran CAPAIAN_ROLES
 *   wire().call('bukti', kodeIndikator, entity, tahunId) -> { ok, indicator, source, documents[] }    peran CAPAIAN_ROLES (drawer)
 *     documents[].activities: bukti kegiatan naskah itu + IA turunannya (S5-04), bentuk entri bukti manfaat
 *     + naskahId, naskahType (jenis naskah sumber), naskahTitle
 *   wire().call('muatCarryover', entity, academicYearId) -> { ok, selected, carryover }               semua peran
 *   Ditolak karena peran: { ok: false, status: 403, message }
 *
 * Batas per peran (ProdiScope): admin/wr = institusi + semua prodi, dekan = prodi fakultasnya,
 * kaprodi/dosen = prodinya. Entitas di luar batas ditolak.
 */
class AmiAnalysisLivewire extends RoleScopedLivewire
{
    #[Locked]
    public string $role = 'admin';

    /** Pengguna login (halaman user); null di halaman admin = tidak dibatasi. */
    #[Locked]
    public ?string $actingUserId = null;

    protected function reactPage(): string
    {
        return 'modul-c/ami-analysis';
    }

    protected function reactProps(): array
    {
        $props = parent::reactProps();

        try {
            if (! Schema::hasTable('ami_results')) {
                return $props;
            }
        } catch (Throwable) {
            return $props;
        }

        $service = app(AmiAnalysisService::class);
        $message = app(ProdiScope::class)->message($this->actingUserId);
        $entities = $message === null ? $this->entities() : [];
        $selected = ['entity' => $entities[0]['id'] ?? null, 'academicYearId' => app(AcademicYearService::class)->currentId()];
        $ready = $selected['entity'] !== null && $selected['academicYearId'] !== null;
        $canView = $this->canViewCapaian();

        return [
            ...$props,
            'formulas' => $service->formulas(),
            'entities' => $entities,
            'academicYears' => $service->academicYears(),
            'selected' => $selected,
            'canViewCapaian' => $canView,
            // Data capaian hanya dikirim ke Admin.
            'detail' => $canView && $ready ? $service->detail($selected['entity'], $selected['academicYearId']) : null,
            'trend' => $canView && $selected['entity'] !== null ? $service->trend($selected['entity']) : [],
            'carryover' => $ready ? $service->carryover($selected['entity'], $selected['academicYearId']) : null,
            'message' => $message,
            'exportUrl' => route('modul-c.ekspor.ami', [], false),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    #[Renderless]
    public function muat(mixed $entity, mixed $academicYearId, AmiAnalysisService $service): array
    {
        if (! $this->canViewCapaian()) {
            return $this->forbidden('muat', $entity);
        }
        if ($error = $this->check($entity, $academicYearId, $service)) {
            return $error;
        }

        return [
            'ok' => true,
            'selected' => ['entity' => $entity, 'academicYearId' => (int) $academicYearId],
            'detail' => $service->detail($entity, (int) $academicYearId),
            'trend' => $service->trend($entity),
            'carryover' => $service->carryover($entity, (int) $academicYearId),
        ];
    }

    /**
     * Tab Naskah Carry-over: boleh untuk semua peran yang membuka halaman (dalam batas prodinya).
     *
     * @return array<string, mixed>
     */
    #[Renderless]
    public function muatCarryover(mixed $entity, mixed $academicYearId, AmiAnalysisService $service): array
    {
        if ($error = $this->check($entity, $academicYearId, $service)) {
            return $error;
        }

        return [
            'ok' => true,
            'selected' => ['entity' => $entity, 'academicYearId' => (int) $academicYearId],
            'carryover' => $service->carryover($entity, (int) $academicYearId),
        ];
    }

    /**
     * Drawer drill-down bukti satu indikator.
     *
     * @return array<string, mixed>
     */
    #[Renderless]
    public function bukti(mixed $code, mixed $entity, mixed $academicYearId, AmiAnalysisService $service): array
    {
        if (! $this->canViewCapaian()) {
            return $this->forbidden('bukti', $entity);
        }
        if ($error = $this->check($entity, $academicYearId, $service)) {
            return $error;
        }

        $indicator = collect($service->formulas())->firstWhere('code', $code);
        if ($indicator === null) {
            return ['ok' => false, 'message' => 'Indikator tidak dikenal.'];
        }

        return ['ok' => true, 'indicator' => $indicator, ...$service->evidence($entity, (int) $academicYearId, (string) $code)];
    }

    /**
     * @return array{ok: false, message: string}|null
     */
    private function check(mixed $entity, mixed $academicYearId, AmiAnalysisService $service): ?array
    {
        if ($message = app(ProdiScope::class)->message($this->actingUserId)) {
            return ['ok' => false, 'message' => $message];
        }
        if (! is_string($entity) || ! in_array($entity, array_column($this->entities(), 'id'), true)) {
            return ['ok' => false, 'message' => 'Anda tidak memiliki akses ke data ini.'];
        }
        if (filter_var($academicYearId, FILTER_VALIDATE_INT) === false || ! in_array((int) $academicYearId, array_column($service->academicYears(), 'id'), true)) {
            return ['ok' => false, 'message' => 'Tahun akademik tidak ditemukan.'];
        }

        return null;
    }

    private function canViewCapaian(): bool
    {
        return app(ModulCAccess::class)->canViewCapaian($this->actingUserId, $this->role);
    }

    /**
     * Ditolak karena peran: dicatat ke audit_logs (H5), dan pesannya ditampilkan di halaman (keputusan PM 13/12).
     *
     * @return array{ok: false, status: 403, message: string}
     */
    private function forbidden(string $action, mixed $entity): array
    {
        app(ModulCAccess::class)->recordDenied($this->actingUserId, 'ami_results', $action, $entity);

        return ['ok' => false, 'status' => 403, 'message' => ModulCAccess::CAPAIAN_MESSAGE];
    }

    /**
     * @return list<array{id: string, label: string}>
     */
    private function entities(): array
    {
        return app(AmiAnalysisService::class)->entities(app(ProdiScope::class)->allowedProgramIds($this->actingUserId));
    }
}
