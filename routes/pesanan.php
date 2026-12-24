<?php

// Modul Pesanan & Pembayaran (Rubail). File ini sudah dimuat di dalam group auth oleh routes/web.php.

use App\Http\Controllers\Pesanan\AkunPembayaranController;
use App\Http\Controllers\Pesanan\DataController;
use App\Http\Controllers\Pesanan\KonfirmasiController;
use App\Http\Controllers\Pesanan\PembayaranController;
use App\Http\Controllers\Pesanan\PesananController;
use App\Http\Controllers\Pesanan\PesananSayaController;
use App\Http\Controllers\Pesanan\StatusController;
use App\Http\Controllers\Pesanan\VerifikasiPembayaranController;
use Illuminate\Support\Facades\Route;

Route::prefix('pesanan')->name('pesanan.')->group(function () {

    // Semua role login: data pendukung dropdown & bukti pembayaran (otorisasi dicek di controller)
    Route::get('data/warna/{model}', [DataController::class, 'warna'])->name('data.warna');
    Route::get('pembayaran/{pembayaran}/bukti', [PembayaranController::class, 'bukti'])->name('pembayaran.bukti');

    // Pemilik saja: master rekening bank & QRIS statis (Matriks ERD 6.1)
    Route::middleware('role:pemilik')->group(function () {
        Route::resource('akun-pembayaran', AkunPembayaranController::class)
            ->parameters(['akun-pembayaran' => 'akunPembayaran'])
            ->except(['show', 'destroy']);
        Route::patch('akun-pembayaran/{akunPembayaran}/aktif', [AkunPembayaranController::class, 'toggleAktif'])
            ->name('akun-pembayaran.aktif');
    });

    // Pemilik + karyawan: pesanan toko, antrean konfirmasi, status, pencatatan & verifikasi pembayaran
    Route::middleware('role:pemilik,karyawan')->group(function () {
        Route::resource('pesanan', PesananController::class)->only(['index', 'create', 'store', 'show']);
        Route::post('pesanan/{pesanan}/pembayaran', [PembayaranController::class, 'storeToko'])->name('pembayaran.store');

        Route::get('antrean', [KonfirmasiController::class, 'index'])->name('antrean.index');
        Route::get('antrean/{pesanan}', [KonfirmasiController::class, 'show'])->name('antrean.show');
        Route::post('antrean/{pesanan}/konfirmasi', [KonfirmasiController::class, 'konfirmasi'])->name('antrean.konfirmasi');
        Route::post('antrean/{pesanan}/tolak', [KonfirmasiController::class, 'tolak'])->name('antrean.tolak');

        Route::get('verifikasi', [VerifikasiPembayaranController::class, 'index'])->name('verifikasi.index');
        Route::get('verifikasi/{pembayaran}', [VerifikasiPembayaranController::class, 'show'])->name('verifikasi.show');
        Route::patch('verifikasi/{pembayaran}/terima', [VerifikasiPembayaranController::class, 'terima'])->name('verifikasi.terima');
        Route::patch('verifikasi/{pembayaran}/tolak', [VerifikasiPembayaranController::class, 'tolak'])->name('verifikasi.tolak');

        Route::patch('pesanan/{pesanan}/status', [StatusController::class, 'ubah'])->name('status');
        Route::patch('pesanan/{pesanan}/serahkan', [StatusController::class, 'serahkan'])->name('serahkan');
        Route::patch('pesanan/{pesanan}/batalkan', [StatusController::class, 'batalkan'])->name('batalkan');
    });

    // Pelanggan saja: pesanan daring & unggah bukti pembayaran sendiri
    Route::middleware('role:pelanggan')->prefix('saya')->name('saya.')->group(function () {
        Route::get('/', [PesananSayaController::class, 'index'])->name('index');
        Route::get('buat', [PesananSayaController::class, 'create'])->name('create');
        Route::post('/', [PesananSayaController::class, 'store'])->name('store');
        Route::get('{pesanan}', [PesananSayaController::class, 'show'])->name('show');
        Route::post('{pesanan}/pembayaran', [PembayaranController::class, 'storeDaring'])
            ->middleware('throttle:sensitive-action')
            ->name('pembayaran.store');
        Route::patch('{pesanan}/diterima', [PesananSayaController::class, 'konfirmasiDiterima'])->name('diterima');
        Route::patch('{pesanan}/batal', [PesananSayaController::class, 'batal'])->name('batal');
    });
});
