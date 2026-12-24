<?php

// Modul Stok & Pengadaan (Albram). File ini sudah dimuat di dalam group auth oleh routes/web.php.

use App\Http\Controllers\Stok\BahanBakuController;
use App\Http\Controllers\Stok\DistributorController;
use App\Http\Controllers\Stok\PenerimaanBarangController;
use App\Http\Controllers\Stok\PenyesuaianStokController;
use App\Http\Controllers\Stok\PiguraStandarController;
use App\Http\Controllers\Stok\PurchaseOrderController;
use App\Http\Controllers\Stok\StokLaporanController;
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

        Route::resource('penerimaan', PenerimaanBarangController::class)
            ->parameters(['penerimaan' => 'penerimaan'])
            ->only(['index', 'create', 'store', 'show']);

        Route::get('penyesuaian', [PenyesuaianStokController::class, 'create'])->name('penyesuaian.create');
        Route::post('penyesuaian', [PenyesuaianStokController::class, 'store'])->name('penyesuaian.store');

        Route::get('menipis', [StokLaporanController::class, 'menipis'])->name('menipis');
    });

    // Pemilik saja: purchase order & riwayat harga beli
    Route::middleware('role:pemilik')->group(function () {
        Route::resource('purchase-order', PurchaseOrderController::class)
            ->parameters(['purchase-order' => 'purchaseOrder']);
        Route::patch('purchase-order/{purchaseOrder}/kirim', [PurchaseOrderController::class, 'kirim'])->name('purchase-order.kirim');
        Route::patch('purchase-order/{purchaseOrder}/balasan', [PurchaseOrderController::class, 'balasan'])->name('purchase-order.balasan');
        Route::patch('purchase-order/{purchaseOrder}/dikirim', [PurchaseOrderController::class, 'dikirim'])->name('purchase-order.dikirim');

        Route::get('riwayat-harga', [StokLaporanController::class, 'riwayatHarga'])->name('riwayat-harga');
        Route::post('menipis/pesan-wa', [StokLaporanController::class, 'pesanRestokWa'])->name('menipis.pesan-wa');
    });
});
