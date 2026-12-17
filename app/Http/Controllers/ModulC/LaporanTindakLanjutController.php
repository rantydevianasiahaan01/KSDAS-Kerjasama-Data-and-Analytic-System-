<?php

namespace App\Http\Controllers\ModulC;

use App\Http\Controllers\Controller;
use App\Models\BenefitModel;
use App\Models\EvidenceFileModel;
use App\Services\ModulC\BenefitEvidenceService;
use App\Services\ModulC\LoginUser;
use App\Services\ModulC\ModulCAccess;
use App\Services\ModulC\ProdiScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Unduh PDF laporan tindak lanjut (US-2.15). File disimpan di disk privat,
 * jadi hanya bisa diambil lewat route ini (wajib login, grup check.auth).
 *
 * Batasnya per peran dari ProdiScope, sama dengan halaman Analisis (keputusan N22): admin dan pejabat
 * (Rektor, WR1, WR2) semua naskah, dekan naskah fakultasnya, kaprodi naskah prodinya. Akun yang tidak
 * dikenal atau dinonaktifkan ditolak (H7). Penolakan dicatat ke audit_logs (N11). Aturan unduh naskah Modul A tidak dipakai di sini.
 */
class LaporanTindakLanjutController extends Controller
{
    public const OUT_OF_SCOPE_MESSAGE = 'Laporan ini milik naskah di luar prodi atau fakultas Anda.';

    public function download(Request $request, string $evidenceId, BenefitEvidenceService $service, ProdiScope $scope): StreamedResponse
    {
        $file = EvidenceFileModel::findOrFail($evidenceId);
        abort_unless($service->isReport($file), 404);

        $naskahId = (int) BenefitModel::whereKey($file->benefit_id)->value('naskah_id');
        $userId = LoginUser::from($request)->scopeUserId();
        if (! $scope->allowsNaskah($userId, $naskahId)) {
            app(ModulCAccess::class)->recordDenied($userId, 'evidence_files', 'unduh laporan', $evidenceId);
            abort(403, $scope->message($userId) ?? self::OUT_OF_SCOPE_MESSAGE);
        }

        $disk = Storage::disk(BenefitEvidenceService::DISK);
        abort_unless($disk->exists($file->file_url), 404);

        $sha256 = hash('sha256', (string) $disk->get($file->file_url));

        return $disk->download($file->file_url, $file->file_name, [
            'Content-Type' => 'application/pdf',
            'X-Content-SHA256' => $sha256,
            'X-Integrity-Algorithm' => 'SHA-256',
        ]);
    }
}
