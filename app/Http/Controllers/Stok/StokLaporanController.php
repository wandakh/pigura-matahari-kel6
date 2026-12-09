<?php

namespace App\Http\Controllers\Stok;

use App\Http\Controllers\Controller;
use App\Models\Distributor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Laporan stok menipis (v_stok_menipis) & riwayat harga beli distributor (v_riwayat_harga_beli).
class StokLaporanController extends Controller
{
    // View: stok.menipis — $daftar (dari v_stok_menipis), $distributor (untuk pesan cepat distributor)
    public function menipis()
    {
        $daftar = DB::table('v_stok_menipis')
            ->orderBy('jenis')
            ->orderBy('barang')
            ->get();

        $distributor = Distributor::orderBy('nama')->get();

        return view('stok.menipis', compact('daftar', 'distributor'));
    }

    // View: stok.riwayat-harga — $daftar (dari v_riwayat_harga_beli), $q   [pemilik]
    public function riwayatHarga(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $daftar = DB::table('v_riwayat_harga_beli')
            ->when($q !== '', fn ($query) => $query->where(
                fn ($w) => $w->where('barang', 'like', "%{$q}%")->orWhere('distributor', 'like', "%{$q}%")
            ))
            ->orderByDesc('tanggal')
            ->paginate(20)
            ->withQueryString();

        return view('stok.riwayat-harga', compact('daftar', 'q'));
    }
}
