<?php

namespace App\Http\Requests\Pesanan;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

// Pembayaran yang dicatat staf di toko (langsung terverifikasi). Tunai: tanpa akun tujuan. Transfer/QRIS: wajib pilih akun.
class PembayaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'jenis'              => ['required', 'in:dp,pelunasan'],
            'metode'             => ['required', 'in:tunai,transfer,qris'],
            'nominal'            => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'akun_pembayaran_id' => ['required_unless:metode,tunai', 'nullable', 'integer'],
            'no_referensi'       => ['nullable', 'string', 'max:100'],
        ];
    }

    // Akun harus aktif dan jenisnya sama dengan metode yang dipilih (rekening untuk transfer, QRIS untuk qris).
    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($v) {
            if ($this->input('metode') === 'tunai' || ! $this->filled('akun_pembayaran_id')) {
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
