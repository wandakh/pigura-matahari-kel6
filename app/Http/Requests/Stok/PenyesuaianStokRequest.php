<?php

namespace App\Http\Requests\Stok;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

/**
 * Penyesuaian stok manual (pemakaian bahan untuk produksi, hasil produksi, stok opname, barang rusak/hilang).
 * Stok dari penerimaan barang dan dari pesanan diurus trigger/prosedur database, bukan lewat form ini.
 */
class PenyesuaianStokRequest extends FormRequest
{
    public const ALASAN = ['pemakaian_produksi', 'hasil_produksi', 'koreksi_stok_opname', 'rusak_hilang', 'lainnya'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'objek'   => ['required', 'in:bahan,standar'],
            'item_id' => ['required', 'integer'],
            'arah'    => ['required', 'in:tambah,kurangi'],
            'jumlah'  => ['required', 'integer', 'min:1'],
            'alasan'  => ['required', 'in:' . implode(',', self::ALASAN)],
            // alasan yang tidak jelas dengan sendirinya wajib dijelaskan
            'catatan' => ['required_if:alasan,koreksi_stok_opname,rusak_hilang,lainnya', 'nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($v) {
            if (! in_array($this->input('objek'), ['bahan', 'standar'], true) || ! $this->filled('item_id')) {
                return;
            }
            $tabel = $this->input('objek') === 'bahan' ? 'bahan_baku' : 'pigura_standar';

            if (! DB::table($tabel)->where('id', $this->input('item_id'))->exists()) {
                $v->errors()->add('item_id', 'Item yang dipilih tidak ditemukan.');
            }
        });
    }
}
