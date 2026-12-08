<?php

// Modul Keuangan & Dashboard (Rafael). File ini sudah dimuat di dalam group auth oleh routes/web.php.

use App\Http\Controllers\Keuangan\DashboardController;
use App\Http\Controllers\Keuangan\JadwalPerawatanController;
use App\Http\Controllers\Keuangan\LaporanController;
use App\Http\Controllers\Keuangan\PengeluaranController;
use App\Http\Controllers\Keuangan\PerawatanController;
use Illuminate\Support\Facades\Route;

Route::prefix('keuangan')->name('keuangan.')->group(function () {

    // Pemilik saja
    Route::middleware('role:pemilik')->group(function () {
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('laporan', [LaporanController::class, 'index'])->name('laporan');

        Route::resource('pengeluaran', PengeluaranController::class)->except(['show']);

        Route::resource('jadwal-perawatan', JadwalPerawatanController::class)
            ->parameters(['jadwal-perawatan' => 'jadwal'])
            ->except(['show', 'destroy']);
        Route::patch('jadwal-perawatan/{jadwal}/aktif', [JadwalPerawatanController::class, 'toggleAktif'])
            ->name('jadwal-perawatan.aktif');
    });

    // Pemilik + karyawan: konfirmasi perawatan
    Route::middleware('role:pemilik,karyawan')->group(function () {
        Route::get('perawatan', [PerawatanController::class, 'index'])->name('perawatan.index');
        Route::get('perawatan/{jadwal}/konfirmasi', [PerawatanController::class, 'create'])->name('perawatan.create');
        Route::post('perawatan/{jadwal}/konfirmasi', [PerawatanController::class, 'store'])->name('perawatan.store');
        Route::get('perawatan/{jadwal}/riwayat', [PerawatanController::class, 'riwayat'])->name('perawatan.riwayat');
    });
});
