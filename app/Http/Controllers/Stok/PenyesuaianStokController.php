<?php

namespace App\Http\Controllers\Stok;

use App\Http\Controllers\Controller;
use App\Models\BahanBaku;
use App\Models\PiguraStandar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
            'jenis'   => ['required', 'in:pigura_standar,bahan_baku'],
            'item_id' => ['required', 'integer'],
            'aksi'    => ['required', 'in:tambah,kurang,atur'],
            'jumlah'  => ['required', 'integer', 'min:0', 'max:1000000'],
        ]);

        $hasil = DB::transaction(function () use ($data): array {
            $model = $data['jenis'] === 'pigura_standar'
                ? PiguraStandar::whereKey($data['item_id'])->lockForUpdate()->firstOrFail()
                : BahanBaku::whereKey($data['item_id'])->lockForUpdate()->firstOrFail();

            $stokLama = (int) $model->stok;
            $jumlah = (int) $data['jumlah'];

            $stokBaru = match ($data['aksi']) {
                'tambah' => $stokLama + $jumlah,
                'kurang' => $stokLama - $jumlah,
                'atur'   => $jumlah,
            };

            if ($stokBaru < 0) {
                return ['error' => "Pengurangan melebihi stok saat ini ({$stokLama}). Stok tidak boleh negatif."];
            }

            $model->forceFill(['stok' => $stokBaru])->save();

            $namaItem = $data['jenis'] === 'pigura_standar'
                ? 'Pigura Standar ' . $model->ukuran
                : $model->nama;

            return [
                'namaItem' => $namaItem,
                'stokLama' => $stokLama,
                'stokBaru' => $stokBaru,
            ];
        });

        if (isset($hasil['error'])) {
            return back()->withInput()->withErrors(['jumlah' => $hasil['error']]);
        }

        return redirect()->route('stok.penyesuaian.create')
            ->with('sukses', "Stok {$hasil['namaItem']} diperbarui: {$hasil['stokLama']} → {$hasil['stokBaru']}.");
    }
}
