<?php

namespace App\Http\Controllers\Pesanan;

use App\Http\Controllers\Controller;
use App\Models\ModelPigura;

class DataController extends Controller
{
    // JSON untuk dropdown berantai di form pesanan: daftar warna milik satu model.
    public function warna(ModelPigura $model)
    {
        $isStaf = in_array(auth()->user()?->role, ['pemilik', 'karyawan'], true);
        abort_unless($model->aktif || $isStaf, 404);

        return response()->json(
            $model->warna()->orderBy('nama_warna')->get(['id', 'nama_warna'])
        );
    }
}
