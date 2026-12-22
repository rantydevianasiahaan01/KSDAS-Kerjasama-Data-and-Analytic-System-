<?php

namespace App\Livewire\Ksdas\ModulC;

use App\Livewire\Ksdas\RoleScopedLivewire;
use App\Models\BenefitModel;
use App\Services\ModulC\BenefitEvidenceService;
use App\Services\ModulC\LoginUser;
use App\Services\ModulC\ModulCAccess;
use App\Services\ModulC\ProdiScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator as ValidatorInstance;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\WithFileUploads;
use Throwable;

/**
 * Backend panel "Manfaat & bukti pendukung" (US-2.15, S4-02).
 *
 * Dipanggil dari React lewat useWire():
 *   wire().call('simpan', { documentId, date, type, description, link })
 *   wire().call('ubah', id, { date, type, description, link, removeReport })
 *   wire().call('hapus', id)
 * PDF laporan tindak lanjut diunggah lebih dulu:
 *   wire().upload('laporanPdf', file, onSelesai, onGagal, onProgres)
 * lalu panggil simpan/ubah seperti biasa; file ikut diproses.
 *
 * Setiap aksi mengembalikan:
 *   berhasil : { ok: true, entry }   (hapus: { ok: true })
 *   gagal    : { ok: false, message, errors: { field: pesan } }
 *   ditolak karena bukan admin: { ok: false, status: 403, message, errors: {} } (pesan, bukan HTTP 403; keputusan 14/12)
 *   field    : documentId, date, type, description, link, report
 *
 * S5-04: bukti kegiatan dan PDF hanya boleh di naskah IA (documents[].canAddEvidence).
 * Entri lama di naskah lain punya editable = false: hanya bisa dibaca atau dihapus.
 */
class BenefitEvidenceLivewire extends RoleScopedLivewire
{
    use WithFileUploads;

    public const MAX_REPORT_KB = 10240;

    /** Dikunci agar peran tidak bisa diganti dari browser lewat request Livewire. */
    #[Locked]
    public string $role = 'admin';

    /**
     * Pengguna login untuk batas unduhan PDF (null = tidak dibatasi, mis. admin). Dikunci seperti $role.
     * Diisi ModulCPageController::benefitEvidence dengan LoginUser::scopeUserId().
     */
    #[Locked]
    public ?string $actingUserId = null;

    /** PDF laporan tindak lanjut yang sudah diunggah sementara oleh Livewire. */
    public $laporanPdf = null;

    protected function reactPage(): string
    {
        return 'modul-c/benefit-evidence';
    }

    protected function reactProps(): array
    {
        $props = parent::reactProps();

        // Tanpa database (mis. .env pilihan A), React tetap memakai data mock.
        if (! $this->databaseReady()) {
            return $props;
        }

        $service = app(BenefitEvidenceService::class);

        return [
            ...$props,
            'documents' => $service->documents(),
            'entries' => $service->entries(),
            'canEdit' => $this->canManage(),
            'maxReportKb' => self::MAX_REPORT_KB,
            'downloadableDocumentIds' => $this->downloadableDocumentIds(),
        ];
    }

