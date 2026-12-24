<?php

use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json([
    'status' => true,
    'pesan'  => 'API Pigura Matahari aktif.',
    'data'   => [
        'aplikasi' => config('app.name'),
        'waktu'    => now()->toIso8601String(),
    ],
]));
