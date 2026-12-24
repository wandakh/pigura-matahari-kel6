<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\BahanBaku;
use App\Models\Distributor;
use App\Models\PiguraStandar;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class StokApiController extends Controller
{
    use ApiResponse;

    public function piguraStandar(): JsonResponse
    {
        $data = PiguraStandar::orderBy('id')->get();

        return $this->sukses($data, 'Daftar stok pigura standar berhasil diambil.');
    }

    public function bahanBaku(): JsonResponse
    {
        $data = BahanBaku::orderBy('nama')->get();

        return $this->sukses($data, 'Daftar stok bahan baku berhasil diambil.');
    }

    public function menipis(): JsonResponse
    {
        $data = DB::table('v_stok_menipis')
            ->orderBy('jenis')
            ->orderBy('barang')
            ->get();

        return $this->sukses($data, 'Daftar stok menipis berhasil diambil.');
    }

    public function distributor(): JsonResponse
    {
        $data = Distributor::orderBy('nama')->get();

        return $this->sukses($data, 'Daftar distributor berhasil diambil.');
    }
}
