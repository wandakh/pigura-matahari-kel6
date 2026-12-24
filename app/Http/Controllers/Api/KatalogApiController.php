<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\ModelPigura;
use App\Models\PiguraStandar;
use App\Models\Promosi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class KatalogApiController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        $models = ModelPigura::where('aktif', true)
            ->with('warna')
            ->when($q !== '', fn ($query) => $query->where('nama', 'like', "%{$q}%"))
            ->orderBy('nama')
            ->get()
            ->map(fn (ModelPigura $m) => $this->formatModel($m));

        $ukuranStandar = PiguraStandar::orderBy('id')->get(['id', 'ukuran', 'harga', 'stok']);

        $promosiAktif = Promosi::with('modelPigura:id,nama')
            ->sedangBerlaku()
            ->orderByDesc('nilai_potongan')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Promosi $p) => $this->formatPromosi($p));

        return $this->sukses([
            'model_pigura'   => $models,
            'pigura_standar' => $ukuranStandar,
            'promosi_aktif'  => $promosiAktif,
        ], 'Katalog pigura berhasil diambil.');
    }

    public function show(ModelPigura $modelPigura): JsonResponse
    {
        $modelPigura->load('warna');

        return $this->sukses($this->formatModel($modelPigura), 'Detail model pigura berhasil diambil.');
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama'      => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'harga'     => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'foto'      => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'warna'     => ['nullable', 'array'],
            'warna.*'   => ['required', 'string', 'max:50'],
        ]);

        $fotoPath = null;
        if ($request->hasFile('foto')) {
            $fotoPath = $request->file('foto')->store('model-pigura', 'public');
        }

        $model = new ModelPigura();
        $model->forceFill([
            'nama'      => $data['nama'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'harga'     => $data['harga'],
            'foto'      => $fotoPath,
            'aktif'     => true,
        ])->save();

        foreach ($data['warna'] ?? [] as $namaWarna) {
            $model->warna()->firstOrCreate(['nama_warna' => trim($namaWarna)]);
        }

        $model->load('warna');

        return $this->sukses($this->formatModel($model), 'Model pigura berhasil ditambahkan.', 201);
    }

    public function promosi(): JsonResponse
    {
        $promosi = Promosi::with('modelPigura:id,nama')
            ->sedangBerlaku()
            ->orderByDesc('nilai_potongan')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Promosi $p) => $this->formatPromosi($p));

        return $this->sukses($promosi, 'Daftar promosi aktif berhasil diambil.');
    }

    private function formatModel(ModelPigura $m): array
    {
        return [
            'id'        => $m->id,
            'nama'      => $m->nama,
            'deskripsi' => $m->deskripsi,
            'harga'     => (float) $m->harga,
            'aktif'     => (bool) $m->aktif,
            'foto'      => $m->foto,
            'foto_url'  => $m->foto ? url(Storage::disk('public')->url($m->foto)) : null,
            'warna'     => $m->warna->map(fn ($w) => [
                'id'         => $w->id,
                'nama_warna' => $w->nama_warna,
            ])->values(),
        ];
    }

    private function formatPromosi(Promosi $p): array
    {
        return [
            'id'             => $p->id,
            'judul'          => $p->judul,
            'isi'            => $p->isi,
            'jenis_potongan' => $p->jenis_potongan,
            'nilai_potongan' => (float) $p->nilai_potongan,
            'label_potongan' => $p->labelPotongan(),
            'berlaku_untuk'  => $p->berlaku_untuk,
            'label_cakupan'  => $p->labelCakupan(),
            'model_id'       => $p->model_id,
            'mulai'          => $p->mulai,
            'selesai'        => $p->selesai,
        ];
    }
}
