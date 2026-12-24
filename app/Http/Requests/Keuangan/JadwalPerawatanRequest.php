<?php

namespace App\Http\Requests\Keuangan;

use Illuminate\Foundation\Http\FormRequest;

class JadwalPerawatanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tugas'              => ['required', 'string', 'max:100'],
            'interval_hari'      => ['required', 'integer', 'min:1'], // sejalan dengan CHECK ck_jadwal_interval
            'tanggal_berikutnya' => ['required', 'date'],
        ];
    }
}
