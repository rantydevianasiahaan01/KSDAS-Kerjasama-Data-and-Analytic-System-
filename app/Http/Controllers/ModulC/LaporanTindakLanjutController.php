<?php

namespace App\Http\Controllers\ModulC;

use App\Http\Controllers\Controller;
use App\Models\EvidenceFileModel;
use App\Services\ModulC\BenefitEvidenceService;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Unduh PDF laporan tindak lanjut (US-2.15). File disimpan di disk privat,
 * jadi hanya bisa diambil lewat route ini.
 *
 * Fase 1 mengikuti route preview (tanpa login). Saat SSO dipakai, pindahkan
 * route ini ke grup middleware check.auth.
 */
class LaporanTindakLanjutController extends Controller
{
    public function download(string $evidenceId, BenefitEvidenceService $service): StreamedResponse
    {
        $file = EvidenceFileModel::findOrFail($evidenceId);
        abort_unless($service->isReport($file), 404);

        $disk = Storage::disk(BenefitEvidenceService::DISK);
        abort_unless($disk->exists($file->file_url), 404);

        return $disk->download($file->file_url, $file->file_name, ['Content-Type' => 'application/pdf']);
    }
}
