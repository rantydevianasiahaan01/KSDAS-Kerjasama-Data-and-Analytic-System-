<?php

namespace App\Http\Controllers\Api\ModulB;

use App\Http\Requests\ModulB\StoreAdendumRequest;
use App\Http\Resources\ModulB\AdendumResource;
use App\Models\ModulB\Adendum;
use App\Models\ModulB\Naskah;
use App\Models\ModulB\VNaskah;
use App\Services\AuditLogService;
use App\Services\ModulB\NaskahService;
use App\Services\ModulB\PenggunaContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdendumController extends ModulBController
{
    public function __construct(
        protected NaskahService $naskahService,
        protected PenggunaContext $penggunaContext,
        protected AuditLogService $auditLog,
    ) {}

    public function index(int $naskahId): JsonResponse
    {
        $naskah = Naskah::findOrFail($naskahId);
        $items = $naskah->adendum()->get();

        return $this->success(
            AdendumResource::collection($items)->resolve(),
            'Daftar adendum berhasil diambil.',
            200,
            ['total' => $items->count()]
        );
    }

    public function store(StoreAdendumRequest $request, int $naskahId): JsonResponse
    {
        $naskah = Naskah::findOrFail($naskahId);
        $viewRecord = VNaskah::find($naskah->id);
        $statusTerkini = $viewRecord?->status_terkini ?? $naskah->status;

        if ($statusTerkini !== 'Aktif') {
            return $this->error(
                'Adendum hanya dapat ditambahkan pada naskah yang masih berlaku (Aktif / Akan berakhir).',
                422
            );
        }

        $penggunaId = $this->penggunaContext->resolveId($request);
        $adendum = $this->naskahService->createAdendum(
            $naskah,
            $request->validated(),
            $penggunaId,
            $request->file('berkas_pdf')
        );

        $this->auditLog->record(
            $this->penggunaContext->resolveUserUuid($request, $penggunaId),
            'CREATE_ADENDUM',
            'adendum',
            (string) $adendum->id,
            null,
            [
                'naskah_id' => $naskah->id,
                'kode_dokumen' => $naskah->kode_dokumen,
                'jenis' => $naskah->jenis,
                'judul' => $naskah->judul,
                'nomor' => $adendum->nomor,
            ],
            $request->ip(),
        );

        return $this->success(
            (new AdendumResource($adendum))->resolve(),
            'Adendum berhasil ditambahkan.',
            201
        );
    }

    public function unduhPdf(Request $request, int $id): StreamedResponse|JsonResponse
    {
        $adendum = Adendum::findOrFail($id);

        if ($tolak = $this->tolakUnduhan($request, Naskah::findOrFail($adendum->naskah_id))) {
            return $tolak;
        }

        if (! $adendum->berkas_pdf_path || ! Storage::disk('local')->exists($adendum->berkas_pdf_path)) {
            return $this->error('Berkas PDF adendum tidak ditemukan.', 404);
        }

        $filename = "adendum-{$adendum->id}.pdf";

        $this->auditLog->record(
            $this->penggunaContext->resolveUserUuid($request),
            'DOWNLOAD_ADENDUM',
            'adendum',
            (string) $adendum->id,
            null,
            ['naskah_id' => $adendum->naskah_id, 'berkas' => $filename],
            $request->ip(),
        );

        return Storage::disk('local')->download($adendum->berkas_pdf_path, $filename);
    }
}
