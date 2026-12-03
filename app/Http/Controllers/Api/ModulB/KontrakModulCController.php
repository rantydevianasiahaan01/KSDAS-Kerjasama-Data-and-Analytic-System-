<?php

namespace App\Http\Controllers\Api\ModulB;

use App\Http\Resources\ModulB\KontrakModulCResource;
use App\Models\ModulB\VNaskahUntukModulC;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KontrakModulCController extends ModulBController
{
    public function index(Request $request): JsonResponse
    {
        $query = VNaskahUntukModulC::query();

        if ($request->filled('jenis')) {
            $query->where('jenis', $request->string('jenis')->toString());
        }

        if ($request->filled('status_terkini')) {
            $query->where('status_terkini', $request->string('status_terkini')->toString());
        }

        if ($request->filled('tingkat')) {
            $query->where('tingkat', $request->string('tingkat')->toString());
        }

        if ($request->filled('asal_mitra')) {
            $query->where('asal_mitra', $request->string('asal_mitra')->toString());
        }

        if ($request->filled('bidang_mitra')) {
            $query->where('bidang_mitra', $request->string('bidang_mitra')->toString());
        }

        if ($request->has('is_magang') && $request->query('is_magang') !== '') {
            $query->where('is_magang', filter_var($request->query('is_magang'), FILTER_VALIDATE_BOOLEAN));
        }

        $query->orderByDesc('id');

        $perPage = max(1, min(200, (int) $request->query('per_page', 50)));
        $paginator = $query->paginate($perPage);

        return $this->paginated(
            $paginator,
            KontrakModulCResource::class,
            'Data kontrak Modul C (KA-B05) berhasil diambil.'
        );
    }

    public function perbaruiStatus(): JsonResponse
    {
        $result = DB::selectOne('SELECT fn_perbarui_status_naskah() AS jumlah');
        $jumlah = (int) ($result->jumlah ?? 0);

        return $this->success([
            'jumlah_diperbarui' => $jumlah,
            'dijalankan_pada' => now()->toDateTimeString(),
        ], "Fungsi fn_perbarui_status_naskah() berhasil dijalankan ({$jumlah} naskah diperbarui).");
    }
}
