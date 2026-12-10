<?php

namespace App\Http\Requests\Stok;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Tiap item PO berisi TEPAT SATU dari bahan_baku_id atau pigura_standar_id (CHECK ck_dpo_satu di database).
 * Pigura standar yang dibeli dari distributor masuk ke stok saat penerimaan barang.
 */
class PurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'distributor_id' => ['required', 'integer', 'exists:distributor,id'],
            'tanggal'        => ['required', 'date'],

            'items'                     => ['required', 'array', 'min:1', 'max:100'],
            'items.*.bahan_baku_id'     => ['nullable', 'integer', 'exists:bahan_baku,id'],
            'items.*.pigura_standar_id' => ['nullable', 'integer', 'exists:pigura_standar,id'],
            'items.*.jumlah'            => ['required', 'integer', 'min:1', 'max:1000000'],
            'items.*.harga_kesepakatan' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($v) {
            $terpakai = [];

            foreach ((array) $this->input('items', []) as $i => $item) {
                $bahan = $item['bahan_baku_id'] ?? null;
                $standar = $item['pigura_standar_id'] ?? null;

                if (($bahan === null || $bahan === '') === ($standar === null || $standar === '')) {
                    $v->errors()->add("items.$i.bahan_baku_id", 'Pilih tepat satu: bahan baku atau pigura standar.');
                    continue;
                }

                $kunci = $bahan ? "b:$bahan" : "s:$standar";
                if (isset($terpakai[$kunci])) {
                    $v->errors()->add("items.$i.bahan_baku_id", 'Barang yang sama muncul dua kali dalam satu PO.');
                }
                $terpakai[$kunci] = true;
            }
        });
    }
}
