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

    /** Laporan tindak lanjut hanya untuk naskah turunan pelaksanaan. */
    public const REPORT_DOCUMENT_TYPES = ['PKS', 'IA'];

    public const DISK = 'local';

    public const REPORT_DIRECTORY = 'modul-c/laporan-tindak-lanjut';

    /**
     * @return list<array{id: int, type: string, title: string, partner: string, canUploadReport: bool}>
     */
    public function documents(): array
    {
        return DB::table('naskah as n')
            ->leftJoin('mitra as m', 'm.mitra_id', '=', 'n.mitra_id')
            ->orderByDesc('n.tgl_mulai')
            ->orderByDesc('n.naskah_id')
            ->get(['n.naskah_id', 'n.jenis', 'n.judul', 'm.nama'])
            ->map(fn ($row) => [
                'id' => (int) $row->naskah_id,
                'type' => $row->jenis,
                'title' => $row->judul,
                'partner' => $row->nama ?? '-',
                'canUploadReport' => $this->canHaveReport($row->jenis),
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

    public function documentType(int $naskahId): ?string
    {
        return DB::table('naskah')->where('naskah_id', $naskahId)->value('jenis');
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
            'report' => $report ? [
                'id' => $report->id,
                'name' => $report->file_name,
                'size' => $report->ukuran,
                'url' => route('modul-c.laporan.unduh', $report->id),
            ] : null,
        ];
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
    private function deleteFiles(array $paths): void
    {
        if ($paths !== []) {
            Storage::disk(self::DISK)->delete($paths);
        }
    }
}
