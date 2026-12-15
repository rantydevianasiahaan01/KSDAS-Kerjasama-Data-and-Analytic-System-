<?php

namespace App\Http\Resources\ModulB;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ImporBarisResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'impor_batch_id' => (int) $this->impor_batch_id,
            'nomor_baris_excel' => (int) $this->nomor_baris_excel,
            'data_asli' => $this->data_asli,
            'hasil' => $this->hasil,
            'alasan' => $this->alasan,
            'duplikat_naskah_id' => $this->duplikat_naskah_id !== null ? (int) $this->duplikat_naskah_id : null,
            'naskah_id' => $this->naskah_id !== null ? (int) $this->naskah_id : null,
        ];
    }
}
