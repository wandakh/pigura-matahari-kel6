<?php

namespace App\Http\Controllers\Stok;

use App\Http\Controllers\Controller;
use App\Http\Requests\Stok\DistributorRequest;
use App\Models\Distributor;
use App\Support\PesanDb;
use Illuminate\Database\QueryException;

class DistributorController extends Controller
{
    // View: stok.distributor.index — $daftar
    public function index()
    {
        return view('stok.distributor.index', ['daftar' => Distributor::orderBy('nama')->get()]);
    }

    // View: stok.distributor.create
    public function create()
    {
        return view('stok.distributor.create');
    }

    public function store(DistributorRequest $request)
    {
        $distributor = new Distributor();
        $distributor->forceFill($request->validated())->save();

        return redirect()->route('stok.distributor.index')->with('sukses', 'Distributor ditambahkan.');
    }

    // View: stok.distributor.edit — $distributor
    public function edit(Distributor $distributor)
    {
        return view('stok.distributor.edit', compact('distributor'));
    }

    public function update(DistributorRequest $request, Distributor $distributor)
    {
        $distributor->forceFill($request->validated())->save();

        return redirect()->route('stok.distributor.index')->with('sukses', 'Distributor diperbarui.');
    }

    public function destroy(Distributor $distributor)
    {
        try {
            $distributor->delete();
        } catch (QueryException $e) {
            return back()->withErrors(['hapus' => PesanDb::ramah($e)]); // mis. sudah dipakai purchase order
        }

        return redirect()->route('stok.distributor.index')->with('sukses', 'Distributor dihapus.');
    }
}
