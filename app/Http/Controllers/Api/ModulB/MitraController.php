<?php

namespace App\Http\Controllers\Api\ModulB;

use App\Http\Requests\ModulB\StoreMitraRequest;
use App\Http\Requests\ModulB\UpdateMitraRequest;
use App\Http\Resources\ModulB\MitraResource;
use App\Models\ModulB\Mitra;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MitraController extends ModulBController
{
    public function index(Request $request): JsonResponse
    {
        $query = Mitra::query();

        if ($request->filled('asal_mitra')) {
            $query->where('asal_mitra', $request->string('asal_mitra')->toString());
        }

        if ($request->filled('bidang_mitra')) {
            $query->where('bidang_mitra', $request->string('bidang_mitra')->toString());
        }

        $q = trim((string) $request->query('q', ''));
        if ($q !== '') {
            $query->where(function ($sub) use ($q): void {
                $sub->where('nama', 'ILIKE', '%' . $q . '%')
                    ->orWhereRaw('similarity(nama, ?) > 0.2', [$q]);
            })->orderByRaw('similarity(nama, ?) DESC', [$q]);
        }

        $query->orderBy('nama');

        $perPage = max(1, min(100, (int) $request->query('per_page', 15)));
        $paginator = $query->paginate($perPage);

        return $this->paginated($paginator, MitraResource::class, 'Daftar mitra berhasil diambil.');
    }

    public function store(StoreMitraRequest $request): JsonResponse
    {
        $mitra = Mitra::create($request->validated());

        return $this->success(
            (new MitraResource($mitra->refresh()))->resolve(),
            'Mitra berhasil ditambahkan.',
            201
        );
    }

    public function show(int $id): JsonResponse
    {
        $mitra = Mitra::findOrFail($id);

        return $this->success(
            (new MitraResource($mitra))->resolve(),
            'Detail mitra berhasil diambil.'
        );
    }

    public function update(UpdateMitraRequest $request, int $id): JsonResponse
    {
        $mitra = Mitra::findOrFail($id);
        $mitra->fill($request->validated());
        $mitra->save();

        return $this->success(
            (new MitraResource($mitra->refresh()))->resolve(),
            'Mitra berhasil diperbarui.'
        );
    }

    public function destroy(int $id): JsonResponse
    {
        $mitra = Mitra::findOrFail($id);
        $mitra->delete();

        return $this->success(null, 'Mitra berhasil dihapus.');
    }
}
