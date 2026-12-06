<?php

namespace App\Http\Requests\Crm;

use Illuminate\Foundation\Http\FormRequest;

class PromosiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'judul'   => ['required', 'string', 'max:150'],
            'isi'     => ['nullable', 'string'],
            'mulai'   => ['nullable', 'date'],
            'selesai' => ['nullable', 'date', 'after_or_equal:mulai'], // sejalan dengan CHECK ck_promosi_tanggal
        ];
    }
}
