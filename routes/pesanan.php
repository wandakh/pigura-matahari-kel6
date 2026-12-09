<?php

// Modul Pesanan & Pembayaran (Rubail). File ini sudah dimuat di dalam group auth oleh routes/web.php.

use App\Http\Controllers\Pesanan\AkunPembayaranController;
use App\Http\Controllers\Pesanan\DataController;
use App\Http\Controllers\Pesanan\KonfirmasiController;
use App\Http\Controllers\Pesanan\PesananController;
use App\Http\Controllers\Pesanan\PesananSayaController;
use App\Http\Controllers\Pesanan\StatusController;
use Illuminate\Support\Facades\Route;

Route::prefix('pesanan')->name('pesanan.')->group(function () {

    // Semua role login: data pendukung dropdown
    Route::get('data/warna/{model}', [DataController::class, 'warna'])->name('data.warna');

    // Pemilik saja: master rekening bank & QRIS statis (Matriks ERD 6.1)
    Route::middleware('role:pemilik')->group(function () {
        Route::resource('akun-pembayaran', AkunPembayaranController::class)
            ->parameters(['akun-pembayaran' => 'akunPembayaran'])
            ->except(['show', 'destroy']);
        Route::patch('akun-pembayaran/{akunPembayaran}/aktif', [AkunPembayaranController::class, 'toggleAktif'])
            ->name('akun-pembayaran.aktif');
    });

    // Pemilik + karyawan
    Route::middleware('role:pemilik,karyawan')->group(function () {
        Route::resource('pesanan', PesananController::class)->only(['index', 'create', 'store', 'show']);

        Route::get('antrean', [KonfirmasiController::class, 'index'])->name('antrean.index');
        Route::get('antrean/{pesanan}', [KonfirmasiController::class, 'show'])->name('antrean.show');
        Route::post('antrean/{pesanan}/konfirmasi', [KonfirmasiController::class, 'konfirmasi'])->name('antrean.konfirmasi');
        Route::post('antrean/{pesanan}/tolak', [KonfirmasiController::class, 'tolak'])->name('antrean.tolak');

        Route::patch('pesanan/{pesanan}/status', [StatusController::class, 'ubah'])->name('status');
        Route::patch('pesanan/{pesanan}/serahkan', [StatusController::class, 'serahkan'])->name('serahkan');
        Route::patch('pesanan/{pesanan}/batalkan', [StatusController::class, 'batalkan'])->name('batalkan');
    });

    // Pelanggan saja
    Route::middleware('role:pelanggan')->prefix('saya')->name('saya.')->group(function () {
        Route::get('/', [PesananSayaController::class, 'index'])->name('index');
        Route::get('buat', [PesananSayaController::class, 'create'])->name('create');
        Route::post('/', [PesananSayaController::class, 'store'])->name('store');
        Route::get('{pesanan}', [PesananSayaController::class, 'show'])->name('show');
        Route::patch('{pesanan}/batal', [PesananSayaController::class, 'batal'])->name('batal');
    });
});
