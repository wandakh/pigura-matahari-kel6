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
    <a href="https://gitdiagram.com/wandakh/pigura-matahari-kel6"><img src="https://img.shields.io/badge/Architecture-GitDiagram-0B224B?style=flat-square&logo=mermaid&logoColor=white" alt="Architecture Diagram" /></a>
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

<details>
<summary><strong>Lihat Diagram Arsitektur Sistem (Interaktif — tiap komponen bisa diklik ke kode sumber)</strong></summary>

```mermaid
flowchart TD

subgraph group_platform_auth["Platform Auth & Dashboard"]
  node_auth_controller["Auth Controller<br/>[AuthController.php]"]
  node_register_action["Register Pelanggan Action"]
  node_beranda_controller["Beranda Dashboard Controller"]
  node_rbac_middleware["RBAC Middleware Bootstrap<br/>[app.php]"]
  node_domain_models["Eloquent Domain Models"]
end

subgraph group_pesanan_pembayaran["Orders & Payments"]
  node_pesanan_toko_controller["Store Order Controller"]
  node_pesanan_saya_controller["My Orders Controller"]
  node_pesanan_service["Pesanan Service<br/>[PesananService.php]"]
  node_pembayaran_controller["Pembayaran Controller"]
  node_pesanan_model["Pesanan Model<br/>[Pesanan.php]"]
  node_pembayaran_model["Pembayaran Model<br/>[Pembayaran.php]"]
  node_pesan_db["PesanDb Helper<br/>[PesanDb.php]"]
end

subgraph group_stok_pengadaan["Stock & Procurement"]
  node_purchase_order_controller["Purchase Order Controller"]
  node_restok_service["Restok Service<br/>[RestokService.php]"]
  node_penerimaan_service["Penerimaan Barang Service"]
  node_stok_master_controller["Stock Master Controller"]
end

subgraph group_crm_katalog["CRM & Catalog"]
  node_katalog_controller["Katalog Controller"]
  node_pelanggan_crm_controller["Pelanggan CRM Controller"]
  node_promosi_model["Promosi Model<br/>[Promosi.php]"]
  node_model_pigura_model["Model Pigura Model<br/>[ModelPigura.php]"]
end

subgraph group_keuangan_perawatan["Finance & Maintenance"]
  node_keuangan_dashboard_controller["Keuangan Dashboard Controller"]
  node_pengeluaran_model["Pengeluaran Model<br/>[Pengeluaran.php]"]
  node_perawatan_controller["Perawatan Schedule Controller"]
end

node_pelanggan_actor(("Pelanggan Actor"))
node_karyawan_actor(("Karyawan Actor"))
node_pemilik_actor(("Pemilik Actor"))
node_mysql_database[("MySQL Schema, Views & SP<br/>[pigura_matahari_schema.sql]")]

node_pelanggan_actor -->|"registers and logs in"| node_auth_controller
node_karyawan_actor -->|"creates store orders"| node_pesanan_toko_controller
node_pemilik_actor -->|"views executive dashboard"| node_beranda_controller
node_auth_controller -->|"delegates to"| node_register_action
node_register_action -->|"creates user pelanggan"| node_domain_models
node_auth_controller -.->|"guarded by"| node_rbac_middleware
node_beranda_controller -->|"reads orders"| node_pesanan_model
node_beranda_controller -->|"reads payments queue"| node_pembayaran_model
node_beranda_controller -->|"reads active promosi"| node_promosi_model
node_beranda_controller -->|"queries pelanggan pengeluaran"| node_domain_models
node_pesanan_toko_controller -->|"delegates to"| node_pesanan_service
node_pesanan_toko_controller -->|"formats db errors"| node_pesan_db
node_pesanan_saya_controller -->|"delegates to"| node_pesanan_service
node_pesanan_saya_controller -->|"formats db errors"| node_pesan_db
node_pembayaran_controller -->|"checks tagihan nominal"| node_pesanan_service
node_pembayaran_controller -->|"formats db errors"| node_pesan_db
node_pembayaran_controller -->|"creates pembayaran records"| node_pembayaran_model
node_pesanan_service -->|"creates pesanan rows"| node_pesanan_model
node_pesanan_service -->|"applies promosi discount"| node_promosi_model
node_pesanan_service -->|"prices pigura models"| node_model_pigura_model
node_pesanan_service -->|"uses standards details"| node_domain_models
node_pesanan_service -->|"writes via procedures"| node_mysql_database
node_pesanan_model -->|"belongs to promosi"| node_promosi_model
node_pembayaran_model -->|"belongs to pesanan"| node_pesanan_model
node_purchase_order_controller -->|"consults active pos"| node_restok_service
node_purchase_order_controller -->|"formats db errors"| node_pesan_db
node_purchase_order_controller -->|"uses distributors materials"| node_domain_models
node_restok_service -->|"reads stock distributors"| node_domain_models
node_penerimaan_service -->|"receives purchase orders"| node_domain_models
node_penerimaan_service -->|"records auto pengeluaran"| node_pengeluaran_model
node_stok_master_controller -.->|"manages raw materials"| node_domain_models
node_katalog_controller -->|"shows pigura catalog"| node_model_pigura_model
node_katalog_controller -->|"filters promosi badges"| node_promosi_model
node_pelanggan_crm_controller -.->|"manages pelanggan records"| node_domain_models
node_promosi_model -->|"belongs to model"| node_model_pigura_model
node_keuangan_dashboard_controller -.->|"summarizes finance data"| node_pengeluaran_model
node_perawatan_controller -.->|"schedules machine maintenance"| node_domain_models

click node_auth_controller "https://github.com/wandakh/pigura-matahari-kel6/blob/dev/app/Http/Controllers/AuthController.php"
click node_register_action "https://github.com/wandakh/pigura-matahari-kel6/blob/dev/app/Actions/Auth/RegisterPelangganAction.php"
click node_beranda_controller "https://github.com/wandakh/pigura-matahari-kel6/blob/dev/app/Http/Controllers/BerandaController.php"
click node_rbac_middleware "https://github.com/wandakh/pigura-matahari-kel6/blob/dev/bootstrap/app.php"
click node_domain_models "https://github.com/wandakh/pigura-matahari-kel6/tree/dev/app/Models"
click node_pesanan_toko_controller "https://github.com/wandakh/pigura-matahari-kel6/blob/dev/app/Http/Controllers/Pesanan/PesananController.php"
click node_pesanan_saya_controller "https://github.com/wandakh/pigura-matahari-kel6/blob/dev/app/Http/Controllers/Pesanan/PesananSayaController.php"
click node_pesanan_service "https://github.com/wandakh/pigura-matahari-kel6/blob/dev/app/Services/PesananService.php"
click node_pembayaran_controller "https://github.com/wandakh/pigura-matahari-kel6/blob/dev/app/Http/Controllers/Pesanan/PembayaranController.php"
click node_pesanan_model "https://github.com/wandakh/pigura-matahari-kel6/blob/dev/app/Models/Pesanan.php"
click node_pembayaran_model "https://github.com/wandakh/pigura-matahari-kel6/blob/dev/app/Models/Pembayaran.php"
click node_pesan_db "https://github.com/wandakh/pigura-matahari-kel6/blob/dev/app/Support/PesanDb.php"
click node_purchase_order_controller "https://github.com/wandakh/pigura-matahari-kel6/blob/dev/app/Http/Controllers/Stok/PurchaseOrderController.php"
click node_restok_service "https://github.com/wandakh/pigura-matahari-kel6/blob/dev/app/Services/RestokService.php"
click node_penerimaan_service "https://github.com/wandakh/pigura-matahari-kel6/blob/dev/app/Services/PenerimaanBarangService.php"
click node_stok_master_controller "https://github.com/wandakh/pigura-matahari-kel6/blob/dev/app/Http/Controllers/Stok/BahanBakuController.php"
click node_katalog_controller "https://github.com/wandakh/pigura-matahari-kel6/blob/dev/app/Http/Controllers/Crm/KatalogController.php"
click node_pelanggan_crm_controller "https://github.com/wandakh/pigura-matahari-kel6/blob/dev/app/Http/Controllers/Crm/PelangganController.php"
click node_promosi_model "https://github.com/wandakh/pigura-matahari-kel6/blob/dev/app/Models/Promosi.php"
click node_model_pigura_model "https://github.com/wandakh/pigura-matahari-kel6/blob/dev/app/Models/ModelPigura.php"
click node_keuangan_dashboard_controller "https://github.com/wandakh/pigura-matahari-kel6/blob/dev/app/Http/Controllers/Keuangan/DashboardController.php"
click node_pengeluaran_model "https://github.com/wandakh/pigura-matahari-kel6/blob/dev/app/Models/Pengeluaran.php"
click node_perawatan_controller "https://github.com/wandakh/pigura-matahari-kel6/blob/dev/app/Http/Controllers/Keuangan/JadwalPerawatanController.php"
click node_mysql_database "https://github.com/wandakh/pigura-matahari-kel6/blob/dev/database/sql/pigura_matahari_schema.sql"

classDef toneNeutral fill:#f8fafc,stroke:#334155,stroke-width:1.5px,color:#0f172a
classDef toneBlue fill:#dbeafe,stroke:#2563eb,stroke-width:1.5px,color:#172554
classDef toneAmber fill:#fef3c7,stroke:#d97706,stroke-width:1.5px,color:#78350f
classDef toneMint fill:#dcfce7,stroke:#16a34a,stroke-width:1.5px,color:#14532d
classDef toneRose fill:#ffe4e6,stroke:#e11d48,stroke-width:1.5px,color:#881337
classDef toneIndigo fill:#e0e7ff,stroke:#4f46e5,stroke-width:1.5px,color:#312e81
classDef toneTeal fill:#ccfbf1,stroke:#0f766e,stroke-width:1.5px,color:#134e4a
class node_auth_controller,node_register_action,node_beranda_controller,node_rbac_middleware,node_domain_models toneBlue
class node_pesanan_toko_controller,node_pesanan_saya_controller,node_pesanan_service,node_pembayaran_controller,node_pesanan_model,node_pembayaran_model,node_pesan_db,node_mysql_database toneAmber
class node_purchase_order_controller,node_restok_service,node_penerimaan_service,node_stok_master_controller toneMint
class node_katalog_controller,node_pelanggan_crm_controller,node_promosi_model,node_model_pigura_model toneRose
class node_keuangan_dashboard_controller,node_pengeluaran_model,node_perawatan_controller,node_pelanggan_actor,node_karyawan_actor,node_pemilik_actor toneIndigo
```

*Versi penuh interaktif juga dapat dibuka di [GitDiagram](https://gitdiagram.com/wandakh/pigura-matahari-kel6).*

</details>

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
