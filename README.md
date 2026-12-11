# Sistem Informasi Operasional Pigura Matahari

Aplikasi web berbasis Laravel untuk mengelola operasional harian **Pigura Matahari Purwokerto** (Proyek Kelompok 6). Aplikasi ini menyatukan pencatatan pesanan toko maupun daring, verifikasi pembayaran, pengelolaan stok pigura standar dan bahan baku, pengadaan ke distributor (*Purchase Order*), hingga laporan keuangan serta pengingat perawatan mesin dalam satu sistem berbasis peran (*role-based access control*).

---

## Ringkasan Modul & Fitur per Role

Aplikasi membagi akses ke dalam tiga peran (`pemilik`, `karyawan`, dan `pelanggan`) yang diatur melalui middleware `auth`, `aktif`, dan `role` pada [routes/web.php](routes/web.php) beserta berkas rute per modul (`crm.php`, `pesanan.php`, `stok.php`, `keuangan.php`).

### 1. Pemilik (`pemilik`)
Memiliki akses penuh ke seluruh modul manajerial, master data, dan operasional:
- **Beranda Eksekutif**: Grafik omzet 7 hari & 30 hari, ringkasan pemasukan/pengeluaran harian, mingguan, dan bulanan, rincian pemasukan per metode bayar, total sisa tagihan belum lunas, serta ringkasan peringatan operasional.
- **Keuangan & Perawatan Mesin**: Dashboard keuangan, laporan keuangan, pencatatan pengeluaran operasional (termasuk pencatatan pengeluaran bahan baku otomatis dari penerimaan PO), pengelolaan jadwal perawatan berkala (tambah, ubah, aktif/nonaktif), serta konfirmasi dan riwayat perawatan.
- **Pesanan & Pembayaran**: Seluruh akses operasional pesanan staf ditambah pengelolaan master **Akun Pembayaran** (rekening transfer bank & QRIS statis).
- **Stok & Pengadaan**: Seluruh akses gudang staf ditambah pengelolaan **Purchase Order** (buat, edit, hapus draft, kirim ke distributor dengan konfirmasi, catat balasan, tandai dikirim), **Asisten Restok WhatsApp** (rekomendasi jumlah restok, deteksi item yang sedang dalam PO aktif, pembuatan Draft PO + tautan pesan WhatsApp), dan laporan **Riwayat Harga Beli**.
- **CRM & Manajemen Tim**: Kelola master **Model Pigura** & **Warna Pigura**, master **Sumber Info**, kelola **Promosi** dengan aturan potongan harga otomatis (persen atau nominal, cakupan semua/standar/custom, serta opsional khusus model tertentu), kelola data **Pelanggan**, serta manajemen **Akun Karyawan** (buat, ubah, reset kata sandi, aktif/nonaktif).

### 2. Karyawan (`karyawan`)
Fokus pada operasional harian toko, gudang, dan perawatan alat:
- **Beranda Operasional**: Daftar ringkas antrean konfirmasi pesanan, antrean verifikasi pembayaran, stok yang menipis, dan jadwal perawatan jatuh tempo.
- **Pesanan & Pembayaran**: Mencatat pesanan langsung di toko (*walk-in*) dengan dukungan promo aktif, mengelola antrean konfirmasi pesanan masuk (terima/tolak), memverifikasi bukti transfer/QRIS pelanggan, mencatat pembayaran tunai/toko, mengubah status pengerjaan, menyerahkan pesanan, hingga pembatalan pesanan.
- **Stok & Gudang**: Mengelola stok dan harga **Pigura Standar** (`4R`, `5R`, `6R`, `8R`, `12R`), master **Bahan Baku**, master **Distributor**, mencatat **Penerimaan Barang** dari PO (mendukung penerimaan parsial dan pencatatan pengeluaran bahan baku otomatis), melakukan **Penyesuaian Stok**, serta memantau daftar **Stok Menipis**.
- **CRM & Perawatan**: Mengelola data pelanggan (individu, institusi, reseller), melihat katalog & promosi aktif, serta mengonfirmasi pelaksanaan perawatan mesin yang jatuh tempo beserta riwayatnya.

