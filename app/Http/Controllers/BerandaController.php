<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();

        $kandidat = match ($user->role) {
            'pemilik' => [
                'Dashboard'             => 'keuangan.dashboard',
                'Laporan keuangan'      => 'keuangan.laporan',
                'Pengeluaran'           => 'keuangan.pengeluaran.index',
                'Jadwal perawatan'      => 'keuangan.jadwal-perawatan.index',
                'Pesanan'               => 'pesanan.pesanan.index',
                'Antrean konfirmasi'    => 'pesanan.antrean.index',
                'Verifikasi pembayaran' => 'pesanan.verifikasi.index',
                'Akun pembayaran'       => 'pesanan.akun-pembayaran.index',
                'Purchase order'        => 'stok.purchase-order.index',
                'Penerimaan barang'     => 'stok.penerimaan.index',
                'Stok pigura standar'   => 'stok.pigura-standar.index',
                'Bahan baku'            => 'stok.bahan-baku.index',
                'Distributor'           => 'stok.distributor.index',
                'Penyesuaian stok'      => 'stok.penyesuaian.create',
                'Stok menipis'          => 'stok.menipis',
                'Katalog model'         => 'crm.model-pigura.index',
                'Pelanggan'             => 'crm.pelanggan.index',
                'Sumber info'           => 'crm.sumber-info.index',
                'Promosi'               => 'crm.promosi.index',
                'Akun karyawan'         => 'crm.akun-karyawan.index',
            ],
            'karyawan' => [
                'Pesanan'               => 'pesanan.pesanan.index',
                'Catat pesanan toko'    => 'pesanan.pesanan.create',
                'Antrean konfirmasi'    => 'pesanan.antrean.index',
                'Verifikasi pembayaran' => 'pesanan.verifikasi.index',
                'Penerimaan barang'     => 'stok.penerimaan.index',
                'Penyesuaian stok'      => 'stok.penyesuaian.create',
                'Stok menipis'          => 'stok.menipis',
                'Perawatan jatuh tempo' => 'keuangan.perawatan.index',
                'Katalog'               => 'crm.katalog',
                'Promosi aktif'         => 'crm.promosi-aktif',
                'Pelanggan'             => 'crm.pelanggan.index',
            ],
            default => [
                'Pesan sekarang' => 'pesanan.saya.create',
                'Pesanan saya'   => 'pesanan.saya.index',
                'Katalog'        => 'crm.katalog',
                'Promosi aktif'  => 'crm.promosi-aktif',
                'Profil saya'    => 'crm.profil.edit',
            ],
        };

        // Filter hanya route yang sudah terdaftar agar modul yang belum aktif tidak menghasilkan tautan rusak.
        $menu = collect($kandidat)
            ->filter(fn (string $route): bool => Route::has($route))
            ->map(fn (string $route, string $label): array => ['label' => $label, 'url' => route($route)])
            ->values();

        return view('beranda', compact('user', 'menu'));
    }
}
