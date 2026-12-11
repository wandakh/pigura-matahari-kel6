<?php

namespace App\Http\Requests\Pesanan;

use App\Models\Promosi;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PesananRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    private function staf(): bool
    {
        return in_array($this->user()->role, ['pemilik', 'karyawan'], true);
    }

    public function rules(): array
    {
        $jenis = $this->input('jenis');
        $staf = $this->staf();
        $modeBaru = $staf && $this->input('mode_pelanggan') === 'baru';

        return [
            'jenis'                => ['required', 'in:standar,custom'],
            'promosi_id'           => ['nullable', 'integer', 'exists:promosi,id'],
            'mode_pelanggan'       => $staf ? ['nullable', 'in:lama,baru'] : ['prohibited'],
            'pelanggan_id'         => $staf
                ? ($modeBaru ? ['nullable'] : ['required', 'integer', 'exists:pelanggan,id'])
                : ['prohibited'],
            'pelanggan_baru_nama'  => $modeBaru ? ['required', 'string', 'max:100'] : ['nullable'],
            'pelanggan_baru_no_hp' => $modeBaru ? ['nullable', 'string', 'max:20'] : ['nullable'],
            'pelanggan_baru_jenis' => $modeBaru ? ['nullable', 'in:individu,institusi,reseller'] : ['nullable'],
            'target_selesai'       => ['nullable', 'date', 'after_or_equal:today'],
            'catatan_khusus'       => ['nullable', 'string', 'max:2000'],
            'kontak_dihubungi'     => ['nullable', 'string', 'max:20'],

            'items'                     => ['required', 'array', 'min:1', 'max:100'],
            'items.*.model_id'          => ['required', 'integer', Rule::exists('model_pigura', 'id')->where('aktif', true)],
            'items.*.warna_id'          => ['required', 'integer'],
            'items.*.jumlah'            => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.jenis_bingkai'     => ['nullable', 'string', 'max:50'],
            'items.*.pigura_standar_id' => $jenis === 'standar' ? ['required', 'integer', 'exists:pigura_standar,id'] : ['nullable'],
            'items.*.panjang_cm'        => $jenis === 'custom' ? ['required', 'numeric', 'gt:0', 'max:10000'] : ['nullable'],
            'items.*.lebar_cm'          => $jenis === 'custom' ? ['required', 'numeric', 'gt:0', 'max:10000'] : ['nullable'],
        ];
    }

    // Cek warna milik model dalam satu query agar pesan galat ramah sebelum kena FK gabungan di DB.
    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($v): void {
            $items = (array) $this->input('items', []);
            $warnaIds = collect($items)
                ->pluck('warna_id')
                ->filter(fn ($id) => is_numeric($id))
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values();

            $modelPerWarna = $warnaIds->isEmpty()
                ? collect()
                : DB::table('warna_pigura')
                    ->whereIn('id', $warnaIds)
                    ->pluck('model_id', 'id');

            if ($this->filled('promosi_id') && is_numeric($this->input('promosi_id'))) {
                $promoAktif = Promosi::sedangBerlaku()->whereKey((int) $this->input('promosi_id'))->exists();
                if (! $promoAktif) {
                    $v->errors()->add('promosi_id', 'Promosi yang dipilih sudah tidak aktif atau di luar periode berlaku.');
                }
            }

            foreach ($items as $i => $item) {
                if (! isset($item['model_id'], $item['warna_id']) || ! is_numeric($item['model_id']) || ! is_numeric($item['warna_id'])) {
                    continue;
                }

                $modelCocok = $modelPerWarna->get((int) $item['warna_id']);
                if ($modelCocok === null || (int) $modelCocok !== (int) $item['model_id']) {
                    $v->errors()->add("items.$i.warna_id", 'Warna tidak sesuai dengan model yang dipilih.');
                }
            }
        });
    }

    /** Data header pesanan yang sudah tervalidasi. */
    public function headerData(): array
    {
        return $this->safe()->only(['jenis', 'promosi_id', 'pelanggan_id', 'target_selesai', 'catatan_khusus', 'kontak_dihubungi']);
    }
}
