<?php

namespace App\Services\ModulC;

use App\Models\BenefitModel;
use App\Models\EvidenceFileModel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Data panel "Manfaat & bukti pendukung" (US-2.15).
 *
 * Satu entri = satu baris benefits + paling banyak satu link bukti dan satu
 * PDF laporan tindak lanjut di evidence_files. Bentuk data untuk React
 * mengikuti resources/js/mocks/modul-c/benefit-evidence.js.
 */
class BenefitEvidenceService
{
    /** Sama dengan CHECK chk_benefits_type dan resources/js/lib/modul-c/benefits.js. */
    public const TYPES = ['MAGANG', 'FASILITAS', 'KUNJUNGAN', 'KULIAH_TAMU', 'RISET', 'BEASISWA', 'LAINNYA'];

    /**
     * S5-04: bukti kegiatan (entri manfaat & PDF laporan) hanya ditempatkan di naskah IA,
     * tempat kegiatan kerja sama dilaksanakan. Entri lama di naskah lain tetap terbaca,
     * tetapi tidak bisa diubah lagi (hanya dihapus).
     */
    public const EVIDENCE_DOCUMENT_TYPES = ['IA'];

    /** PDF laporan tindak lanjut mengikuti aturan yang sama. */
    public const REPORT_DOCUMENT_TYPES = self::EVIDENCE_DOCUMENT_TYPES;

    public const PLACEMENT_MESSAGE = 'Bukti kegiatan hanya dapat ditempatkan pada naskah IA.';

    public const REPORT_PLACEMENT_MESSAGE = 'Laporan tindak lanjut hanya untuk naskah IA.';

    public const DISK = 'local';

    public const REPORT_DIRECTORY = 'modul-c/laporan-tindak-lanjut';

    /**
     * canAddEvidence/canUploadReport: true hanya untuk naskah IA (S5-04).
     * evidenceDocumentIds: naskah yang buktinya ditampilkan saat naskah ini dipilih, yaitu naskah itu
     * sendiri dan semua IA turunannya (temuan H8). Aturannya sama dengan drawer bukti AMI.
     *
     * @return list<array{id: int, type: string, title: string, partner: string, canAddEvidence: bool, canUploadReport: bool, evidenceDocumentIds: list<int>}>
     */
    public function documents(): array
    {
        $rows = DB::table('naskah as n')
            ->leftJoin('mitra as m', 'm.id', '=', 'n.mitra_id')
            ->orderByDesc('n.tgl_mulai')
            ->orderByDesc('n.id')
            ->get(['n.id as naskah_id', 'n.jenis', 'n.judul', 'm.nama']);

        $parents = $rows->reject(fn ($row) => $this->canHaveEvidence($row->jenis))->pluck('naskah_id')->map(fn ($id) => (int) $id)->values()->all();
        $descendants = NaskahModulB::turunan($parents, self::EVIDENCE_DOCUMENT_TYPES)->groupBy('akar_id');

        return $rows
            ->map(fn ($row) => [
                'id' => (int) $row->naskah_id,
                'type' => $row->jenis,
                'title' => $row->judul,
                'partner' => $row->nama ?? '-',
                'canAddEvidence' => $this->canHaveEvidence($row->jenis),
                'canUploadReport' => $this->canHaveReport($row->jenis),
                'evidenceDocumentIds' => [
                    (int) $row->naskah_id,
                    ...$descendants->get($row->naskah_id, collect())->map(fn ($child) => (int) $child->naskah_id)->all(),
                ],
            ])
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function entries(): array
    {
        return BenefitModel::with('evidenceFiles')
            ->orderByDesc('tanggal_manfaat')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (BenefitModel $benefit) => $this->toEntry($benefit))
            ->all();
    }

    /** @var array<int, ?string> */
    private array $types = [];

    public function documentType(int $naskahId): ?string
    {
        return $this->types[$naskahId] ??= DB::table('naskah')->where('id', $naskahId)->value('jenis');
    }

