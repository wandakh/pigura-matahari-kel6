<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Models\ModelPigura;
use App\Models\Promosi;

class KatalogController extends Controller
{
    // View: crm.katalog — variabel: $models (koleksi model aktif + warna), $promosiAktif (promo aktif yang punya potongan)
    public function index()
    {
        $models = ModelPigura::where('aktif', true)->with('warna')->orderBy('nama')->get();
        $promosiAktif = Promosi::with('modelPigura')
            ->sedangBerlaku()
            ->where('nilai_potongan', '>', 0)
            ->orderByDesc('nilai_potongan')
            ->orderByDesc('id')
            ->get();

        return view('crm.katalog', compact('models', 'promosiAktif'));
    }
}
