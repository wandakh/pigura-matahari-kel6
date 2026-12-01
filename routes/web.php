<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

// Halaman Landing / Katalog Publik
Route::get('/', function () {
    return redirect()->route('login');
});

// Autentikasi 1 Pintu untuk Pemilik, Karyawan, & Pelanggan
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');


Route::middleware('auth')->group(function () {
    require __DIR__ . '/crm.php';
    require __DIR__ . '/pesanan.php';
    require __DIR__ . '/stok.php';
    require __DIR__ . '/keuangan.php';
});