    public function canHaveEvidence(?string $documentType): bool
    {
        return in_array($documentType, self::EVIDENCE_DOCUMENT_TYPES, true);
    }

    public function canHaveReport(?string $documentType): bool
    {
        return in_array($documentType, self::REPORT_DOCUMENT_TYPES, true);
    }

    /**
     * @param  array{documentId: int, date: string, type: string, description: string, link: ?string}  $data
     */
    public function create(array $data, ?UploadedFile $report, ?string $userId): BenefitModel
    {
        $stored = $report ? $this->storeReport($report) : null;

        try {
            return DB::transaction(function () use ($data, $stored, $userId) {
                $benefit = BenefitModel::create([
                    'naskah_id' => $data['documentId'],
                    'benefit_type' => $data['type'],
                    'description' => $data['description'],
                    'tanggal_manfaat' => $data['date'],
                    'created_by' => $userId,
                    'updated_by' => $userId,
                ]);

                $this->syncLink($benefit, $data['link'], $userId);
                if ($stored) {
                    $this->createReport($benefit, $stored, $userId);
                }

                return $benefit->load('evidenceFiles');
            });
        } catch (Throwable $e) {
            $this->deleteFiles($stored ? [$stored['path']] : []);
            throw $e;
        }
    }

    /**
     * @param  array{date: string, type: string, description: string, link: ?string}  $data
     * @param  bool  $removeReport  hapus PDF lama tanpa menggantinya
     */
    public function update(BenefitModel $benefit, array $data, ?UploadedFile $report, bool $removeReport, ?string $userId): BenefitModel
    {
        $stored = $report ? $this->storeReport($report) : null;
        $oldReports = $benefit->evidenceFiles->filter(fn (EvidenceFileModel $file) => $this->isReport($file));
        $replaceReport = $stored !== null || $removeReport;

        try {
            DB::transaction(function () use ($benefit, $data, $stored, $userId, $oldReports, $replaceReport) {
                $benefit->update([
                    'benefit_type' => $data['type'],
                    'description' => $data['description'],
                    'tanggal_manfaat' => $data['date'],
                    'updated_by' => $userId,
                ]);

                $this->syncLink($benefit, $data['link'], $userId);

                if ($replaceReport) {
                    EvidenceFileModel::whereKey($oldReports->modelKeys())->delete();
                    if ($stored) {
                        $this->createReport($benefit, $stored, $userId);
                    }
                }
            });
        } catch (Throwable $e) {
            $this->deleteFiles($stored ? [$stored['path']] : []);
            throw $e;
        }

        // File lama baru dihapus setelah database berhasil diperbarui.
        if ($replaceReport) {
            $this->deleteFiles($oldReports->pluck('file_url')->all());
        }

        return $benefit->load('evidenceFiles');
    }

    public function delete(BenefitModel $benefit): void
    {
        $paths = $benefit->evidenceFiles
            ->filter(fn (EvidenceFileModel $file) => ! $file->is_tautan)
            ->pluck('file_url')
            ->all();

        // Baris evidence_files ikut terhapus (ON DELETE CASCADE).
        $benefit->delete();
        $this->deleteFiles($paths);
    }

    /**
     * Bentuk entri untuk React.
     *
     * @return array{id: string, documentId: int, date: ?string, type: string, description: string, link: ?string,
     *   report: array{id: string, name: string, size: ?int, url: string}|null}
     */
    public function toEntry(BenefitModel $benefit): array
    {
        $link = $benefit->evidenceFiles->first(fn (EvidenceFileModel $file) => $this->isLink($file));
        $report = $benefit->evidenceFiles->first(fn (EvidenceFileModel $file) => $this->isReport($file));

        return [
            'id' => $benefit->id,
            'documentId' => $benefit->naskah_id,
            'date' => $benefit->tanggal_manfaat?->format('Y-m-d'),
            'type' => $benefit->benefit_type,
            'description' => $benefit->description,
            'link' => $link?->file_url,
            // false = entri lama di naskah non-IA: hanya bisa dibaca atau dihapus (S5-04).
            'editable' => $this->canHaveEvidence($this->documentType($benefit->naskah_id)),
            'report' => $report ? [
                'id' => $report->id,
                'name' => $report->file_name,
                'size' => $report->ukuran,
                'url' => route('modul-c.laporan.unduh', $report->id),
            ] : null,
        ];
    }

