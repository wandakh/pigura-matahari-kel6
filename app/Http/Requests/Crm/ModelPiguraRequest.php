<?php

namespace App\Http\Requests\Crm;

use Illuminate\Foundation\Http\FormRequest;

class ModelPiguraRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // akses dibatasi middleware role di routes/crm.php
    }

    public function rules(): array
    {
        return [
            'nama'      => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string'],
            'harga'     => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'foto'      => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
