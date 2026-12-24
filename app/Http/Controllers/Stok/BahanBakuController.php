<?php

namespace App\Http\Controllers\Stok;

use App\Http\Controllers\Controller;
use App\Http\Requests\Stok\BahanBakuRequest;
use App\Models\BahanBaku;

class BahanBakuController extends Controller
{
    // View: stok.bahan-baku.index — $daftar (stok ditampilkan, tidak bisa diedit)
    public function index()
    {
        return view('stok.bahan-baku.index', ['daftar' => BahanBaku::orderBy('nama')->get()]);
    }

    // View: stok.bahan-baku.create
    public function create()
    {
        return view('stok.bahan-baku.create');
    }

    public function store(BahanBakuRequest $request)
    {
        $bahan = new BahanBaku();
        $bahan->forceFill($request->validated() + ['stok' => 0])->save(); // stok awal selalu 0

        return redirect()->route('stok.bahan-baku.index')->with('sukses', 'Bahan baku ditambahkan.');
    }

    // View: stok.bahan-baku.edit — $bahanBaku
    public function edit(BahanBaku $bahanBaku)
    {
        return view('stok.bahan-baku.edit', compact('bahanBaku'));
    }

    public function update(BahanBakuRequest $request, BahanBaku $bahanBaku)
    {
        $bahanBaku->forceFill($request->validated())->save();

        return redirect()->route('stok.bahan-baku.index')->with('sukses', 'Bahan baku diperbarui.');
    }
}