    /**
     * Path PDF bukti manfaat milik satu naskah yang tersimpan di disk. Dipakai saat naskah dihapus
     * (Modul B): baris evidence_files hilang lewat cascade, tetapi file di disk harus dihapus sendiri (QA B-06).
     *
     * @return list<string>
     */
    public function storedFilePathsOf(int $naskahId): array
    {
        return EvidenceFileModel::query()
            ->join('benefits', 'benefits.id', '=', 'evidence_files.benefit_id')
            ->where('benefits.naskah_id', $naskahId)
            ->where('evidence_files.is_tautan', false)
            ->pluck('evidence_files.file_url')
            ->filter()
            ->values()
            ->all();
    }

    public function isReport(EvidenceFileModel $file): bool
    {
        return ! $file->is_tautan && $file->jenis_bukti === EvidenceFileModel::JENIS_LAPORAN_TINDAK_LANJUT;
    }

    private function isLink(EvidenceFileModel $file): bool
    {
        return $file->is_tautan && $file->jenis_bukti === EvidenceFileModel::JENIS_BUKTI_PENDUKUNG;
    }

    /** Satu entri punya paling banyak satu link bukti; link kosong berarti dihapus. */
    private function syncLink(BenefitModel $benefit, ?string $link, ?string $userId): void
    {
        $query = $benefit->evidenceFiles()
            ->where('is_tautan', true)
            ->where('jenis_bukti', EvidenceFileModel::JENIS_BUKTI_PENDUKUNG);

        if ($link === null) {
            $query->delete();

            return;
        }

        $existing = $query->first();
        if ($existing) {
            $existing->update(['file_url' => $link, 'file_name' => 'Tautan bukti pendukung']);

            return;
        }

        $benefit->evidenceFiles()->create([
            'file_name' => 'Tautan bukti pendukung',
            'file_url' => $link,
            'jenis_bukti' => EvidenceFileModel::JENIS_BUKTI_PENDUKUNG,
            'is_tautan' => true,
            'uploaded_by' => $userId,
        ]);
    }

    /**
     * @param  array{path: string, name: string, size: int}  $stored
     */
    private function createReport(BenefitModel $benefit, array $stored, ?string $userId): void
    {
        $benefit->evidenceFiles()->create([
            'file_name' => $stored['name'],
            'file_url' => $stored['path'],
            'mime_type' => 'application/pdf',
            'jenis_bukti' => EvidenceFileModel::JENIS_LAPORAN_TINDAK_LANJUT,
            'is_tautan' => false,
            'ukuran' => $stored['size'],
            'uploaded_by' => $userId,
        ]);
    }

    /**
     * Nama file di disk dibuat acak; nama asli hanya disimpan untuk ditampilkan.
     *
     * @return array{path: string, name: string, size: int}
     */
    private function storeReport(UploadedFile $file): array
    {
        $path = $file->storeAs(self::REPORT_DIRECTORY, Str::uuid().'.pdf', self::DISK);
        if ($path === false) {
            throw new RuntimeException('Gagal menyimpan file laporan.');
        }

        $name = Str::limit(basename(str_replace('\\', '/', $file->getClientOriginalName())), 200, '') ?: 'laporan.pdf';

        return ['path' => $path, 'name' => $name, 'size' => (int) $file->getSize()];
    }

    /**
     * @param  list<string>  $paths
     */
    public function deleteFiles(array $paths): void
    {
        if ($paths !== []) {
            Storage::disk(self::DISK)->delete($paths);
        }
    }
}
