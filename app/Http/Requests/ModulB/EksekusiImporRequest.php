<?php

namespace App\Http\Requests\ModulB;

use App\Models\ModulB\ImporBatch;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EksekusiImporRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'mode_impor' => ['required', 'string', Rule::in(ImporBatch::MODE_OPTIONS)],
        ];
    }
}
