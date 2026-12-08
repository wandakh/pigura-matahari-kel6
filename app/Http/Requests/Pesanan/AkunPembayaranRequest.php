<?php

namespace App\Http\Requests\Pesanan;

use Illuminate\Foundation\Http\FormRequest;

// Sejalan dengan CHECK di tabel akun_pembayaran: transfer wajib bank + nomor rekening, qris wajib gambar.
class AkunPembayaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $metode = $this->input('metode');
        $baru = ! $this->route('akun'); // null saat tambah

        return [
            'metode'      => ['required', 'in:transfer,qris'],
            'atas_nama'   => ['required', 'string', 'max:100'],
            'nama_bank'   => $metode === 'transfer' ? ['required', 'string', 'max:50'] : ['nullable', 'string', 'max:50'],
            'no_rekening' => $metode === 'transfer' ? ['required', 'string', 'max:30'] : ['nullable', 'string', 'max:30'],
            'gambar_qris' => $metode === 'qris'
                ? [$baru ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']
                : ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
