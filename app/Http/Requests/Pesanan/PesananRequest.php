<?php

namespace App\Http\Requests\Pesanan;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

/**
 * Dipakai untuk pesanan toko (karyawan) dan pesanan daring (pelanggan).
 * Pelanggan tidak boleh mengirim pelanggan_id: pesanannya selalu atas nama akunnya sendiri.
 */
class PesananRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // akses dibatasi middleware role di routes/pesanan.php
    }

    private function staf(): bool
    {
        return in_array($this->user()->role, ['pemilik', 'karyawan'], true);
    }

    public function rules(): array
    {
        $jenis = $this->input('jenis');

        return [
            'jenis'            => ['required', 'in:standar,custom'],
            'pelanggan_id'     => $this->staf() ? ['required', 'integer', 'exists:pelanggan,id'] : ['prohibited'],
            'target_selesai'   => ['nullable', 'date', 'after_or_equal:today'],
            'catatan_khusus'   => ['nullable', 'string'],
            'kontak_dihubungi' => ['nullable', 'string', 'max:20'],

            'items'                     => ['required', 'array', 'min:1'],
            'items.*.model_id'          => ['required', 'integer', 'exists:model_pigura,id'],
            'items.*.warna_id'          => ['required', 'integer'],
            'items.*.jumlah'            => ['required', 'integer', 'min:1'],
            'items.*.jenis_bingkai'     => ['nullable', 'string', 'max:50'],
            // standar wajib memilih ukuran; custom wajib mengisi panjang & lebar
            'items.*.pigura_standar_id' => $jenis === 'standar' ? ['required', 'integer', 'exists:pigura_standar,id'] : ['nullable'],
            'items.*.panjang_cm'        => $jenis === 'custom' ? ['required', 'numeric', 'gt:0'] : ['nullable'],
            'items.*.lebar_cm'          => $jenis === 'custom' ? ['required', 'numeric', 'gt:0'] : ['nullable'],
        ];
    }

    // Warna harus milik model yang dipilih (database juga menjaganya lewat FK gabungan, ini supaya pesannya ramah).
    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($v) {
            foreach ((array) $this->input('items', []) as $i => $item) {
                if (! isset($item['model_id'], $item['warna_id'])) {
                    continue;
                }
                $cocok = DB::table('warna_pigura')
                    ->where('id', $item['warna_id'])
                    ->where('model_id', $item['model_id'])
                    ->exists();

                if (! $cocok) {
                    $v->errors()->add("items.$i.warna_id", 'Warna tidak sesuai dengan model yang dipilih.');
                }
            }
        });
    }

    /** Data header pesanan yang sudah tervalidasi. */
    public function headerData(): array
    {
        return $this->safe()->only(['jenis', 'pelanggan_id', 'target_selesai', 'catatan_khusus', 'kontak_dihubungi']);
    }
}