### 3. Pelanggan (`pelanggan`)
Layanan mandiri untuk pemesanan dan pemantauan status secara daring:
- **Autentikasi Mandiri**: Registrasi akun pelanggan dengan email unik dan login menggunakan **email atau username** (dilindungi *rate limiter*).
- **Beranda Pelanggan**: Sorotan promo aktif dengan tombol **Gunakan Promo**, ringkasan progres pesanan aktif, dan total sisa tagihan.
- **Katalog & Promosi**: Menjelajahi model pigura aktif lengkap dengan pilihan warna, *badge* promo, harga diskon otomatis, filter **Sedang Promo**, serta daftar promosi aktif.
- **Pesanan Daring (`/pesanan/saya`)**: Membuat pesanan pigura standar maupun custom dengan penerapan potongan promo otomatis, memantau detail & sisa tagihan, mengunggah bukti pembayaran (DP minimal 25% atau pelunasan via transfer/QRIS), mengonfirmasi pesanan diterima, atau membatalkan pesanan yang belum diproses.
- **Profil**: Memperbarui data profil pribadi (nama, email, nomor HP, alamat, dan kata sandi) dengan verifikasi kata sandi saat ini saat mengubah email atau kata sandi.

---

## Tech Stack

Berdasarkan `composer.json`, `package.json`, dan konfigurasi skema database proyek ini:

| Lapisan | Teknologi & Versi |
| --- | --- |
| **Backend** | PHP `^8.3`, Laravel Framework `^13.17`, Laravel Tinker `^3.0` |
| **Frontend** | Blade Templates + Komponen UI kustom (`<x-ui.*>`), Tailwind CSS `^4.0` (`@tailwindcss/vite`), Vite `^8.0`, `laravel-vite-plugin ^3.1`, Font Inter (Bunny Fonts) |
| **Database** | MySQL `8.0.16+` atau MariaDB `10.4+` (skema SQL native di `database/sql/pigura_matahari_schema.sql`) |
| **Pengujian** | PHPUnit `^12.5.12`, Mockery `^1.6`, FakerPHP `^1.23`, Collision `^8.6` |
| **Dev Tools** | Laravel Pint `^1.27`, Laravel Pail `^1.2.5`, Laravel IDE Helper `^3.8`, Concurrently `^10.0.3` |

---

## Arsitektur Database & Keamanan

### Skema Database SQL-First
Proyek ini tidak menggunakan migrasi Laravel (`database/migrations/`), melainkan menggunakan skema SQL native di [`database/sql/pigura_matahari_schema.sql`](database/sql/pigura_matahari_schema.sql) yang memuat:
- **20 tabel** InnoDB (`users`, `sumber_info`, `pelanggan`, `model_pigura`, `warna_pigura`, `promosi`, `pigura_standar`, `bahan_baku`, `pesanan`, `detail_pesanan`, `akun_pembayaran`, `pembayaran`, `distributor`, `purchase_order`, `detail_po`, `penerimaan_barang`, `detail_penerimaan`, `pengeluaran`, `jadwal_perawatan`, `riwayat_perawatan`).
- **7 view** pelaporan & agregasi (`v_pesanan_tagihan`, `v_pemasukan_harian`, `v_laporan_harian`, `v_laporan_bulanan`, `v_stok_menipis`, `v_pengingat_perawatan`, `v_riwayat_harga_beli`).
- **7 trigger** untuk validasi pembayaran, kesesuaian item pesanan standar/custom, serta pembaruan stok otomatis saat barang diterima dan larangan ubah/hapus langsung pada `detail_penerimaan`.
- **4 stored procedure** (`sp_cek_pembayaran`, `sp_terima_pesanan`, `sp_batalkan_pesanan`, `sp_konfirmasi_perawatan`) untuk menjamin konsistensi transaksi stok dan jadwal perawatan.

