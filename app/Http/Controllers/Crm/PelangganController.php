<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Crm\PelangganRequest;
use App\Models\Pelanggan;
use App\Models\SumberInfo;
use Illuminate\Http\Request;

class PelangganController extends Controller
{
    // View: crm.pelanggan.index — $pelanggan (paginator, relasi sumberInfo), $q
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $pelanggan = Pelanggan::with('sumberInfo')
            ->when($q !== '', fn ($query) => $query->where(
                fn ($w) => $w->where('nama', 'like', "%{$q}%")->orWhere('no_hp', 'like', "%{$q}%")
            ))
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        return view('crm.pelanggan.index', compact('pelanggan', 'q'));
    }

    // View: crm.pelanggan.create — $sumberInfo (dropdown)
    public function create()
    {
        return view('crm.pelanggan.create', ['sumberInfo' => SumberInfo::orderBy('nama')->get()]);
    }


    public function store(PelangganRequest $request)
    {
        $pelanggan = new Pelanggan();
        $pelanggan->forceFill($request->validated() + ['user_id' => null])->save();

        return redirect()->route('crm.pelanggan.index')->with('sukses', 'Pelanggan ditambahkan.');
    }


    public function edit(Pelanggan $pelanggan)
    {
        return view('crm.pelanggan.edit', [
            'pelanggan'  => $pelanggan,
            'sumberInfo' => SumberInfo::orderBy('nama')->get(),
        ]);
    }

   
    public function update(PelangganRequest $request, Pelanggan $pelanggan)
    {
        $pelanggan->forceFill($request->validated())->save();

        return redirect()->route('crm.pelanggan.index')->with('sukses', 'Data pelanggan diperbarui.');
    }
}
