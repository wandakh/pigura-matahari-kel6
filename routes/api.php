<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\KatalogApiController;
use App\Http\Controllers\Api\KeuanganApiController;
use App\Http\Controllers\Api\PelangganApiController;
use App\Http\Controllers\Api\PembayaranApiController;
use App\Http\Controllers\Api\PesananApiController;
use App\Http\Controllers\Api\StokApiController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// Endpoint publik (kesehatan server, autentikasi, katalog & promosi aktif)
Route::get('/health', function () {
    $dbOk = true;
    try {
        DB::select('SELECT 1');
    } catch (\Throwable) {
        $dbOk = false;
    }

    return response()->json([
        'status' => $dbOk,
        'pesan'  => $dbOk ? 'API Pigura Matahari aktif.' : 'API aktif, namun koneksi database bermasalah.',
        'data'   => [
            'aplikasi' => config('app.name'),
            'database' => $dbOk ? 'terhubung' : 'gagal',
            'waktu'    => now()->toIso8601String(),
        ],
    ], $dbOk ? 200 : 503);
});

Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthApiController::class, 'login'])->middleware('throttle:login');
    Route::post('/register', [AuthApiController::class, 'register'])->middleware('throttle:register');
});

Route::get('/katalog', [KatalogApiController::class, 'index']);
Route::get('/katalog/{modelPigura}', [KatalogApiController::class, 'show']);
Route::get('/promosi', [KatalogApiController::class, 'promosi']);

// Endpoint terproteksi Sanctum Bearer Token
Route::middleware(['auth:sanctum', 'aktif'])->group(function () {
    Route::prefix('auth')->group(function () {
        Route::get('/me', [AuthApiController::class, 'me']);
        Route::post('/logout', [AuthApiController::class, 'logout']);
    });

    // Akun pembayaran aktif & pesanan (pelanggan hanya melihat/mengelola pesanan miliknya sendiri)
    Route::get('/akun-pembayaran', [PembayaranApiController::class, 'akunPembayaran']);
    Route::get('/pesanan', [PesananApiController::class, 'index']);
    Route::post('/pesanan', [PesananApiController::class, 'store']);
    Route::get('/pesanan/{pesanan}', [PesananApiController::class, 'show']);
    Route::post('/pesanan/{pesanan}/batalkan', [PesananApiController::class, 'batalkan']);
    Route::post('/pesanan/{pesanan}/pembayaran', [PembayaranApiController::class, 'store']);

    // Khusus staf (pemilik & karyawan)
    Route::middleware('role:pemilik,karyawan')->group(function () {
        Route::get('/pelanggan', [PelangganApiController::class, 'index']);
        Route::post('/pelanggan', [PelangganApiController::class, 'store']);
        Route::get('/pelanggan/{pelanggan}', [PelangganApiController::class, 'show']);

        Route::post('/pesanan/{pesanan}/konfirmasi', [PesananApiController::class, 'konfirmasi']);
        Route::patch('/pesanan/{pesanan}/status', [PesananApiController::class, 'ubahStatus']);
        Route::post('/pembayaran/{pembayaran}/verifikasi', [PembayaranApiController::class, 'verifikasi']);

        Route::prefix('stok')->group(function () {
            Route::get('/pigura-standar', [StokApiController::class, 'piguraStandar']);
            Route::get('/bahan-baku', [StokApiController::class, 'bahanBaku']);
            Route::get('/menipis', [StokApiController::class, 'menipis']);
            Route::get('/distributor', [StokApiController::class, 'distributor']);
        });
    });

    // Khusus pemilik
    Route::middleware('role:pemilik')->group(function () {
        Route::post('/katalog', [KatalogApiController::class, 'store']);

        Route::prefix('keuangan')->group(function () {
            Route::get('/dashboard', [KeuanganApiController::class, 'dashboard']);
            Route::get('/pengeluaran', [KeuanganApiController::class, 'pengeluaranIndex']);
            Route::post('/pengeluaran', [KeuanganApiController::class, 'pengeluaranStore']);
            Route::get('/laporan', [KeuanganApiController::class, 'laporan']);
        });
    });
});