### Kontrol Keamanan Bawaan
- **Proteksi Akun & Sesi**: Middleware `EnsureUserIsActive` otomatis mengeluarkan sesi bila akun dinonaktifkan, kolom `role` tidak dimasukkan ke `$fillable` untuk mencegah *mass assignment*, perubahan email/kata sandi profil wajib memverifikasi kata sandi saat ini disertai regenerasi sesi, dan *rate limiter* diterapkan pada `login`, `register`, serta `sensitive-action`.
- **Security Headers Global**: Middleware `SecurityHeaders` menyertakan `Content-Security-Policy`, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, `Cross-Origin-Opener-Policy`, serta `Cache-Control: no-store` untuk halaman terautentikasi.
- **Penyimpanan Bukti Pembayaran Privat**: Berkas bukti pembayaran disimpan pada disk privat (`local`), bukan `public`, dan hanya disajikan melalui rute terotorisasi (`pesanan.pembayaran.bukti`) bagi pemilik pesanan atau staf.

---

## Struktur Proyek

```text
app/
├── Actions/Auth/              # Registrasi pelanggan (RegisterPelangganAction)
├── Http/
│   ├── Controllers/
│   │   ├── Crm/               # Katalog, model/warna pigura, pelanggan, promosi, sumber info, akun karyawan
│   │   ├── Pesanan/           # Pesanan toko & daring, antrean konfirmasi, pembayaran, verifikasi, status
│   │   ├── Stok/              # Pigura standar, bahan baku, distributor, PO, penerimaan, penyesuaian, laporan
│   │   └── Keuangan/          # Dashboard keuangan, laporan, pengeluaran, jadwal & konfirmasi perawatan
│   ├── Middleware/            # EnsureUserIsActive, RoleMiddleware, SecurityHeaders
│   └── Requests/              # Form Request validasi per modul
├── Models/                    # 20 model tabel + 7 model view (V*)
├── Services/                  # PesananService, PenerimaanBarangService, RestokService
└── Support/                   # PesanDb (pemetaan pesan galat SQL/trigger ke pesan ramah pengguna)
database/
├── seeders/                   # DatabaseSeeder, DataContohSeeder, JadwalPerawatanSeeder
└── sql/                       # pigura_matahari_schema.sql (+ alter_users_email.sql, alter_promosi_potongan.sql)
docs/                          # PANDUAN-UI.md (panduan kolaborasi & komponen UI)
resources/
├── css/app.css                # Token tema Tailwind v4 (Navy + Sun Gold)
└── views/                     # Layout utama, komponen <x-ui.*>, toast notifikasi, dan halaman per modul
routes/
├── web.php                    # Autentikasi, beranda, dan pemuat rute modul
├── crm.php                    # Prefix /crm
├── pesanan.php                # Prefix /pesanan
├── stok.php                   # Prefix /stok
└── keuangan.php               # Prefix /keuangan
tests/
├── Concerns/BuatData.php      # Helper pembuatan data uji & penjaga database *_test
└── Feature/                   # 25 berkas Feature Test (171 pengujian)
```

---

## Instalasi Lokal

### Prasyarat
- **PHP** `>= 8.3` beserta ekstensi standar Laravel & PDO MySQL
- **Composer** `2.x`
- **Node.js** & **npm**
- **MySQL** `8.0.16+` atau **MariaDB** `10.4+` (misalnya melalui Laragon atau XAMPP)

### Langkah Setup

1. **Clone repositori dan pasang dependensi**
   ```bash
   git clone https://github.com/wandakh/pigura-matahari-kel6.git
   cd pigura-matahari-kel6
   composer install
   npm install
   npm run build
   ```

