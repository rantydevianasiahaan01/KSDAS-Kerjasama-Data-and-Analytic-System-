<?php

namespace App\Http\Requests\ModulB;

use App\Models\ModulB\Naskah;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PerpanjangNaskahRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'induk_id' => ['nullable', 'integer', 'exists:naskah,id'],
            'mitra_id' => ['nullable', 'integer', 'exists:mitra,id'],
            'nomor_dokumen' => ['nullable', 'string', 'max:150'],
            'judul' => ['nullable', 'string'],
            'tgl_mulai' => ['nullable', 'date'],
            'tgl_berakhir' => ['nullable', 'date', 'after_or_equal:tgl_mulai'],
            'tingkat' => ['nullable', 'string', Rule::in(Naskah::TINGKAT_OPTIONS)],
            'is_magang' => ['sometimes', 'boolean'],
            // MBKM (AMI IND-4). Naskah magang selalu dihitung MBKM (trigger database).
            'is_pembelajaran_luar_kampus' => ['sometimes', 'boolean'],
            'penandatangan_itdel' => ['nullable', 'string', 'max:150'],
            'penandatangan_mitra' => ['nullable', 'string', 'max:150'],
            'berkas_pdf' => ['nullable', 'file', 'mimes:pdf', 'max:25600'], // Audit BUG-014: PDF maks. 25 MB (US-2.1 no. 8)
            'berkas_lampiran' => ['nullable', 'file', 'max:20480'],
            // Audit #6: Nonaktif tidak bisa diminta klien, termasuk lewat Perpanjang.
            'status' => ['sometimes', 'string', Rule::in(Naskah::STATUS_PILIHAN_KLIEN)],
            'alasan_tetap_simpan' => ['nullable', 'string', 'min:5', 'max:1000'], // Audit B5 / TC-DUP-10..13
            'units' => ['sometimes', 'array'],
            'units.*.fakultas_id' => ['required', 'integer', 'exists:fakultas,id'],
            'units.*.prodi_id' => ['nullable', 'integer', 'exists:modul_b_prodi,id'],
            'tridharma' => ['sometimes', 'array'],
            'tridharma.*' => ['string', Rule::in(Naskah::TRIDHARMA_OPTIONS)],
        ];
    }

    public function messages(): array
    {
        return [
            'status.in' => Naskah::PESAN_STATUS_NONAKTIF_MANUAL,
        ];
    }
}
