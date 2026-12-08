# Panduan Kolaborasi, Setup Final & Standar UI — Pigura Matahari (Kelompok 6)

Dokumen ini menjadi acuan bersama agar seluruh modul (CRM, Pesanan & Pembayaran, Stok & Pengadaan, Keuangan & Perawatan) memiliki tampilan yang **100% seragam** sesuai `DESIGN.md` dan **bebas konflik Git** saat digabungkan ke branch `dev`.

---

## 1. Setup Proyek di Laptop Masing-Masing (Versi ERD Final)

```bash
git clone https://github.com/wandakh/pigura-matahari-kel6.git
cd pigura-matahari-kel6
composer install
npm install
npm run build
cp .env.example .env
php artisan key:generate
php artisan storage:link
```

Atur `.env`:
```env
DB_DATABASE=pigura_matahari
DB_USERNAME=root
DB_PASSWORD=
SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
```

**Setup Database (JANGAN jalankan `php artisan migrate`):**
1. Buat database kosong `pigura_matahari` di phpMyAdmin (atau jalankan langsung via terminal MySQL).
2. Import file final: **`database/sql/pigura_matahari_schema.sql`** *(skrip otomatis membuat 20 tabel, 7 view, 7 trigger, 4 prosedur, dan data awal)*.
3. Jalankan seeder akun dummy & data contoh:
   ```bash
   php artisan db:seed
   php artisan db:seed --class=DataContohSeeder
   ```
   Akun uji coba (semua password `password123`): `pemilik`, `karyawan1`, `pelanggan1`.

*(Catatan: jika pernah menjalankan `npm run dev` lalu menghentikannya, pastikan file `public/hot` sudah terhapus agar browser memuat hasil `npm run build`.)*

---

## 2. Alur Git & Pembagian Modul (Anti-Konflik)

Sebelum mulai mengerjakan view atau fitur baru, **selalu sinkronkan branch masing-masing dengan `dev`**:

```bash
git fetch origin
git checkout feat/<nama-branch-masing-masing>
git merge origin/dev
npm run build
```

| Anggota & Branch | Modul | Folder yang Dipegang | Tabel Utama (Write) |
|---|---|---|---|
| **Orang 1 (Tech Lead)** `feat/auth-crm` | Akun & CRM | `Controllers/Crm`, `views/crm`, `views/auth`, `routes/crm.php`, `layouts/`, `components/ui/` | `users`, `sumber_info`, `pelanggan`, `model_pigura`, `warna_pigura`, `promosi` |
| **Orang 2 (Rubail)** `feat/pesanan-pembayaran` | Pesanan & Pembayaran | `Controllers/Pesanan`, `views/pesanan`, `routes/pesanan.php` | `pesanan`, `detail_pesanan`, `akun_pembayaran`, `pembayaran` |
| **Orang 3 (Albram)** `feat/stok-pengadaan` | Stok & Pengadaan | `Controllers/Stok`, `views/stok`, `routes/stok.php` | `pigura_standar`, `bahan_baku`, `distributor`, `purchase_order`, `detail_po`, `penerimaan_barang`, `detail_penerimaan` |
| **Orang 4 (Rafael)** `feat/keuangan-dashboard` | Keuangan & Perawatan | `Controllers/Keuangan`, `views/keuangan`, `routes/keuangan.php` | `pengeluaran`, `jadwal_perawatan`, `riwayat_perawatan` (+ baca 7 view laporan) |

**Aturan Penting:**
- **Jangan mengubah** `resources/views/layouts/app.blade.php`, `resources/css/app.css`, atau `resources/views/components/ui/*` di branch fitur (perubahan pondasi UI hanya lewat Tech Lead di `dev`).
- Commit per sub-fitur kecil, contoh: `feat(pesanan): buat view daftar & detail pesanan (#6)`.
- Push ke branch masing-masing, lalu buka **Pull Request ke `dev`** (bukan ke `main`).

---

## 3. Aturan Visual Wajib (`DESIGN.md`)

Agar seluruh halaman terasa seperti satu produk utuh:

1. **Wajib `@extends('layouts.app')`** untuk semua halaman setelah login (sidebar, flash message `sukses`/`peringatan`/`errors`, dan footer sudah ditangani otomatis).
2. **Satu warna aksen saja: `#5433eb` (`btn-violet` / `text-shop-violet`).** Dilarang menambah warna terang lain (merah/hijau/kuning/biru neon, gradasi, atau badge warna-warni).
3. **Dilarang memakai `font-bold` (`700+`).** Gunakan `font-normal` (400), `font-medium` (500), atau `font-semibold` (600) dengan tracking negatif (`tracking-display`, `tracking-body-lg`, `tracking-body`).
4. **Dilarang menaruh border pada kartu elevated.** Kartu putih selalu memakai `<x-ui.card>` (`rounded-[28px]` + dual-layer soft shadow tanpa border).
5. **Semua tombol, input, select, dan badge memakai bentuk pill (`9999px`)**, dan textarea / kotak dalam memakai radius `20px` — cukup pakai komponen `<x-ui.*>` di bawah ini.

---

## 4. Daftar Komponen UI Siap Pakai (`resources/views/components/ui/`)

