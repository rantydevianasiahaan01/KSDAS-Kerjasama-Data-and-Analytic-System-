<?php

namespace App\Http\Controllers\Api\ModulB;

use App\Http\Requests\ModulB\StoreAdendumRequest;
use App\Http\Resources\ModulB\AdendumResource;
use App\Models\ModulB\Adendum;
use App\Models\ModulB\Naskah;
use App\Models\ModulB\VNaskah;
use App\Services\ModulB\NaskahService;
use App\Services\ModulB\PenggunaContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdendumController extends ModulBController
{
    public function __construct(
        protected NaskahService $naskahService,
        protected PenggunaContext $penggunaContext,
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

        return $this->success(
            (new AdendumResource($adendum))->resolve(),
            'Adendum berhasil ditambahkan.',
            201
        );
    }

    public function unduhPdf(int $id): StreamedResponse|JsonResponse
    {
        $adendum = Adendum::findOrFail($id);

        if (! $adendum->berkas_pdf_path || ! Storage::disk('local')->exists($adendum->berkas_pdf_path)) {
            return $this->error('Berkas PDF adendum tidak ditemukan.', 404);
        }

        $filename = "adendum-{$adendum->id}.pdf";

        return Storage::disk('local')->download($adendum->berkas_pdf_path, $filename);
    }
}
