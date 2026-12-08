<?php

namespace App\Http\Requests\Pesanan;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

// Pelanggan membayar lewat transfer/QRIS dan mengunggah bukti. Tunai hanya di toko (dicatat staf).
class UnggahBuktiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'jenis'              => ['required', 'in:dp,pelunasan'],
            'metode'             => ['required', 'in:transfer,qris'],
            'nominal'            => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'akun_pembayaran_id' => ['required', 'integer'],
            'bukti'              => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'no_referensi'       => ['nullable', 'string', 'max:100'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($v) {
            if (! $this->filled('akun_pembayaran_id')) {
                return;
            }
            $cocok = DB::table('akun_pembayaran')
                ->where('id', $this->input('akun_pembayaran_id'))
                ->where('aktif', 1)
                ->where('metode', $this->input('metode'))
                ->exists();

            if (! $cocok) {
                $v->errors()->add('akun_pembayaran_id', 'Akun pembayaran tidak ditemukan, tidak aktif, atau tidak sesuai metode.');
            }
        });
    }
}
