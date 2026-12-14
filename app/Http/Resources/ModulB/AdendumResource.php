<?php

namespace App\Http\Resources\ModulB;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdendumResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'naskah_id' => (int) $this->naskah_id,
            'nomor' => $this->nomor,
            'tanggal' => $this->tanggal?->format('Y-m-d'),
            'keterangan' => $this->keterangan,
            // Audit BUG-015: path penyimpanan berkas tidak dikirim ke klien; cukup URL unduh.
            'unduh_pdf_url' => url("/api/modul-b/adendum/{$this->id}/unduh-pdf"),
            'dibuat_oleh' => (int) $this->dibuat_oleh,
            'dibuat_pada' => $this->dibuat_pada?->toDateTimeString(),
        ];
    }
}
