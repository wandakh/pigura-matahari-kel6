# Naskah Voiceover: Dokumentasi Video Pigura Matahari Purwokerto

- **Target File Video:** `dokumentasi-pigura-matahari-final.mp4`
- **Format:** Full HD 1920x1080 (16:9), 60 fps
- **Total Durasi:** 1 menit 33,5 detik (`0:00 - 1:33.5`)
- **BGM:** `_video-showcase/public/bgm.mp3` (volume 0.18, ducking ke 0.055 saat narasi bicara, fade-in 1.5s, fade-out 2.5s)
- **Gaya Penyampaian:** Santai, padat, artikulatif, seperti menjelaskan langsung aplikasi di layar ke rekan atau penguji.

---

## 0:00.25 - 0:09.39 | Hook: Masalah Operasional & Solusi
> *(Visual: Judul Pigura Matahari, ringkasan kendala nota kertas/stok/bukti transfer, dan preview UI mengambang halus)*

"Nota kertas, stok terlewat, dan bukti transfer tercecer bikin toko melambat. Pigura Matahari menyatukan alur pelanggan, karyawan, dan pemilik di satu web."

---

## 0:09.55 - 0:19.34 | Tech Stack & Arsitektur 3 Role
> *(Visual: Animasi Tech Stack PHP 8.3, Laravel 13, MySQL 8, Tailwind CSS v4, grafik SVG, serta sorotan bergantian 3 role ke 4 modul rute)*

"Dibangun dengan PHP 8.3, Laravel 13, MySQL 8, Tailwind v4, dan grafik SVG. Akses tiga role dipisah ke empat modul rute."

---

## 0:19.55 - 0:28.96 | Diagram ERD & Integritas Database MySQL
> *(Visual: Diagram ERD ringkas hasil pemindaian `pigura_matahari_schema.sql` dengan relasi glow bergantian, snapshot harga, dan 20 tabel / 7 views / 4 stored procedures / 7 triggers)*

"Databasenya punya 20 tabel InnoDB, 7 SQL Views, 4 stored procedure, dan 7 trigger. Harga terkunci sebagai snapshot dan stok berubah otomatis."

---

## 0:29.20 - 0:40.94 | Demo Fitur 1: Alur Pelanggan
> *(Visual: Rekaman browser 60fps dengan kursor vektor, ripple klik, click SFX, dan smooth camera zoom-in: Filter Katalog -> Buat Pesanan -> Estimasi Total & DP 25% -> Kirim Pengajuan -> Skema Bayar & Upload Bukti Privat)*

"Mulai dari pelanggan. Filter katalog, ajukan pesanan, estimasi total dan DP 25 persen langsung tampil. Setelah dikonfirmasi, pilih skema bayar dan unggah bukti ke storage privat."

---

## 0:41.30 - 0:50.78 | Demo Fitur 2: Alur Karyawan
> *(Visual: Rekaman browser 60fps dengan kursor vektor & zoom-in: Antrean Konfirmasi -> Konfirmasi & Terima Pesanan -> Periksa Bukti -> Verifikasi & Terima -> Ubah Status Dikerjakan)*

"Di akun karyawan, pesanan masuk antrean konfirmasi dan stok otomatis terpotong. Staf memeriksa bukti bayar serta nomor referensi mutasi, lalu ubah status ke dikerjakan."

---

## 0:51.15 - 1:00.49 | Demo Fitur 3: Alur Pemilik
> *(Visual: Rekaman browser 60fps dengan kursor vektor & zoom-in: Dashboard Keuangan & Grafik Omzet 30 Hari -> Laporan Keuangan -> Stok Menipis & Asisten Restok WhatsApp)*

"Di portal pemilik, omzet terverifikasi tampil real-time di dashboard dan laporan keuangan. Halaman stok menipis menandai barang kritis sekaligus menyiapkan Asisten Restok WhatsApp."

---

## 1:00.75 - 1:11.33 | Security Showcase: Role Bypass, Private Disk, Anti-IDOR & Security Headers
> *(Visual: Probe browser live 403 `/keuangan/dashboard`, 403 `/storage/bukti-pembayaran/...`, 404 `/pesanan/pembayaran/1/bukti`, serta kartu 6 HTTP Security Headers dengan sorotan glow bergantian)*

"Soal keamanan, akses pelanggan ke dashboard keuangan diblokir 403 Forbidden. Link langsung ke storage ditolak, bukti user lain diblokir 404, dilengkapi 6 security headers."

---

## 1:11.70 - 1:22.45 | Automated Testing: PHPUnit 12
> *(Visual: Terminal progresif efek ketik `php artisan test` dengan suara ketikan halus, streaming hasil riil `KeamananTest`, dan total 25 file feature test: 171 passed, 817 assertions)*

"Seluruh alur diuji otomatis pakai PHPUnit 12. Saat php artisan test berjalan, 25 file feature test dengan 171 pengujian dan 817 assertions lolos hijau."

---

## 1:22.90 - 1:31.40 | Outro: Ringkasan & Kredit Tim
> *(Visual: Ringkasan 4 modul, 20 tabel/7 views/4 SP/7 triggers, 3 role RBAC, 171 tests passed, dan kredit Kelompok 6 + repo GitHub `wandakh/pigura-matahari-kel6` disertai fade-out musik 2.5 detik)*

"Empat modul terhubung, tiga role aman, dan 171 pengujian lolos hijau. Terima kasih sudah menonton demo Pigura Matahari dari Kelompok 6."

---

## Catatan Penggantian Rekaman Suara Sendiri
Jika ingin mengganti narasi TTS dengan rekaman suara asli Anda:
1. Rekam 9 file audio sesuai segmen di atas dan simpan ke `_video-showcase/public/audio/` dengan nama `vo-01-hook.mp3` hingga `vo-09-outro.mp3`.
2. Sesuaikan `startSec` dan durasi di `_video-showcase/src/theme.ts` bila durasi rekaman berbeda.
3. Jalankan `npx remotion render PiguraMatahariShowcase ../dokumentasi-pigura-matahari-final.mp4` di dalam folder `_video-showcase/`.