    /**
     * BUG-C-004: id naskah yang PDF laporannya boleh diunduh pengguna ini (null = semua naskah).
     * Aturannya sama dengan LaporanTindakLanjutController::download → ProdiScope::allowsNaskah (keputusan N22):
     * admin/wr = semua; kaprodi/dekan = naskah prodinya (naskah_prodi); tanpa jabatan atau nonaktif = tidak ada.
     * Hanya untuk tampilan (tombol Unduh disembunyikan); penolakan 403 tetap dilakukan di route unduhan.
     *
     * @return list<int>|null
     */
    private function downloadableDocumentIds(): ?array
    {
        $allowed = app(ProdiScope::class)->allowedProgramIds($this->actingUserId);
        if ($allowed === null || $allowed === []) {
            return $allowed;
        }

        return DB::table('naskah_prodi')
            ->whereIn('prodi_id', $allowed)
            ->distinct()
            ->orderBy('naskah_id')
            ->pluck('naskah_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    #[Renderless]
    public function simpan(array $data, BenefitEvidenceService $service): array
    {
        if (! $this->canManage()) {
            return $this->forbidden('simpan');
        }

        $input = [...$this->normalize($data), 'documentId' => $data['documentId'] ?? null];

        $validator = Validator::make(
            [...$input, 'report' => $this->laporanPdf],
            [
                'documentId' => ['required', 'integer', Rule::exists('naskah', 'id')],
                ...$this->rules(),
            ],
            $this->messages(),
        );
        $validator->after(function (ValidatorInstance $validator) use ($input, $service) {
            if ($validator->errors()->has('documentId')) {
                return;
            }
            $type = $service->documentType((int) $input['documentId']);
            if (! $service->canHaveEvidence($type)) {
                $validator->errors()->add('documentId', BenefitEvidenceService::PLACEMENT_MESSAGE);
            } elseif ($this->laporanPdf !== null && ! $service->canHaveReport($type)) {
                $validator->errors()->add('report', BenefitEvidenceService::REPORT_PLACEMENT_MESSAGE);
            }
        });

        if ($validator->fails()) {
            return $this->invalid($validator);
        }

        $input['documentId'] = (int) $input['documentId'];
        $benefit = $service->create($input, $this->laporanPdf, $this->currentUserId());
        $this->reset('laporanPdf');

        return ['ok' => true, 'entry' => $service->toEntry($benefit)];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    #[Renderless]
    public function ubah(string $id, array $data, BenefitEvidenceService $service): array
    {
        if (! $this->canManage()) {
            return $this->forbidden('ubah', $id);
        }

        $benefit = $this->findBenefit($id);
        if (! $benefit) {
            return $this->notFound();
        }
        // Entri lama di naskah non-IA terkunci: hanya bisa dibaca atau dihapus.
        if (! $service->canHaveEvidence($service->documentType($benefit->naskah_id))) {
            return ['ok' => false, 'message' => BenefitEvidenceService::PLACEMENT_MESSAGE.' Entri ini hanya dapat dihapus.', 'errors' => []];
        }

        $input = $this->normalize($data);
        $validator = Validator::make([...$input, 'report' => $this->laporanPdf], $this->rules(), $this->messages());
        $validator->after(function (ValidatorInstance $validator) use ($benefit, $service) {
            if ($this->laporanPdf !== null && ! $service->canHaveReport($service->documentType($benefit->naskah_id))) {
                $validator->errors()->add('report', BenefitEvidenceService::REPORT_PLACEMENT_MESSAGE);
            }
        });

        if ($validator->fails()) {
            return $this->invalid($validator);
        }

        $benefit = $service->update($benefit, $input, $this->laporanPdf, (bool) ($data['removeReport'] ?? false), $this->currentUserId());
        $this->reset('laporanPdf');

        return ['ok' => true, 'entry' => $service->toEntry($benefit)];
    }

    /**
     * @return array<string, mixed>
     */
    #[Renderless]
    public function hapus(string $id, BenefitEvidenceService $service): array
    {
        if (! $this->canManage()) {
            return $this->forbidden('hapus', $id);
        }

        $benefit = $this->findBenefit($id);
        if (! $benefit) {
            return $this->notFound();
        }

        $service->delete($benefit);

        return ['ok' => true];
    }

    /**
     * Fase 1: peran berasal dari route preview (admin/user) dan dikunci.
     * Saat login SSO dipakai, ganti dengan pengecekan hak akses pengguna.
     */
    private function canManage(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * created_by/updated_by mengacu ke tabel users. Pengguna SSO yang belum
     * tercatat di sana disimpan sebagai NULL agar foreign key tidak gagal.
     */
    private function currentUserId(): ?string
    {
        $auth = request()->attributes->get('auth');
        $id = is_object($auth) ? ($auth->id ?? null) : null;

        return is_string($id) && Str::isUuid($id) && DB::table('users')->where('id', $id)->exists() ? $id : null;
    }

    private function databaseReady(): bool
    {
        try {
            return Schema::hasTable('benefits');
        } catch (Throwable) {
            return false;
        }
    }

    private function findBenefit(string $id): ?BenefitModel
    {
        return Str::isUuid($id) ? BenefitModel::with('evidenceFiles')->find($id) : null;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{date: string, type: string, description: string, link: ?string}
     */
    private function normalize(array $data): array
    {
        $text = fn (string $key) => is_string($data[$key] ?? null) ? trim($data[$key]) : '';
        $link = $text('link');

        return [
            'date' => $text('date'),
            'type' => $text('type'),
            'description' => $text('description'),
            'link' => $link === '' ? null : $link,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'type' => ['required', Rule::in(BenefitEvidenceService::TYPES)],
            'description' => ['required', 'string', 'max:5000'],
            'link' => ['nullable', 'string', 'max:2048', 'url:http,https'],
            'report' => ['nullable', 'file', 'mimes:pdf', 'max:'.self::MAX_REPORT_KB],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'documentId.required' => 'Naskah wajib dipilih.',
            'documentId.integer' => 'Naskah tidak ditemukan.',
            'documentId.exists' => 'Naskah tidak ditemukan.',
            'date.required' => 'Tanggal wajib diisi.',
            'date.date_format' => 'Format tanggal tidak valid.',
            'type.required' => 'Jenis manfaat wajib dipilih.',
            'type.in' => 'Jenis manfaat tidak dikenal.',
            'description.required' => 'Deskripsi wajib diisi.',
            'description.max' => 'Deskripsi maksimal 5000 karakter.',
            'link.max' => 'Link terlalu panjang.',
            'link.url' => 'Link harus diawali http:// atau https://.',
            'report.file' => 'Laporan harus berupa file.',
            'report.mimes' => 'Laporan harus berupa file PDF.',
            'report.max' => 'Ukuran laporan maksimal 10 MB.',
        ];
    }

    /**
     * @return array{ok: false, message: string, errors: array<string, string>}
     */
    private function invalid(ValidatorInstance $validator): array
    {
        return [
            'ok' => false,
            'message' => 'Periksa kembali isian Anda.',
            'errors' => collect($validator->errors()->messages())->map(fn (array $messages) => $messages[0])->all(),
        ];
    }

    /**
     * Penolakan berupa pesan dengan status 403 (pola sama dengan komentar naskah, H9) dan dicatat ke audit_logs (N11).
     *
     * @return array{ok: false, status: 403, message: string, errors: array<string, string>}
     */
    private function forbidden(string $action, ?string $benefitId = null): array
    {
        app(ModulCAccess::class)->recordDenied(LoginUser::from(request())->id, 'benefits', $action, $benefitId);

        return ['ok' => false, 'status' => 403, 'message' => 'Hanya admin yang dapat mengubah bukti manfaat.', 'errors' => []];
    }

    private function notFound(): array
    {
        return ['ok' => false, 'message' => 'Entri tidak ditemukan.', 'errors' => []];
    }
}
