<?php

namespace App\Http\Requests\ModulB;

use App\Models\ModulB\Mitra;
use App\Models\ModulB\Naskah;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateNaskahRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'induk_id' => ['nullable', 'integer', 'exists:naskah,id'],
            'perpanjangan_dari_id' => ['nullable', 'integer', 'exists:naskah,id'],
            'mitra_id' => ['nullable', 'integer', 'exists:mitra,id'],
            // Edit (koreksi): data mitra yang terhubung ikut dikoreksi (nama / asal / bidang / alamat).
            'mitra_nama' => ['sometimes', 'nullable', 'string', 'max:255'],
            'asal_mitra' => ['sometimes', 'nullable', 'string', Rule::in(Mitra::ASAL_OPTIONS)],
            'bidang_mitra' => ['sometimes', 'nullable', 'string', Rule::in(Mitra::BIDANG_OPTIONS)],
            'alamat_mitra' => ['sometimes', 'nullable', 'string', 'max:500'],
            'nomor_dokumen' => ['nullable', 'string', 'max:150'],
            'judul' => ['nullable', 'string'],
            'tgl_mulai' => ['nullable', 'date'],
            'tgl_berakhir' => ['nullable', 'date'],
            'tingkat' => ['nullable', 'string', Rule::in(Naskah::TINGKAT_OPTIONS)],
            'is_magang' => ['sometimes', 'boolean'],
            'penandatangan_itdel' => ['nullable', 'string', 'max:150'],
            'penandatangan_mitra' => ['nullable', 'string', 'max:150'],
            'berkas_pdf' => ['nullable', 'file', 'mimes:pdf', 'max:20480'],
            'berkas_pdf_path' => ['nullable', 'string', 'max:255'],
            'berkas_lampiran' => ['nullable', 'file', 'max:20480'],
            'berkas_lampiran_path' => ['nullable', 'string', 'max:500'],
            'status' => ['sometimes', 'string', Rule::in(Naskah::STATUS_OPTIONS)],
            'label_draf' => ['nullable', 'string', Rule::in(Naskah::LABEL_DRAF_OPTIONS)],
            'alasan_tetap_simpan' => ['nullable', 'string'],
            'units' => ['sometimes', 'array'],
            'units.*.fakultas_id' => ['required', 'integer', 'exists:fakultas,id'],
            'units.*.prodi_id' => ['nullable', 'integer', 'exists:modul_b_prodi,id'],
            'tridharma' => ['sometimes', 'array'],
            'tridharma.*' => ['string', Rule::in(Naskah::TRIDHARMA_OPTIONS)],
        ];
    }
}
