<?php

namespace App\Http\Controllers\Api\ModulB;

use App\Http\Requests\ModulB\EksekusiImporRequest;
use App\Http\Requests\ModulB\PratinjauImporRequest;
use App\Http\Resources\ModulB\ImporBatchResource;
use App\Models\ModulB\ImporBatch;
use App\Services\ModulB\ImporService;
use App\Services\ModulB\PenggunaContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ImporController extends ModulBController
{
    public function __construct(
        protected ImporService $imporService,
        protected PenggunaContext $penggunaContext,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = ImporBatch::query();

        if ($request->filled('jenis')) {
            $query->where('jenis', $request->string('jenis')->toString());
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        $query->orderByDesc('id');

        $perPage = max(1, min(100, (int) $request->query('per_page', 15)));
        $paginator = $query->paginate($perPage);

        return $this->paginated($paginator, ImporBatchResource::class, 'Daftar batch impor berhasil diambil.');
    }

    public function pratinjau(PratinjauImporRequest $request): JsonResponse
    {
        $penggunaId = $this->penggunaContext->resolveId($request);
        $batch = $this->imporService->pratinjau(
            $request->file('file'),
            $request->validated('jenis'),
            $penggunaId
        );

        return $this->success(
            (new ImporBatchResource($batch))->resolve(),
            'Pratinjau impor berhasil dibuat.',
            201
        );
    }

    public function show(int $batchId): JsonResponse
    {
        $batch = ImporBatch::with('baris')->findOrFail($batchId);

        return $this->success(
            (new ImporBatchResource($batch))->resolve(),
            'Detail batch impor berhasil diambil.'
        );
    }

    public function eksekusi(EksekusiImporRequest $request, int $batchId): JsonResponse
    {
        $batch = ImporBatch::findOrFail($batchId);
        $penggunaId = $this->penggunaContext->resolveId($request);

        $executed = $this->imporService->eksekusi(
            $batch,
            $request->validated('mode_impor'),
            $penggunaId
        );

        return $this->success(
            (new ImporBatchResource($executed))->resolve(),
            'Impor data berhasil dieksekusi.'
        );
    }

    public function batal(int $batchId): JsonResponse
    {
        $batch = ImporBatch::findOrFail($batchId);
        $cancelled = $this->imporService->batal($batch);

        return $this->success(
            (new ImporBatchResource($cancelled))->resolve(),
            'Batch impor berhasil dibatalkan.'
        );
    }
}
