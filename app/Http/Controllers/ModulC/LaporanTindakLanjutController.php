<?php

namespace App\Http\Controllers\ModulC;

use App\Http\Controllers\Controller;
use App\Models\BenefitModel;
use App\Models\EvidenceFileModel;
use App\Services\DocumentModuleAService;
use App\Services\ModulC\BenefitEvidenceService;
use App\Services\ModulC\LoginUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Unduh PDF laporan tindak lanjut (US-2.15). File disimpan di disk privat,
 * jadi hanya bisa diambil lewat route ini (wajib login, grup check.auth).
 *
 * Batas prodi berlaku saat mengunduh dokumen (keputusan 14/12) dan aturannya sama dengan unduhan naskah
 * Modul A (DocumentModuleAService::canDownload): admin, wr & pejabat semua naskah, dekan naskah fakultasnya,
 * kaprodi & dosen naskah prodinya, selain itu ditolak. Akun yang dinonaktifkan juga ditolak (H7).
 */
class LaporanTindakLanjutController extends Controller
{
    public function download(Request $request, string $evidenceId, BenefitEvidenceService $service, DocumentModuleAService $documents): StreamedResponse
    {
        $file = EvidenceFileModel::findOrFail($evidenceId);
        abort_unless($service->isReport($file), 404);

        $naskahId = (int) BenefitModel::whereKey($file->benefit_id)->value('naskah_id');
        // Status ikut dikirim: aturan Modul A menganggap naskah tanpa status sebagai Draft dan menolaknya.
        $naskah = (object) [
            'id' => $naskahId,
            'type' => $service->documentType($naskahId),
            'status' => DB::table('naskah')->where('id', $naskahId)->value('status'),
        ];
        $login = LoginUser::from($request);
        abort_unless(
            $login->isAdmin || (! $login->isDeactivated() && $documents->canDownload($naskah, 'pdf', $request->attributes->get('auth'))),
            403,
            'Anda tidak memiliki hak akses untuk mengunduh dokumen ini.',
        );

        $disk = Storage::disk(BenefitEvidenceService::DISK);
        abort_unless($disk->exists($file->file_url), 404);

        return $disk->download($file->file_url, $file->file_name, ['Content-Type' => 'application/pdf']);
    }
}
