<?php

namespace App\Http\Controllers\Api\ModulB;

use App\Services\ModulB\ReferensiPenandatanganService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReferensiController extends ModulBController
{
    /**
     * Audit B10 / US-2.9: pejabat IT Del dari Modul A untuk pilihan penandatangan.
     * ?tanggal=YYYY-MM-DD = pejabat yang menjabat pada tanggal itu (bawaan: hari ini).
     * Hanya referensi: penandatangan_itdel tetap menerima teks bebas (Kaprodi, data impor lama).
     */
    public function penandatangan(Request $request, ReferensiPenandatanganService $service): JsonResponse
    {
        $validated = $request->validate([
            'tanggal' => ['sometimes', 'date_format:Y-m-d'],
        ]);

        $tanggal = $validated['tanggal'] ?? now()->toDateString();

        return $this->success(
            $service->daftar($tanggal),
            'Daftar penandatangan berhasil diambil.',
            200,
            ['tanggal' => $tanggal]
        );
    }
}
