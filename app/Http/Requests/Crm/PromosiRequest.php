<?php

namespace App\Http\Requests\Crm;

use Illuminate\Foundation\Http\FormRequest;

class PromosiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $aturanSelesai = ['nullable', 'date'];
        if ($this->filled('mulai')) {
            $aturanSelesai[] = 'after_or_equal:mulai';
        }

        $jenisPotongan = $this->input('jenis_potongan', 'persen');
        $aturanNilai = ['nullable', 'numeric', 'min:0'];
        $aturanNilai[] = $jenisPotongan === 'persen' ? 'max:100' : 'max:9999999999.99';

        return [
            'judul'          => ['required', 'string', 'max:150'],
            'isi'            => ['nullable', 'string'],
            'jenis_potongan' => ['nullable', 'in:persen,nominal'],
            'nilai_potongan' => $aturanNilai,
            'berlaku_untuk'  => ['nullable', 'in:semua,standar,custom'],
            'model_id'       => ['nullable', 'integer', 'exists:model_pigura,id'],
            'mulai'          => ['nullable', 'date'],
            'selesai'        => $aturanSelesai,
        ];
    }

    /** Nilai validasi dengan default aman bila input opsional dikosongkan. */
    public function dataTersimpan(): array
    {
        $v = $this->validated();

        return [
            'judul'          => $v['judul'],
            'isi'            => $v['isi'] ?? null,
            'jenis_potongan' => $v['jenis_potongan'] ?? 'persen',
            'nilai_potongan' => round((float) ($v['nilai_potongan'] ?? 0), 2),
            'berlaku_untuk'  => $v['berlaku_untuk'] ?? 'semua',
            'model_id'       => ! empty($v['model_id']) ? (int) $v['model_id'] : null,
            'mulai'          => $v['mulai'] ?? null,
            'selesai'        => $v['selesai'] ?? null,
        ];
    }
}
