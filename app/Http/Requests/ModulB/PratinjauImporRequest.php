<?php

namespace App\Http\Requests\ModulB;

use App\Models\ModulB\Naskah;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PratinjauImporRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'jenis' => ['required', 'string', Rule::in(Naskah::JENIS_OPTIONS)],
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:10240'], // Audit BUG-011: maks. 10 MB (US-2.12 no. 3)
        ];
    }
}
