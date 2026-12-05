<?php

// Modul Stok & Pengadaan (Albram). File ini sudah dimuat di dalam group auth oleh routes/web.php.

use App\Http\Controllers\Stok\BahanBakuController;
use App\Http\Controllers\Stok\DistributorController;
use App\Http\Controllers\Stok\PiguraStandarController;
use Illuminate\Support\Facades\Route;

Route::prefix('stok')->name('stok.')->group(function () {

    // Pemilik + karyawan
    Route::middleware('role:pemilik,karyawan')->group(function () {
        Route::resource('pigura-standar', PiguraStandarController::class)
            ->parameters(['pigura-standar' => 'piguraStandar'])
            ->only(['index', 'edit', 'update']);

        Route::resource('bahan-baku', BahanBakuController::class)
            ->parameters(['bahan-baku' => 'bahanBaku'])
            ->except(['show', 'destroy']);

        Route::resource('distributor', DistributorController::class)->except(['show']);
    });
});