2. **Siapkan berkas lingkungan (`.env`)**
   ```bash
   cp .env.example .env
   php artisan key:generate
   php artisan storage:link
   ```
   Sesuaikan pengaturan database dan driver sesi/cache di `.env` (penting: ubah `DB_CONNECTION`, `SESSION_DRIVER`, `CACHE_STORE`, dan `QUEUE_CONNECTION` karena skema SQL proyek ini tidak menyertakan tabel `sessions`/`cache`/`jobs`):
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=pigura_matahari
   DB_USERNAME=root
   DB_PASSWORD=

   SESSION_DRIVER=file
   CACHE_STORE=file
   QUEUE_CONNECTION=sync
   ```

3. **Impor skema database (jangan jalankan `php artisan migrate`)**
   
   Skrip SQL akan otomatis membuat ulang database `pigura_matahari` beserta 20 tabel, 7 view, 7 trigger, 4 stored procedure, dan data referensi awal:
   ```bash
   mysql -u root -p < database/sql/pigura_matahari_schema.sql
   ```
   *(Atau impor berkas `database/sql/pigura_matahari_schema.sql` melalui tab **Import** di phpMyAdmin / HeidiSQL. Bagi yang memperbarui dari skema versi lama tanpa menghapus data, jalankan skrip tambahan `database/sql/alter_users_email.sql` dan `database/sql/alter_promosi_potongan.sql`.)*

4. **Jalankan seeder akun dan data contoh**
   ```bash
   # Wajib: membuat akun uji coba pemilik, karyawan1, dan pelanggan1
   php artisan db:seed

   # Opsional: mengisi katalog contoh, akun pembayaran contoh, pelanggan walk-in/reseller, dan promosi
   php artisan db:seed --class=DataContohSeeder

   # Opsional: menambahkan jadwal perawatan contoh yang langsung jatuh tempo hari ini
   php artisan db:seed --class=JadwalPerawatanSeeder
   ```

   **Akun bawaan hasil `DatabaseSeeder`** (kata sandi semua akun: `password123`; login mendukung username maupun email):

   | Role | Username | Email | Nama |
   | --- | --- | --- | --- |
   | Pemilik | `pemilik` | — | Pemilik Pigura Matahari |
   | Karyawan | `karyawan1` | — | Staf Toko 1 |
   | Pelanggan | `pelanggan1` | `pelanggan1@piguramatahari.id` | Budi Santoso |

5. **Jalankan aplikasi secara lokal**
   ```bash
   php artisan serve
   ```
   Atau gunakan mode pengembangan bersama Vite (*hot reload*):
   ```bash
   composer run dev
   ```
   Buka `http://127.0.0.1:8000` di peramban. *(Bila sebelumnya menjalankan `npm run dev` lalu menghentikannya, pastikan berkas `public/hot` sudah terhapus agar halaman memakai aset hasil `npm run build`.)*

---

## Menjalankan Pengujian (`php artisan test`)

Proyek ini memiliki **25 berkas Feature Test** dengan total **171 kasus uji** di `tests/Feature/` yang mencakup autentikasi (email/username), registrasi, proteksi ubah kredensial profil, hak akses (RBAC), keamanan (header, CSP, privasi bukti bayar, anti-IDOR), katalog & filter promo, pelanggan, aturan potongan promosi, akun karyawan, akun pembayaran, pesanan toko & daring, antrean konfirmasi, status pesanan, pembayaran, master stok, PO & hapus draft PO, asisten restok WhatsApp, penerimaan barang & pengeluaran bahan baku otomatis, penyesuaian & stok menipis, pengeluaran, perawatan mesin, dashboard, laporan, hingga relasi model.

### Persiapan Database Pengujian (`*_test`)

Sebagian pengujian (`KonfirmasiTest`, `PesananTokoTest`, `StatusPesananTest`, dan `PerawatanTest`) memanggil *stored procedure* MySQL yang melakukan `COMMIT` transaksi secara eksplisit. Oleh karena itu, pengujian **wajib dijalankan pada database terpisah berakhiran `_test`** (pengecekan dilakukan di `Tests\Concerns\BuatData::butuhDatabaseTes()`).

