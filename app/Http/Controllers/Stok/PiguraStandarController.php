<?php

namespace App\Http\Controllers\Stok;

use App\Http\Controllers\Controller;
use App\Models\PiguraStandar;
use Illuminate\Http\Request;

// Ukuran pigura standar sudah tetap (4R, 5R, 6R, 8R, 12R): hanya harga dan batas minimum yang bisa diubah.
class PiguraStandarController extends Controller
{
    // View: stok.pigura-standar.index — $daftar (5 ukuran; stok hanya ditampilkan)
    public function index()
    {
        return view('stok.pigura-standar.index', ['daftar' => PiguraStandar::orderBy('id')->get()]);
    }

    // View: stok.pigura-standar.edit — $piguraStandar
    public function edit(PiguraStandar $piguraStandar)
    {
        return view('stok.pigura-standar.edit', compact('piguraStandar'));
    }

    public function update(Request $request, PiguraStandar $piguraStandar)
    {
        $data = $request->validate([
            'harga'         => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'batas_minimum' => ['required', 'integer', 'min:0'],
        ]);

        $piguraStandar->forceFill($data)->save(); // hanya dua kolom ini, stok tidak ikut

        return redirect()->route('stok.pigura-standar.index')->with('sukses', 'Pigura ' . $piguraStandar->ukuran . ' diperbarui.');
    }
}
