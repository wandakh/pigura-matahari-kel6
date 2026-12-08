<?php

// Modul Stok & Pengadaan (Albram). File ini sudah dimuat di dalam group auth oleh routes/web.php.

use App\Http\Controllers\Stok\BahanBakuController;
use App\Http\Controllers\Stok\DistributorController;
use App\Http\Controllers\Stok\PenerimaanController;
use App\Http\Controllers\Stok\PenyesuaianStokController;
use App\Http\Controllers\Stok\PiguraStandarController;
use App\Http\Controllers\Stok\PurchaseOrderController;
use App\Http\Controllers\Stok\StokMenipisController;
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

        Route::get('penerimaan', [PenerimaanController::class, 'index'])->name('penerimaan.index');
        Route::get('penerimaan/{purchaseOrder}', [PenerimaanController::class, 'show'])->name('penerimaan.show');
        Route::get('penerimaan/{purchaseOrder}/buat', [PenerimaanController::class, 'create'])->name('penerimaan.create');
        Route::post('penerimaan/{purchaseOrder}', [PenerimaanController::class, 'store'])->name('penerimaan.store');

        Route::get('penyesuaian', [PenyesuaianStokController::class, 'create'])->name('penyesuaian.create');
        Route::post('penyesuaian', [PenyesuaianStokController::class, 'store'])->name('penyesuaian.store');
        Route::get('menipis', [StokMenipisController::class, 'index'])->name('menipis');
    });

    // Pemilik saja: purchase order
    Route::middleware('role:pemilik')->group(function () {
        Route::resource('purchase-order', PurchaseOrderController::class)
            ->parameters(['purchase-order' => 'purchaseOrder'])
            ->except(['destroy']);
        Route::patch('purchase-order/{purchaseOrder}/kirim', [PurchaseOrderController::class, 'kirim'])->name('purchase-order.kirim');
        Route::patch('purchase-order/{purchaseOrder}/balasan', [PurchaseOrderController::class, 'balasan'])->name('purchase-order.balasan');
        Route::patch('purchase-order/{purchaseOrder}/dikirim', [PurchaseOrderController::class, 'dikirim'])->name('purchase-order.dikirim');
    });
});
