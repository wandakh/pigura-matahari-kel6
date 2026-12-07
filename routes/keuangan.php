<?php

// Modul Keuangan & Dashboard (Rafael). File ini sudah dimuat di dalam group auth oleh routes/web.php.

use App\Http\Controllers\Keuangan\JadwalPerawatanController;
use App\Http\Controllers\Keuangan\PengeluaranController;
use Illuminate\Support\Facades\Route;

Route::prefix('keuangan')->name('keuangan.')->group(function () {

    // Pemilik saja
    Route::middleware('role:pemilik')->group(function () {
        Route::resource('pengeluaran', PengeluaranController::class)->except(['show']);

        Route::resource('jadwal-perawatan', JadwalPerawatanController::class)
            ->parameters(['jadwal-perawatan' => 'jadwal'])
            ->except(['show', 'destroy']);
        Route::patch('jadwal-perawatan/{jadwal}/aktif', [JadwalPerawatanController::class, 'toggleAktif'])
            ->name('jadwal-perawatan.aktif');
    });
});
