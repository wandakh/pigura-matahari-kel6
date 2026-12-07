<?php

namespace App\Http\Requests\Pesanan;

use App\Models\AkunPembayaran;
use Illuminate\Foundation\Http\FormRequest;

class AkunPembayaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // dibatasi middleware role:pemilik di routes/pesanan.php
    }

    public function rules(): array
    {
        /** @var AkunPembayaran|null $akun */
        $akun = $this->route('akunPembayaran');
        $metode = (string) $this->input('metode');
        $wajibQris = $metode === 'qris' && (! $akun || empty($akun->gambar_qris));

        return [
            'metode'      => ['required', 'in:transfer,qris'],
            'atas_nama'   => ['required', 'string', 'max:100'],
            'nama_bank'   => [$metode === 'transfer' ? 'required' : 'nullable', 'string', 'max:50'],
            'no_rekening' => [$metode === 'transfer' ? 'required' : 'nullable', 'string', 'max:30'],
            'gambar_qris' => [$wajibQris ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
