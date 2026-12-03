<?php

namespace App\Http\Resources\ModulB;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ImporBatchResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'jenis' => $this->jenis,
            'nama_file' => $this->nama_file,
            'pengguna_id' => (int) $this->pengguna_id,
            'waktu_unggah' => $this->waktu_unggah?->toDateTimeString(),
            'jumlah_baris' => (int) $this->jumlah_baris,
            'jumlah_valid' => (int) $this->jumlah_valid,
            'jumlah_anomali' => (int) $this->jumlah_anomali,
            'mode_impor' => $this->mode_impor,
            'status' => $this->status,
            'diimpor_pada' => $this->diimpor_pada?->toDateTimeString(),
            'baris' => $this->whenLoaded(
                'baris',
                fn () => ImporBarisResource::collection($this->baris)->resolve()
            ),
        ];
    }
}
