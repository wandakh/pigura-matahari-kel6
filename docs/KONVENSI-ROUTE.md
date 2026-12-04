# Konvensi Route per Modul

`routes/web.php` sudah memuat 4 file modul **di dalam group `auth`**. Jadi di file modul:
- **Jangan** menambah `->middleware('auth')` lagi.
- Batasi akses per peran dengan `->middleware('role:...')` (bisa banyak peran dipisah koma).

| Modul | File | Prefix URL | Prefix nama route | Folder controller | Folder view |
| --- | --- | --- | --- | --- | --- |
| Akun & CRM (Wanda) | `routes/crm.php` | `/crm` | `crm.` | `Controllers/Crm` | `views/crm` |
| Pesanan & Pembayaran (Rubail) | `routes/pesanan.php` | `/pesanan` | `pesanan.` | `Controllers/Pesanan` | `views/pesanan` |
| Stok & Pengadaan (Albram) | `routes/stok.php` | `/stok` | `stok.` | `Controllers/Stok` | `views/stok` |
| Keuangan & Dashboard (Rafael) | `routes/keuangan.php` | `/keuangan` | `keuangan.` | `Controllers/Keuangan` | `views/keuangan` |

## Aturan penamaan
- URL huruf kecil dengan tanda hubung: `/stok/purchase-order`, bukan `/stok/purchaseOrder`.
- Nama route = `modul.sumber.aksi`: `pesanan.pesanan.index`, `stok.purchase-order.store`.
- Pakai `Route::resource(...)` bila bisa; ganti nama parameter lewat `->parameters([...])` supaya cocok dengan nama variabel di controller (route-model binding).
- Nama view mengikuti nama route: route `pesanan.pesanan.index` → `resources/views/pesanan/pesanan/index.blade.php`.
- Di atas tiap method controller tulis komentar `// View: nama.view — variabel: $a, $b` sebagai kontrak data untuk tahap view.

## Template group di file modul
```php
<?php

use Illuminate\Support\Facades\Route;

Route::prefix('pesanan')->name('pesanan.')->group(function () {

    // Pemilik + karyawan
    Route::middleware('role:pemilik,karyawan')->group(function () {
        // Route::resource('pesanan', PesananController::class);
    });

    // Pelanggan saja
    Route::middleware('role:pelanggan')->group(function () {
        // ...
    });
});
```

## Aturan lintas modul (pengingat)
Boleh membaca (`SELECT`) tabel modul lain, dilarang `INSERT/UPDATE/DELETE` ke tabel di luar modul sendiri.
