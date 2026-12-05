<?php

// Modul Akun & CRM (Wanda).

use App\Http\Controllers\Crm\KatalogController;
use App\Http\Controllers\Crm\ModelPiguraController;
use App\Http\Controllers\Crm\WarnaPiguraController;
use Illuminate\Support\Facades\Route;

Route::prefix('crm')->name('crm.')->group(function () {

    // Semua role yang sudah login
    Route::get('katalog', [KatalogController::class, 'index'])->name('katalog');

    // Pemilik + karyawan
    Route::middleware('role:pemilik,karyawan')->group(function () {
        Route::resource('model-pigura', ModelPiguraController::class)
            ->parameters(['model-pigura' => 'modelPigura'])
            ->except(['show', 'destroy']);
        Route::patch('model-pigura/{modelPigura}/aktif', [ModelPiguraController::class, 'toggleAktif'])
            ->name('model-pigura.aktif');

        Route::resource('model-pigura.warna', WarnaPiguraController::class)
            ->parameters(['model-pigura' => 'modelPigura', 'warna' => 'warna'])
            ->except(['show', 'create']);
    });
});
