<?php

namespace App\Http\Requests\Stok;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Sengaja TIDAK ada field stok: kolom stok hanya berubah lewat penerimaan barang, pesanan (prosedur database), atau penyesuaian stok.
class BahanBakuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $bahan = $this->route('bahanBaku'); // null saat tambah

        return [
            'nama'          => ['required', 'string', 'max:100', Rule::unique('bahan_baku', 'nama')->ignore($bahan?->id)],
            'satuan'        => ['required', 'string', 'max:20'],
            'batas_minimum' => ['required', 'integer', 'min:0'],
        ];
    }
}
