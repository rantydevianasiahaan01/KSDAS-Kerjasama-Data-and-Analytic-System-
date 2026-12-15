<?php

namespace App\Http\Resources\ModulB;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KontrakModulCResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'kode_dokumen' => $this->kode_dokumen,
            'jenis' => $this->jenis,
            'induk_id' => $this->induk_id !== null ? (int) $this->induk_id : null,
            'mou_induk_id' => $this->mou_induk_id !== null ? (int) $this->mou_induk_id : null,
            'perpanjangan_dari_id' => $this->perpanjangan_dari_id !== null ? (int) $this->perpanjangan_dari_id : null,
            'mitra_id' => $this->mitra_id !== null ? (int) $this->mitra_id : null,
            'mitra_nama' => $this->mitra_nama,
            'asal_mitra' => $this->asal_mitra,
            'bidang_mitra' => $this->bidang_mitra,
            'nomor_dokumen' => $this->nomor_dokumen,
            'judul' => $this->judul,
            'tgl_mulai' => $this->tgl_mulai?->format('Y-m-d'),
            'tgl_berakhir' => $this->tgl_berakhir?->format('Y-m-d'),
            'tingkat' => $this->tingkat,
            'is_magang' => (bool) $this->is_magang,
            'penandatangan_itdel' => $this->penandatangan_itdel,
            'penandatangan_mitra' => $this->penandatangan_mitra,
            'status' => $this->status,
            'status_terkini' => $this->status_terkini,
            'akan_berakhir' => (bool) $this->akan_berakhir,
            'units' => $this->units ?? [],
            'tridharma' => $this->tridharma ?? [],
            // Audit B11: kolom yang diisi Modul B sejak perbaikan audit (#7, #8, #10, #11, B7).
            'is_pembelajaran_luar_kampus' => (bool) ($this->is_pembelajaran_luar_kampus ?? false),
            'is_tanpa_batas_waktu' => (bool) ($this->is_tanpa_batas_waktu ?? false),
            'keterangan_tanggal_asli' => $this->keterangan_tanggal_asli,
            'status_perpanjangan' => $this->status_perpanjangan,
            'prodi_uuid' => $this->prodi_uuid ?? [],
            'dibuat_oleh' => (int) $this->dibuat_oleh,
            'dibuat_pada' => $this->dibuat_pada?->toDateTimeString(),
            'diubah_pada' => $this->diubah_pada?->toDateTimeString(),
        ];
    }
}
