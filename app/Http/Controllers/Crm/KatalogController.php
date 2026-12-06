<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Models\ModelPigura;

class KatalogController extends Controller
{
    // View: crm.katalog — variabel: $models (koleksi model aktif, tiap model membawa relasi 'warna')
    public function index()
    {
        $models = ModelPigura::where('aktif', true)->with('warna')->orderBy('nama')->get();

        return view('crm.katalog', compact('models'));
    }
}
