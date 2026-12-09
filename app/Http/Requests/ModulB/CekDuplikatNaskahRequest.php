<?php

namespace App\Http\Requests\ModulB;

use App\Models\ModulB\Naskah;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CekDuplikatNaskahRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'jenis' => ['required', 'string', Rule::in(Naskah::JENIS_OPTIONS)],
            'mitra_id' => ['nullable', 'integer', 'exists:mitra,id'],
            'nomor_dokumen' => ['nullable', 'string', 'max:150'],
            'judul' => ['nullable', 'string'],
            'tgl_mulai' => ['nullable', 'date'],
            'exclude_id' => ['nullable', 'integer', 'exists:naskah,id'],
        ];
    }
}
