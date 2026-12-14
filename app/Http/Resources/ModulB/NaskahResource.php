<?php

namespace App\Http\Resources\ModulB;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NaskahResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $summaryMapper = static fn ($item): array => [
            'id' => (int) $item->id,
            'kode_dokumen' => $item->kode_dokumen,
            'jenis' => $item->jenis,
            'nomor_dokumen' => $item->nomor_dokumen,
            'judul' => $item->judul,
            'status' => $item->status,
            'tgl_mulai' => $item->tgl_mulai?->format('Y-m-d'),
            'tgl_berakhir' => $item->tgl_berakhir?->format('Y-m-d'),
        ];

        return [
            'id' => (int) $this->id,
            'kode_dokumen' => $this->kode_dokumen,
            'jenis' => $this->jenis,
            'induk_id' => $this->induk_id !== null ? (int) $this->induk_id : null,
            'mou_induk_id' => isset($this->mou_induk_id) && $this->mou_induk_id !== null ? (int) $this->mou_induk_id : null,
            'perpanjangan_dari_id' => $this->perpanjangan_dari_id !== null ? (int) $this->perpanjangan_dari_id : null,
            'mitra_id' => $this->mitra_id !== null ? (int) $this->mitra_id : null,
            'mitra_nama' => $this->mitra_nama ?? ($this->relationLoaded('mitra') ? $this->mitra?->nama : null),
            'asal_mitra' => $this->asal_mitra ?? ($this->relationLoaded('mitra') ? $this->mitra?->asal_mitra : null),
            'bidang_mitra' => $this->bidang_mitra ?? ($this->relationLoaded('mitra') ? $this->mitra?->bidang_mitra : null),
            'nomor_dokumen' => $this->nomor_dokumen,
            'judul' => $this->judul,
            'tgl_mulai' => $this->tgl_mulai?->format('Y-m-d'),
            'tgl_berakhir' => $this->tgl_berakhir?->format('Y-m-d'),
            'tingkat' => $this->tingkat,
            'is_magang' => (bool) $this->is_magang,
            'is_pembelajaran_luar_kampus' => (bool) ($this->is_pembelajaran_luar_kampus ?? false),
            // Audit #7: tgl_berakhir kosong hanya sah bila ditandai tanpa batas waktu.
            'is_tanpa_batas_waktu' => (bool) ($this->is_tanpa_batas_waktu ?? false),
            // Audit B7: teks tanggal asli dari impor (mis. "TA 2526-1 & 2"), null bila tidak ada.
            'keterangan_tanggal_asli' => $this->keterangan_tanggal_asli ?? null,
            'perlu_tgl_berakhir' => isset($this->perlu_tgl_berakhir) ? (bool) $this->perlu_tgl_berakhir : false,
            // Audit #8: penanda perpanjangan (null | 'Proses perpanjangan' | 'Diperpanjang').
            'perpanjangan_id' => isset($this->perpanjangan_id) ? (int) $this->perpanjangan_id : null,
            'status_perpanjangan' => $this->status_perpanjangan ?? null,
            'penandatangan_itdel' => $this->penandatangan_itdel,
            'penandatangan_mitra' => $this->penandatangan_mitra,
            // Audit BUG-015: path penyimpanan berkas di server tidak dikirim ke klien; cukup URL unduh.
            'unduh_pdf_url' => $this->berkas_pdf_path ? url("/api/modul-b/naskah/{$this->id}/unduh-pdf") : null,
            'unduh_lampiran_url' => $this->berkas_lampiran_path ? url("/api/modul-b/naskah/{$this->id}/unduh-lampiran") : null,
            'status' => $this->status,
            'status_terkini' => $this->status_terkini ?? $this->status,
            'akan_berakhir' => isset($this->akan_berakhir) ? (bool) $this->akan_berakhir : false,
            'label_draf' => $this->label_draf,
            'alasan_tetap_simpan' => $this->alasan_tetap_simpan,
            'dibuat_oleh' => (int) $this->dibuat_oleh,
            'dibuat_pada' => $this->dibuat_pada?->toDateTimeString(),
            'diubah_pada' => $this->diubah_pada?->toDateTimeString(),

            'units' => $this->whenLoaded('units', fn () => $this->units->map(fn ($u) => [
                'id' => (int) $u->id,
                'fakultas_id' => (int) $u->fakultas_id,
                'fakultas_kode' => $u->relationLoaded('fakultas') ? $u->fakultas?->kode : null,
                'fakultas_nama' => $u->relationLoaded('fakultas') ? $u->fakultas?->nama : null,
                'prodi_id' => $u->prodi_id !== null ? (int) $u->prodi_id : null,
                'prodi_kode' => $u->relationLoaded('prodi') ? $u->prodi?->kode : null,
                'prodi_nama' => $u->relationLoaded('prodi') ? $u->prodi?->nama : null,
            ])->values()->all()),

            'tridharma' => $this->whenLoaded(
                'tridharma',
                fn () => $this->tridharma->pluck('tridharma')->values()->all()
            ),

            'induk' => $this->whenLoaded('induk', fn () => $this->induk ? $summaryMapper($this->induk) : null),
            'anak' => $this->whenLoaded('anak', fn () => $this->anak->map($summaryMapper)->values()->all()),
            'perpanjangan_dari' => $this->whenLoaded(
                'perpanjanganDari',
                fn () => $this->perpanjanganDari ? $summaryMapper($this->perpanjanganDari) : null
            ),
            'perpanjangan_berikutnya' => $this->whenLoaded(
                'perpanjanganBerikutnya',
                fn () => $this->perpanjanganBerikutnya->map($summaryMapper)->values()->all()
            ),
            'adendum' => $this->whenLoaded(
                'adendum',
                fn () => AdendumResource::collection($this->adendum)->resolve()
            ),
            'riwayat' => $this->whenLoaded(
                'riwayat',
                fn () => $this->riwayat->map(fn ($r) => [
                    'id' => (int) $r->id,
                    'aksi' => $r->aksi,
                    'ringkasan' => $r->ringkasan,
                    'perubahan' => $r->perubahan,
                    'dibuat_oleh' => $r->dibuat_oleh ? (int) $r->dibuat_oleh : null,
                    'dibuat_oleh_nama' => $r->relationLoaded('pembuat') ? $r->pembuat?->nama : null,
                    'dibuat_pada' => $r->dibuat_pada?->toIso8601String(),
                ])->values()->all()
            ),
        ];
    }
}
