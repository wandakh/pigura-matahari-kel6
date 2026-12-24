<?php

// Modul Akun & CRM (Wanda).

use App\Http\Controllers\Crm\AkunKaryawanController;
use App\Http\Controllers\Crm\KatalogController;
use App\Http\Controllers\Crm\ModelPiguraController;
use App\Http\Controllers\Crm\PelangganController;
use App\Http\Controllers\Crm\ProfilController;
use App\Http\Controllers\Crm\PromosiController;
use App\Http\Controllers\Crm\SumberInfoController;
use App\Http\Controllers\Crm\WarnaPiguraController;
use Illuminate\Support\Facades\Route;

Route::prefix('crm')->name('crm.')->group(function () {

    // Semua role yang sudah login
    Route::get('katalog', [KatalogController::class, 'index'])->name('katalog');

    Route::get('promosi-aktif', [PromosiController::class, 'aktif'])->name('promosi-aktif');

    // Pelanggan: profil sendiri (selalu berdasarkan akun yang login, tidak ada id di URL)
    Route::middleware('role:pelanggan')->group(function () {
        Route::get('profil', [ProfilController::class, 'edit'])->name('profil.edit');
        Route::put('profil', [ProfilController::class, 'update'])
            ->middleware('throttle:sensitive-action')
            ->name('profil.update');
    });

    // Pemilik + karyawan (FR19: pengelolaan data pelanggan)
    Route::middleware('role:pemilik,karyawan')->group(function () {
        Route::resource('pelanggan', PelangganController::class)
            ->only(['index', 'create', 'store', 'edit', 'update']);
    });

    // Pemilik saja (Matriks ERD 6.1: model_pigura, warna_pigura, sumber_info, promosi, users)
    Route::middleware('role:pemilik')->group(function () {
        Route::resource('model-pigura', ModelPiguraController::class)
            ->parameters(['model-pigura' => 'modelPigura'])
            ->except(['show', 'destroy']);
        Route::patch('model-pigura/{modelPigura}/aktif', [ModelPiguraController::class, 'toggleAktif'])
            ->name('model-pigura.aktif');

        Route::resource('model-pigura.warna', WarnaPiguraController::class)
            ->parameters(['model-pigura' => 'modelPigura', 'warna' => 'warna'])
            ->except(['show', 'create']);

        Route::resource('sumber-info', SumberInfoController::class)
            ->parameters(['sumber-info' => 'sumberInfo'])
            ->except(['show', 'create']);

        Route::resource('promosi', PromosiController::class)->except(['show', 'destroy']);
        Route::patch('promosi/{promosi}/aktif', [PromosiController::class, 'toggleAktif'])->name('promosi.toggle');

        Route::resource('akun-karyawan', AkunKaryawanController::class)
            ->parameters(['akun-karyawan' => 'akun'])
            ->except(['show']);
        Route::patch('akun-karyawan/{akun}/password', [AkunKaryawanController::class, 'resetPassword'])
            ->name('akun-karyawan.password');
        Route::patch('akun-karyawan/{akun}/aktif', [AkunKaryawanController::class, 'toggleAktif'])
            ->name('akun-karyawan.aktif');
    });
});
