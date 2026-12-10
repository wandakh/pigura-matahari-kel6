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
        $aturanSelesai = ['nullable', 'date'];
        if ($this->filled('mulai')) {
            $aturanSelesai[] = 'after_or_equal:mulai';
        }

        return [
            'judul'   => ['required', 'string', 'max:150'],
            'isi'     => ['nullable', 'string'],
            'mulai'   => ['nullable', 'date'],
            'selesai' => $aturanSelesai,
        ];
    }
}
