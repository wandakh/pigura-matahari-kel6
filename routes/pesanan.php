<?php

// Modul Pesanan & Pembayaran (Rubail). File ini sudah dimuat di dalam group auth oleh routes/web.php.

use App\Http\Controllers\Pesanan\DataController;
use App\Http\Controllers\Pesanan\PesananController;
use Illuminate\Support\Facades\Route;

Route::prefix('pesanan')->name('pesanan.')->group(function () {

    // Semua role login: data pendukung dropdown
    Route::get('data/warna/{model}', [DataController::class, 'warna'])->name('data.warna');

    // Pemilik + karyawan
    Route::middleware('role:pemilik,karyawan')->group(function () {
        Route::resource('pesanan', PesananController::class)->only(['index', 'create', 'store', 'show']);
    });
});
