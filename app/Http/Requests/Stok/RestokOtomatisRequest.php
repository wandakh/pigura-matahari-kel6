<?php

namespace App\Http\Requests\Stok;

use App\Models\Distributor;
use App\Services\RestokService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

class RestokOtomatisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'pemilik';
    }

    public function rules(): array
    {
        return [
            'distributor_id' => ['required', 'integer', 'exists:distributor,id'],
            'items'          => ['required', 'array', 'min:1'],
            'items.*.jenis'  => ['required', 'in:bahan_baku,pigura_standar'],
            'items.*.id'     => ['required', 'integer'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Pilih minimal satu barang yang akan dipesan.',
            'items.min'      => 'Pilih minimal satu barang yang akan dipesan.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($v): void {
            $distributorId = $this->input('distributor_id');
            if (is_numeric($distributorId)) {
                $distributor = Distributor::find((int) $distributorId);
                if ($distributor && RestokService::formatNomorWa($distributor->kontak) === null) {
                    $v->errors()->add('distributor_id', 'Kontak WhatsApp distributor belum valid. Lengkapi nomor di menu Distributor terlebih dahulu.');
                }
            }

            $items = (array) $this->input('items', []);
            $bahanIds = collect($items)->where('jenis', 'bahan_baku')->pluck('id')->filter(fn ($id): bool => is_numeric($id))->map(fn ($id): int => (int) $id)->unique();
            $standarIds = collect($items)->where('jenis', 'pigura_standar')->pluck('id')->filter(fn ($id): bool => is_numeric($id))->map(fn ($id): int => (int) $id)->unique();

            $bahanAda = $bahanIds->isEmpty()
                ? collect()
                : DB::table('bahan_baku')->whereIn('id', $bahanIds)->pluck('id')->flip();

            $standarAda = $standarIds->isEmpty()
                ? collect()
                : DB::table('pigura_standar')->whereIn('id', $standarIds)->pluck('id')->flip();

            $terpakai = [];
            foreach ($items as $i => $item) {
                $jenis = $item['jenis'] ?? null;
                $id = isset($item['id']) && is_numeric($item['id']) ? (int) $item['id'] : null;
                if (! $jenis || $id === null) {
                    continue;
                }

                $valid = $jenis === 'bahan_baku' ? $bahanAda->has($id) : $standarAda->has($id);
                if (! $valid) {
                    $v->errors()->add("items.$i.id", 'Barang yang dipilih tidak ditemukan.');
                    continue;
                }

                $kunci = "{$jenis}:{$id}";
                if (isset($terpakai[$kunci])) {
                    $v->errors()->add("items.$i.id", 'Barang yang sama tidak boleh dipilih dua kali.');
                }
                $terpakai[$kunci] = true;
            }
        });
    }
}
