<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Pelanggan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PelangganApiController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $filter = $request->validate([
            'q'     => ['nullable', 'string', 'max:100'],
            'jenis' => ['nullable', 'in:individu,institusi,reseller'],
        ]);

        $q = $filter['q'] ?? null;

        $daftar = Pelanggan::with('sumberInfo:id,nama')
            ->when($q, fn ($query) => $query->where(
                fn ($w) => $w->where('nama', 'like', "%{$q}%")->orWhere('no_hp', 'like', "%{$q}%")
            ))
            ->when($filter['jenis'] ?? null, fn ($query, $jenis) => $query->where('jenis', $jenis))
            ->orderByDesc('id')
            ->paginate(15);

        return $this->sukses($daftar, 'Daftar pelanggan berhasil diambil.');
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama'           => ['required', 'string', 'max:100'],
            'jenis'          => ['required', 'in:individu,institusi,reseller'],
            'no_hp'          => ['nullable', 'string', 'max:20'],
            'alamat'         => ['nullable', 'string', 'max:1000'],
            'sumber_info_id' => ['nullable', 'integer', 'exists:sumber_info,id'],
        ]);

        $pelanggan = Pelanggan::create($data);
        $pelanggan->load('sumberInfo:id,nama');

        return $this->sukses($pelanggan, 'Data pelanggan berhasil ditambahkan.', 201);
    }

    public function show(Pelanggan $pelanggan): JsonResponse
    {
        $pelanggan->load(['sumberInfo:id,nama', 'user:id,nama,username,email,aktif']);

        return $this->sukses($pelanggan, 'Detail pelanggan berhasil diambil.');
    }
}
