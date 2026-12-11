<?php

namespace App\Http\Requests\Stok;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class StorePenerimaanBarangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['pemilik', 'karyawan'], true);
    }

    public function rules(): array
    {
        return [
            'po_id'                   => ['required', 'integer', 'exists:purchase_order,id'],
            'tanggal_terima'          => ['required', 'date'],
            'items'                   => ['required', 'array', 'min:1', 'max:100'],
            'items.*.detail_po_id'    => ['required', 'integer', 'exists:detail_po,id'],
            'items.*.jumlah_diterima' => ['required', 'integer', 'min:0', 'max:1000000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($v): void {
            $items = (array) $this->input('items', []);
            $adaTerima = false;
            $terpakai = [];

            foreach ($items as $i => $it) {
                $detailId = isset($it['detail_po_id']) && is_numeric($it['detail_po_id'])
                    ? (int) $it['detail_po_id']
                    : null;
                $qty = isset($it['jumlah_diterima']) && is_numeric($it['jumlah_diterima'])
                    ? (int) $it['jumlah_diterima']
                    : 0;

                if ($qty > 0) {
                    $adaTerima = true;
                }

                if ($detailId !== null) {
                    if (isset($terpakai[$detailId])) {
                        $v->errors()->add("items.$i.detail_po_id", 'Item PO yang sama muncul lebih dari sekali.');
                    }
                    $terpakai[$detailId] = true;
                }
            }

            if (! $adaTerima && ! empty($items)) {
                $v->errors()->add('items', 'Minimal satu item harus memiliki jumlah diterima lebih dari 0.');
            }
        });
    }
}