| Komponen | Fungsi | Props Utama |
|---|---|---|
| `<x-ui.page-header>` | Judul halaman + titik `#5433eb` + tombol aksi | `title`, `eyebrow`, `subtitle`, `backUrl`, `backLabel`, slot `actions` |
| `<x-ui.card>` | Kartu `28px` dengan dual-layer shadow | `variant="light\|dark"`, `padding="none\|sm\|md\|lg"`, slot `header`, `footer` |
| `<x-ui.button>` | Tombol/tautan pill `9999px` | `variant="primary\|dark\|secondary\|ghost\|danger"`, `size="sm\|md\|lg"`, `href`, `type` |
| `<x-ui.badge>` | Pill status monokrom/aksen | `variant="neutral\|dark\|accent\|outline"` |
| `<x-ui.input>` | Input pill + label + `old()` + `@error` otomatis | `name`, `label`, `type`, `value`, `hint`, `required` |
| `<x-ui.select>` | Dropdown pill + label + `@error` otomatis | `name`, `label`, `hint`, `required` |
| `<x-ui.textarea>` | Textarea `20px` + `old()` + `@error` otomatis | `name`, `label`, `value`, `rows`, `hint`, `required` |
| `<x-ui.table>` | Tabel responsif di dalam kartu `28px` | slot `toolbar`, `head`, default (`tbody`), `footer` (pagination) |
| `<x-ui.stat-card>` | Kartu ringkasan metrik/angka | `label`, `value`, `meta`, `variant="light\|dark"`, `highlight` |
| `<x-ui.empty-state>` | Tampilan kosong yang rapi | `title`, `description`, slot `icon`, `action` |

---

## 5. Template Siap Salin (Copy-Paste)

### A. Halaman Daftar / Index (Tabel + Filter + Pagination)

```blade
@extends('layouts.app')

@section('title', 'Daftar Bahan Baku — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Stok & Pengadaan"
        title="bahan baku"
        subtitle="Pantau ketersediaan bahan baku dan batas minimum stok bengkel.">
        <x-slot:actions>
            <x-ui.button href="{{ route('stok.bahan-baku.create') }}" variant="primary">
                Tambah Bahan Baku
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($daftar->isEmpty())
        <x-ui.empty-state
            title="Belum ada data bahan baku"
            description="Tambahkan bahan baku pertama agar stok dapat dipantau.">
            <x-slot:action>
                <x-ui.button href="{{ route('stok.bahan-baku.create') }}" variant="primary">
                    Tambah Bahan Baku
                </x-ui.button>
            </x-slot:action>
        </x-ui.empty-state>
    @else
        <x-ui.table>
            <x-slot:head>
                <th class="px-6 py-3.5">Nama Bahan</th>
                <th class="px-6 py-3.5">Stok</th>
                <th class="px-6 py-3.5">Status</th>
                <th class="px-6 py-3.5 text-right">Aksi</th>
            </x-slot:head>

            @foreach ($daftar as $item)
                <tr class="hover:bg-canvas-mist/40 transition-colors">
                    <td class="px-6 py-4 font-medium">{{ $item->nama }}</td>
                    <td class="px-6 py-4">{{ $item->stok }} {{ $item->satuan }}</td>
                    <td class="px-6 py-4">
                        @if ($item->stok <= $item->batas_minimum)
                            <x-ui.badge variant="dark">Menipis</x-ui.badge>
                        @else
                            <x-ui.badge variant="neutral">Aman</x-ui.badge>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-right">
                        <x-ui.button href="{{ route('stok.bahan-baku.edit', $item) }}" variant="secondary" size="sm">
                            Ubah
                        </x-ui.button>
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif
@endsection
```

### B. Halaman Form (Tambah / Ubah)

```blade
@extends('layouts.app')

@section('title', 'Tambah Distributor — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Stok & Pengadaan"
        title="tambah distributor"
        subtitle="Catat data pemasok bahan baku dan pigura standar."
        :back-url="route('stok.distributor.index')"
        back-label="Kembali ke Distributor" />

    <x-ui.card class="max-w-[720px]" padding="lg">
        <form method="POST" action="{{ route('stok.distributor.store') }}" class="space-y-5">
            @csrf

            <x-ui.input name="nama" label="Nama Distributor" required placeholder="Contoh: Sumber Karya Frame" />
            <x-ui.input name="kontak" label="Nomor Kontak" placeholder="Contoh: 081234567890" />
            <x-ui.textarea name="alamat" label="Alamat" placeholder="Alamat lengkap distributor" />

            <div class="pt-4 border-t border-faint-border flex flex-wrap items-center justify-between gap-3">
                <x-ui.button href="{{ route('stok.distributor.index') }}" variant="secondary">
                    Batal
                </x-ui.button>
                <x-ui.button type="submit" variant="primary">
                    Simpan Distributor
                </x-ui.button>
            </div>
        </form>
    </x-ui.card>
@endsection
```

### C. Halaman Dashboard / Ringkasan Metrik

```blade
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
    <x-ui.stat-card variant="dark" label="Pemasukan Hari Ini" value="Rp 1.250.000" meta="Hanya pembayaran terverifikasi" highlight />
    <x-ui.stat-card label="Pengeluaran Bulan Ini" value="Rp 420.000" meta="Operasional & bahan" />
    <x-ui.stat-card label="Stok Menipis" value="3 item" meta="Di bawah batas minimum" />
    <x-ui.stat-card label="Perawatan Jatuh Tempo" value="1 jadwal" meta="Perlu konfirmasi karyawan" />
</div>
```
