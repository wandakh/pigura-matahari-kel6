<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Crm\PromosiRequest;
use App\Models\Promosi;

class PromosiController extends Controller
{
    // View: crm.promosi.index — $promosi (paginator, relasi pembuat)   [pemilik]
    public function index()
    {
        $promosi = Promosi::with('pembuat')->orderByDesc('id')->paginate(10);

        return view('crm.promosi.index', compact('promosi'));
    }

    // View: crm.promosi.create
    public function create()
    {
        return view('crm.promosi.create');
    }

    public function store(PromosiRequest $request)
    {
        $promosi = new Promosi();
        $promosi->forceFill($request->validated() + [
            'dibuat_oleh' => auth()->id(),
            'aktif'       => true,
        ])->save();

        return redirect()->route('crm.promosi.index')->with('sukses', 'Promosi dibuat.');
    }

    // View: crm.promosi.edit — $promosi
    public function edit(Promosi $promosi)
    {
        return view('crm.promosi.edit', compact('promosi'));
    }

    public function update(PromosiRequest $request, Promosi $promosi)
    {
        $promosi->forceFill($request->validated())->save();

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
        $hariIni = today()->toDateString();

        $promosi = Promosi::where('aktif', true)
            ->where(fn ($q) => $q->whereNull('mulai')->orWhere('mulai', '<=', $hariIni))
            ->where(fn ($q) => $q->whereNull('selesai')->orWhere('selesai', '>=', $hariIni))
            ->orderByDesc('id')
            ->get();

        return view('crm.promosi.aktif', compact('promosi'));
    }
}
