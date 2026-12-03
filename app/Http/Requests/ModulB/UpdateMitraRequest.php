<?php

namespace App\Http\Requests\ModulB;

use App\Models\ModulB\Mitra;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UpdateMitraRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('nama') && is_string($this->input('nama'))) {
            $this->merge(['nama' => trim($this->input('nama'))]);
        }
    }

    public function rules(): array
    {
        $mitraId = (int) $this->route('id');

        return [
            'nama' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                function (string $attribute, mixed $value, \Closure $fail) use ($mitraId): void {
                    $exists = DB::table('mitra')
                        ->where('id', '!=', $mitraId)
                        ->whereRaw('lower(btrim(nama)) = lower(btrim(?))', [(string) $value])
                        ->exists();

                    if ($exists) {
                        $fail('Nama mitra sudah digunakan oleh mitra lain.');
                    }
                },
            ],
            'asal_mitra' => ['nullable', 'string', Rule::in(Mitra::ASAL_OPTIONS)],
            'bidang_mitra' => ['nullable', 'string', Rule::in(Mitra::BIDANG_OPTIONS)],
        ];
    }
}
