<?php

namespace App\Http\Resources\ModulB;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MitraResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'nama' => $this->nama,
            'asal_mitra' => $this->asal_mitra,
            'bidang_mitra' => $this->bidang_mitra,
            'alamat' => $this->alamat,
            'provinsi_kode' => $this->provinsi_kode,
            'negara' => $this->negara,
            'latitude' => $this->latitude !== null ? (float) $this->latitude : null,
            'longitude' => $this->longitude !== null ? (float) $this->longitude : null,
            'dibuat_pada' => $this->dibuat_pada?->toDateTimeString(),
            'diubah_pada' => $this->diubah_pada?->toDateTimeString(),
        ];
    }
}
