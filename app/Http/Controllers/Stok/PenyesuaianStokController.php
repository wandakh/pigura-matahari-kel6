<?php

namespace App\Http\Controllers\Stok;

use App\Http\Controllers\Controller;
use App\Models\BahanBaku;
use App\Models\PiguraStandar;
use Illuminate\Http\Request;

// Penyesuaian / koreksi stok manual (pemilik + karyawan — FR17, koreksi opname / kerusakan).
class PenyesuaianStokController extends Controller
{
    // View: stok.penyesuaian.create — $standar, $bahan
    public function create()
    {
        return view('stok.penyesuaian.create', [
            'standar' => PiguraStandar::orderBy('id')->get(),
            'bahan'   => BahanBaku::orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'jenis'  => ['required', 'in:pigura_standar,bahan_baku'],
            'item_id' => ['required', 'integer'],
            'aksi'   => ['required', 'in:tambah,kurang,atur'],
            'jumlah' => ['required', 'integer', 'min:0'],
        ]);

        $model = $data['jenis'] === 'pigura_standar'
            ? PiguraStandar::findOrFail($data['item_id'])
            : BahanBaku::findOrFail($data['item_id']);

        $stokLama = (int) $model->stok;
        $jumlah = (int) $data['jumlah'];

        $stokBaru = match ($data['aksi']) {
            'tambah' => $stokLama + $jumlah,
            'kurang' => $stokLama - $jumlah,
            'atur'   => $jumlah,
        };

        if ($stokBaru < 0) {
            return back()->withInput()->withErrors([
                'jumlah' => "Pengurangan melebihi stok saat ini ({$stokLama}). Stok tidak boleh negatif.",
            ]);
        }

        $model->forceFill(['stok' => $stokBaru])->save();

        $namaItem = $data['jenis'] === 'pigura_standar'
            ? 'Pigura Standar ' . $model->ukuran
            : $model->nama;

        return redirect()->route('stok.penyesuaian.create')
            ->with('sukses', "Stok {$namaItem} diperbarui: {$stokLama} → {$stokBaru}.");
    }
}
