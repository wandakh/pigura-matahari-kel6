<?php

namespace App\Http\Requests\Keuangan;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PengeluaranRequest extends FormRequest
{
    public const KATEGORI = ['bahan', 'operasional', 'perawatan', 'gaji'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kategori'    => ['required', Rule::in(self::KATEGORI)],
            'tanggal'     => ['required', 'date'],
            'nominal'     => ['required', 'numeric', 'gt:0', 'max:9999999999.99'], // sejalan dengan CHECK ck_pengeluaran_nominal
            'keterangan'  => ['nullable', 'string'],
            // wajib bila kategori gaji (CHECK ck_pengeluaran_gaji), dan harus akun berperan karyawan
            'karyawan_id' => ['required_if:kategori,gaji', 'nullable', 'integer', Rule::exists('users', 'id')->where('role', 'karyawan')],
        ];
    }
}
