<?php

namespace App\Http\Controllers\Stok;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class StokMenipisController extends Controller
{
    // View: stok.menipis — $menipis (dari v_stok_menipis: jenis ['bahan_baku'|'pigura_standar'], id, barang, stok, batas_minimum)
    public function index()
    {
        $menipis = DB::table('v_stok_menipis')->orderBy('jenis')->orderBy('barang')->get();

        return view('stok.menipis', compact('menipis'));
    }
}
