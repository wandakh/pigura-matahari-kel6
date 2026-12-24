<?php

namespace App\Http\Requests\Stok;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DistributorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $distributor = $this->route('distributor'); // null saat tambah

        return [
            'nama'   => ['required', 'string', 'max:100', Rule::unique('distributor', 'nama')->ignore($distributor?->id)],
            'kontak' => ['nullable', 'string', 'max:50'],
            'alamat' => ['nullable', 'string'],
        ];
    }
}
