<?php

namespace App\Http\Requests\Crm;

use Illuminate\Foundation\Http\FormRequest;

class PelangganRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama'           => ['required', 'string', 'max:100'],
            'jenis'          => ['required', 'in:individu,institusi,reseller'],
            'no_hp'          => ['nullable', 'string', 'max:20'],
            'alamat'         => ['nullable', 'string'],
            'sumber_info_id' => ['nullable', 'exists:sumber_info,id'],
        ];
    }
}
