<?php

namespace App\Http\Requests\ModulB;

use Illuminate\Foundation\Http\FormRequest;

class StoreAdendumRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nomor' => ['nullable', 'string', 'max:150'],
            'tanggal' => ['required', 'date'],
            'keterangan' => ['nullable', 'string'],
            'berkas_pdf' => ['required', 'file', 'mimes:pdf', 'max:20480'],
        ];
    }
}
