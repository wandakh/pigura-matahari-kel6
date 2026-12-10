<?php

namespace App\Http\Requests\Crm;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AkunKaryawanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $akun = $this->route('akun'); // null saat tambah, User saat ubah

        return [
            'nama'     => ['required', 'string', 'max:100'],
            'username' => ['required', 'alpha_dash', 'max:50', Rule::unique('users', 'username')->ignore($akun?->id)],
            // password hanya diisi saat tambah; saat ubah ada jalur reset sendiri
            'password' => $akun ? ['prohibited'] : ['required', 'string', 'min:8', 'max:255', 'confirmed'],
        ];
    }
}
