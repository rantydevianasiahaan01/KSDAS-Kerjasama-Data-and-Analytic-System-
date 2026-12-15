<?php

namespace App\Livewire\Ksdas\ModulC;

use App\Livewire\Ksdas\RoleScopedLivewire;
use App\Services\ModulC\AcademicYearService;
use App\Services\ModulC\AmiCalculationService;
use App\Services\ModulC\AmiService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\WithFileUploads;
use Throwable;

/**
 * Impor data perhitungan SPMI/AMI dari Excel (S4-04). Admin saja.
 *
 * Dari React lewat useWire():
 *   1. wire().upload('berkas', file, onSelesai, onGagal, onProgres)
 *   2. wire().call('periksa')  -> pratinjau: baris baru / ditimpa / error, tanpa menyimpan
 *   3. wire().call('simpan')   -> menyimpan bila tidak ada error; data lama ditimpa
 *   wire().call('batal')       -> membuang file yang sudah diunggah
 *
 * Hasil:
 *   periksa : { ok: true, preview: { fileErrors, rows, counts } }
 *   simpan  : { ok: true, counts }  atau  { ok: false, message, preview? }
 *
 * Template & ekspor: GET /modul-c/ami/template, GET /modul-c/ekspor/ami.
 *
 * Kalkulasi otomatis dari data naskah (S5-02):
 *   wire().call('hitung', academicYearId)   // null = tahun akademik berjalan
 *   -> { ok: true, result: { academicYear, entities: [{ lingkup, kode, name, raw, achieved, total, status }], carryovers } }
 * Juga berjalan terjadwal: php artisan ami:hitung (lihat routes/console.php).
 */
class AmiImportLivewire extends RoleScopedLivewire
{
    use WithFileUploads;

    public const MAX_FILE_KB = 5120;

    #[Locked]
    public string $role = 'admin';

    /** Admin yang membuka halaman (id di tabel users), dicatat sebagai calculated_by saat impor dan hitung (M4). */
    #[Locked]
    public ?string $actingUserId = null;

    /** File .xlsx yang sudah diunggah sementara oleh Livewire. */
    public $berkas = null;

    protected function reactPage(): string
    {
        return 'modul-c/ami-import';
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

        return [
            ...$props,
            'canImport' => $this->isAdmin(),
            'indicators' => app(AmiService::class)->indicators()->values()->map(fn ($indicator) => [
                'code' => $indicator->code,
                'name' => $indicator->name,
                'unit' => $indicator->unit,
                'targetOperator' => $indicator->target_operator,
                'targetValue' => $indicator->target_value !== null ? (float) $indicator->target_value : null,
            ])->all(),
            'academicYears' => DB::table('academic_years')->orderBy('start_date')->get(['id', 'name'])->all(),
            'templateUrl' => route('modul-c.ami.template'),
            'exportUrl' => route('modul-c.ekspor.ami'),
            'maxFileKb' => self::MAX_FILE_KB,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    #[Renderless]
    public function periksa(AmiService $service): array
    {
        if ($error = $this->guard()) {
            return $error;
        }

        return ['ok' => true, 'preview' => $service->inspect($this->berkas->getRealPath())];
    }

    /**
     * File dibaca ulang saat menyimpan, jadi yang tersimpan selalu isi file yang diunggah.
     *
     * @return array<string, mixed>
     */
    #[Renderless]
    public function simpan(AmiService $service): array
    {
        if ($error = $this->guard()) {
            return $error;
        }

        $preview = $service->inspect($this->berkas->getRealPath());
        if ($preview['fileErrors'] !== [] || $preview['counts']['error'] > 0) {
            return ['ok' => false, 'message' => 'Perbaiki baris yang error terlebih dahulu. Tidak ada data yang disimpan.', 'preview' => $preview];
        }

        $service->import($preview, $this->actingUserId);
        $this->reset('berkas');

        return ['ok' => true, 'counts' => $preview['counts']];
    }

    #[Renderless]
    public function batal(): array
    {
        $this->reset('berkas');

        return ['ok' => true];
    }

    /**
     * Endpoint kalkulasi otomatis 6 indikator AMI dari data naskah (S5-02). Admin saja.
     * Tanpa tahun = tahun akademik berjalan (dibuat otomatis bila belum ada). Hasil lama prodi + tahun itu ditimpa (sumber KALKULASI).
     *
     * @return array<string, mixed>
     */
    #[Renderless]
    public function hitung(mixed $academicYearId, AmiCalculationService $calculator, AcademicYearService $years): array
    {
        if (! $this->isAdmin()) {
            return ['ok' => false, 'message' => 'Hanya admin yang dapat menghitung data AMI.'];
        }

        $years->ensureUntilCurrent();
        if ($academicYearId === null || $academicYearId === '') {
            $academicYearId = $years->currentId();
        }
        if (filter_var($academicYearId, FILTER_VALIDATE_INT) === false || ! DB::table('academic_years')->where('id', (int) $academicYearId)->exists()) {
            return ['ok' => false, 'message' => 'Tahun akademik tidak ditemukan.'];
        }

        return ['ok' => true, 'result' => $calculator->calculate((int) $academicYearId, $this->actingUserId)];
    }

    private function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * @return array{ok: false, message: string}|null
     */
    private function guard(): ?array
    {
        if (! $this->isAdmin()) {
            return ['ok' => false, 'message' => 'Hanya admin yang dapat mengimpor data AMI.'];
        }

        $validator = Validator::make(
            ['berkas' => $this->berkas],
            ['berkas' => ['required', 'file', 'mimes:xlsx', 'max:'.self::MAX_FILE_KB]],
            [
                'berkas.required' => 'Unggah file Excel terlebih dahulu.',
                'berkas.file' => 'Unggah file Excel terlebih dahulu.',
                'berkas.mimes' => 'File harus berformat .xlsx.',
                'berkas.max' => 'Ukuran file maksimal 5 MB.',
            ],
        );

        return $validator->fails() ? ['ok' => false, 'message' => $validator->errors()->first('berkas')] : null;
    }
}