1. **Salin konfigurasi lingkungan pengujian**
   ```bash
   cp env.testing.example .env.testing
   ```
   Pastikan `APP_KEY` di `.env.testing` diisi (salin nilai `APP_KEY` dari `.env` lokal) dan kredensial MySQL sesuai lingkungan Anda:
   ```env
   APP_ENV=testing
   APP_KEY=base64:...
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=pigura_matahari_test
   DB_USERNAME=root
   DB_PASSWORD=
   SESSION_DRIVER=array
   CACHE_STORE=array
   QUEUE_CONNECTION=sync
   ```

2. **Buat database `pigura_matahari_test` dan impor skema**
   > **Perhatian:** Baris 9–11 pada `database/sql/pigura_matahari_schema.sql` berisi perintah `DROP DATABASE IF EXISTS pigura_matahari; CREATE DATABASE pigura_matahari; USE pigura_matahari;`. Jangan langsung mengimpornya tanpa mengganti nama database, agar database utama `pigura_matahari` tidak terhapus.

   Buat database kosong `pigura_matahari_test`, lalu impor salinan skema dengan nama database diarahkan ke `pigura_matahari_test`. Contoh melalui PowerShell:
   ```powershell
   (Get-Content database/sql/pigura_matahari_schema.sql -Raw) -replace '\bpigura_matahari\b', 'pigura_matahari_test' | mysql -u root
   ```
   Atau melalui Bash (Git Bash / Linux / macOS):
   ```bash
   sed 's/\bpigura_matahari\b/pigura_matahari_test/g' database/sql/pigura_matahari_schema.sql | mysql -u root
   ```

### Perintah Pengujian

Jalankan seluruh rangkaian pengujian:
```bash
php artisan test
```
Atau lewat skrip Composer (membersihkan cache konfigurasi terlebih dahulu):
```bash
composer test
```
Menjalankan berkas atau kasus uji tertentu:
```bash
# Satu berkas pengujian
php artisan test tests/Feature/KeamananTest.php

# Filter nama pengujian tertentu
php artisan test --filter=test_login_berhasil
```

---

## Tim Pengembang & Pembagian Modul (Kelompok 6)

| Anggota | NIM | Peran | Modul & Branch | Tabel Utama (ERD) |
| --- | --- | --- | --- | --- |
| **Wanda Khoirunnisa** | `109062500002` | Ketua Kelompok & Tech Lead | **Akun & CRM** (`feat/auth-crm`) | `users`, `sumber_info`, `pelanggan`, `model_pigura`, `warna_pigura`, `promosi` |
| **Rubail** | `109062500098` | Developer | **Pesanan & Pembayaran** (`feat/pesanan-pembayaran`) | `pesanan`, `detail_pesanan`, `akun_pembayaran`, `pembayaran` |
| **Albram Diazvilla Suyata** | `109062500049` | Developer | **Stok & Pengadaan** (`feat/stok-pengadaan`) | `pigura_standar`, `bahan_baku`, `distributor`, `purchase_order`, `detail_po`, `penerimaan_barang`, `detail_penerimaan` |
| **Rafael Abednego** | `109062500011` | Developer | **Keuangan & Perawatan** (`feat/keuangan-dashboard`) | `pengeluaran`, `jadwal_perawatan`, `riwayat_perawatan` (+ 7 view laporan) |

---

## Dokumentasi Tambahan

- [`DESIGN.md`](DESIGN.md) — Spesifikasi sistem desain dan arah visual aplikasi.
- [`docs/PANDUAN-UI.md`](docs/PANDUAN-UI.md) — Panduan kolaborasi tim, pembagian modul per branch, dan referensi komponen Blade `<x-ui.*>`.

---

## Lisensi

Proyek ini menggunakan lisensi [MIT](https://opensource.org/licenses/MIT).
