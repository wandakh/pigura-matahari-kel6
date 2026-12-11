<div align="center">
  <img src="assets/banner-pm.jpg" alt="Pigura Matahari Purwokerto" width="380" />

  <h1>Pigura Matahari Purwokerto</h1>
  <p>Sistem informasi operasional toko pigura — pesanan toko & daring, verifikasi pembayaran, stok bahan baku, pengadaan (PO), hingga laporan keuangan.</p>

  <p>
    <img src="https://img.shields.io/badge/PHP-8.3%2B-0B224B?style=flat-square&logo=php&logoColor=white" alt="PHP 8.3+" />
    <img src="https://img.shields.io/badge/Laravel-13-0B224B?style=flat-square&logo=laravel&logoColor=white" alt="Laravel 13" />
    <img src="https://img.shields.io/badge/Tailwind_CSS-4-0B224B?style=flat-square&logo=tailwindcss&logoColor=white" alt="Tailwind CSS 4" />
    <img src="https://img.shields.io/badge/MySQL-8%2B_%2F_MariaDB-C89116?style=flat-square&logo=mysql&logoColor=white" alt="MySQL 8+" />
    <img src="https://img.shields.io/badge/Tests-171_Feature_Tests-C89116?style=flat-square&logo=phpunit&logoColor=white" alt="171 Feature Tests" />
  </p>
</div>

---

## Ringkasan

Aplikasi web internal dan portal pelanggan untuk **Pigura Matahari Purwokerto** (Proyek Kelompok 6). Seluruh transaksi inti—mulai dari pemotongan stok pigura standar saat pesanan diterima, penambahan stok otomatis saat barang PO masuk, hingga penjadwalan perawatan mesin—dijaga konsistensinya langsung di tingkat database (*SQL-first* dengan *views*, *triggers*, dan *stored procedures*).

---

## Pratinjau Antarmuka

**Portal Pemilik — Ringkasan Bisnis**
![Dashboard Pemilik](assets/dashboard-pemilik.jpg)

| Portal Karyawan — Meja Kerja Harian | Portal Pelanggan — Status Pesanan |
| :---: | :---: |
| ![Dashboard Karyawan](assets/dashboard-karyawan.jpg) | ![Dashboard Pelanggan](assets/dashboard-pelanggan.jpg) |

---

## Fitur Utama per Role

| Role | Fokus Utama | Modul yang Diakses |
| --- | --- | --- |
| **Pemilik** | Pemantauan bisnis, keuangan, & master data | Beranda eksekutif (omzet 7/30 hari), laporan keuangan, pengeluaran (termasuk pengeluaran bahan baku otomatis dari penerimaan PO), jadwal perawatan, Purchase Order & asisten restok WhatsApp, riwayat harga beli, akun pembayaran (bank/QRIS), model & warna pigura, promosi potongan otomatis, akun karyawan, serta seluruh operasional pesanan & stok. |
| **Karyawan** | Operasional harian toko & gudang | Catat pesanan toko (dengan dukungan promo), antrean konfirmasi pesanan, verifikasi pembayaran, update status/penyerahan, stok pigura standar (`4R`–`12R`) & bahan baku, penerimaan barang PO (parsial & catat pengeluaran otomatis), penyesuaian stok, data pelanggan, dan konfirmasi perawatan mesin. |
| **Pelanggan** | Pemesanan mandiri & pelacakan | Registrasi & login (email/username), profil terproteksi kata sandi, katalog pigura dengan *badge* & filter promo, buat pesanan daring (standar/custom) dengan diskon otomatis, unggah bukti transfer/QRIS, lacak progres pesanan & sisa tagihan. |

---

## Alur Singkat Pesanan

```mermaid
flowchart LR
    A["Pesanan Masuk<br/>(Toko / Daring)"] --> B["Konfirmasi Staf<br/>(sp_terima_pesanan)"]
    B -->|Stok cukup| C["Diterima &<br/>Stok Dipotong"]
    B -->|Stok kurang| D["Menunggu Bahan"]
    D -->|Stok tersedia| B
    C --> E["Pembayaran &<br/>Verifikasi Bukti"]
    E --> F["Dikerjakan → Selesai"]
    F -->|Lunas| G["Diserahkan / Diterima"]
```

---

## Tech Stack

- **Backend:** PHP `^8.3`, Laravel `^13.17`
- **Frontend:** Blade + komponen UI `<x-ui.*>`, Tailwind CSS `^4.0`, Vite `^8.0`
- **Database:** MySQL `8.0.16+` / MariaDB `10.4+` (`database/sql/pigura_matahari_schema.sql`)
- **Pengujian:** PHPUnit `^12.5` (25 berkas Feature Test / 171 kasus uji)

---

## Menjalankan Secara Lokal (Ringkas)

```bash
git clone https://github.com/wandakh/pigura-matahari-kel6.git
cd pigura-matahari-kel6
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
php artisan storage:link
```

1. Atur `.env` ke MySQL (`DB_DATABASE=pigura_matahari`) serta `SESSION_DRIVER=file` dan `CACHE_STORE=file`.
2. Impor skema database tanpa menjalankan `php artisan migrate`:
   ```bash
   mysql -u root -p < database/sql/pigura_matahari_schema.sql
   ```
3. Jalankan seeder akun bawaan dan server lokal:
   ```bash
   php artisan db:seed
   php artisan serve
   ```

> [!NOTE]
> Dokumentasi teknis lengkap—termasuk daftar akun uji coba, arsitektur 20 tabel / 7 view / 7 trigger / 4 stored procedure, struktur folder, serta panduan konfigurasi `.env.testing` dan pengujian `php artisan test`—tersedia di **[README.md](../README.md)**.

---

## Tim Pengembang — Kelompok 6

| Anggota | NIM | Peran | Modul & Cakupan |
| --- | --- | --- | --- |
| **Wanda Khoirunnisa** | `109062500002` | Tech Lead | **Akun & CRM** — Autentikasi, RBAC, katalog model & warna pigura, pelanggan, sumber info, promosi, akun karyawan, pondasi UI |
| **Rubail** | `109062500098` | Developer | **Pesanan & Pembayaran** — Pesanan toko & daring, antrean konfirmasi, akun pembayaran, pencatatan & verifikasi pembayaran, status pesanan |
| **Albram Diazvilla Suyata** | `109062500049` | Developer | **Stok & Pengadaan** — Pigura standar, bahan baku, distributor, Purchase Order, penerimaan barang, penyesuaian & stok menipis |
| **Rafael Abednego** | `109062500011` | Developer | **Keuangan & Perawatan** — Dashboard keuangan, laporan harian/bulanan, pengeluaran, jadwal & konfirmasi perawatan mesin |

---

## Dokumen Lainnya

- [Dokumentasi Teknis Lengkap (`README.md`)](../README.md)
- [Panduan Kolaborasi & Komponen UI (`docs/PANDUAN-UI.md`)](../docs/PANDUAN-UI.md)
- [Sistem Desain (`DESIGN.md`)](../DESIGN.md)
