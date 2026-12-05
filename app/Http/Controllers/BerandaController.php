<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Route;

class BerandaController extends Controller
{
    // View: beranda — variabel: $user, $menu (array label + url, hanya route yang sudah ada)
    public function index()
    {
        $user = auth()->user();

        $kandidat = match ($user->role) {
            'pemilik' => [
                'Katalog model'  => 'crm.model-pigura.index',
                'Pelanggan'      => 'crm.pelanggan.index',
                'Sumber info'    => 'crm.sumber-info.index',
                'Promosi'        => 'crm.promosi.index',
                'Akun karyawan'  => 'crm.akun-karyawan.index',
            ],
            'karyawan' => [
                'Katalog model'  => 'crm.model-pigura.index',
                'Pelanggan'      => 'crm.pelanggan.index',
                'Sumber info'    => 'crm.sumber-info.index',
            ],
            default => [
                'Katalog'        => 'crm.katalog',
                'Promosi aktif'  => 'crm.promosi-aktif',
                'Profil saya'    => 'crm.profil.edit',
            ],
        };

        $menu = collect($kandidat)
            ->filter(fn ($route) => Route::has($route))
            ->map(fn ($route, $label) => ['label' => $label, 'url' => route($route)])
            ->values();

        return view('beranda', compact('user', 'menu'));
    }
}
