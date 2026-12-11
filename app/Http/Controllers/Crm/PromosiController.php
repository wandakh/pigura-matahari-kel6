<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Crm\PromosiRequest;
use App\Models\ModelPigura;
use App\Models\Promosi;

class PromosiController extends Controller
{
    // View: crm.promosi.index — $promosi (paginator, relasi pembuat & modelPigura)   [pemilik]
    public function index()
    {
        $promosi = Promosi::with(['pembuat', 'modelPigura'])->orderByDesc('id')->paginate(10);

        return view('crm.promosi.index', compact('promosi'));
    }

    // View: crm.promosi.create — $models
    public function create()
    {
        $models = ModelPigura::where('aktif', true)->orderBy('nama')->get(['id', 'nama']);

        return view('crm.promosi.create', compact('models'));
    }

    public function store(PromosiRequest $request)
    {
        $promosi = new Promosi();
        $promosi->forceFill($request->dataTersimpan() + [
            'dibuat_oleh' => auth()->id(),
            'aktif'       => true,
        ])->save();

        return redirect()->route('crm.promosi.index')->with('sukses', 'Promosi dibuat.');
    }

    // View: crm.promosi.edit — $promosi, $models
    public function edit(Promosi $promosi)
    {
        $models = ModelPigura::orderBy('nama')->get(['id', 'nama']);

        return view('crm.promosi.edit', compact('promosi', 'models'));
    }

    public function update(PromosiRequest $request, Promosi $promosi)
    {
        $promosi->forceFill($request->dataTersimpan())->save();

        return redirect()->route('crm.promosi.index')->with('sukses', 'Promosi diperbarui.');
    }

    public function toggleAktif(Promosi $promosi)
    {
        $promosi->aktif = ! $promosi->aktif;
        $promosi->save();

        return back()->with('sukses', $promosi->aktif ? 'Promosi diaktifkan.' : 'Promosi dinonaktifkan.');
    }

    // View: crm.promosi.aktif — $promosi (koleksi promosi yang sedang berlaku)   [semua role login]
    public function aktif()
    {
        $promosi = Promosi::with('modelPigura')
            ->sedangBerlaku()
            ->orderByDesc('id')
            ->get();

        return view('crm.promosi.aktif', compact('promosi'));
    }
}
