<?php

namespace App\Http\Requests\ModulB;

use App\Models\ModulB\Mitra;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StoreMitraRequest extends FormRequest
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
        return [
            'nama' => [
                'required',
                'string',
                'max:255',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $exists = DB::table('mitra')
                        ->whereRaw('lower(btrim(nama)) = lower(btrim(?))', [(string) $value])
                        ->exists();

                    if ($exists) {
                        $fail('Nama mitra sudah terdaftar (duplikat setelah normalisasi spasi & huruf).');
                    }
                },
            ],
            'asal_mitra' => ['nullable', 'string', Rule::in(Mitra::ASAL_OPTIONS)],
            'bidang_mitra' => ['nullable', 'string', Rule::in(Mitra::BIDANG_OPTIONS)],
        ];
    }
}
