@extends('layouts.app')

@section('title', 'Beranda — Pigura Matahari')

@section('content')
@php
    $namaPeran = match ($user->role) {
        'pemilik' => 'Pemilik',
        'karyawan' => 'Karyawan',
        default => 'Pelanggan',
    };

    $deskripsiPeran = match ($user->role) {
        'pemilik' => 'Kelola operasional harian Pigura Matahari mulai dari pesanan, katalog model, stok bahan baku, hingga promosi aktif.',
        'karyawan' => 'Catat pesanan toko, konfirmasi antrean daring, perbarui model pigura, dan pantau ketersediaan stok.',
        default => 'Jelajahi koleksi model pigura, cek penawaran yang sedang berlangsung, dan pantau pesanan bingkai Anda.',
    };

    // Pengelompokan & metadata visual ringan berbasis $menu dari BerandaController
    $metaMenu = function (string $label): array {
        $k = mb_strtolower($label);

        if (str_contains($k, 'katalog') || str_contains($k, 'model') || str_contains($k, 'promosi')) {
            $kategori = 'Katalog & Promo';
            $ikon = str_contains($k, 'promosi') ? 'spark' : 'frame';
        } elseif (str_contains($k, 'pesanan') || str_contains($k, 'pesan') || str_contains($k, 'antrean') || str_contains($k, 'pembayaran') || str_contains($k, 'verifikasi')) {
            $kategori = 'Pesanan';
            $ikon = str_contains($k, 'antrean') ? 'inbox' : 'bag';
        } elseif (str_contains($k, 'stok') || str_contains($k, 'bahan') || str_contains($k, 'distributor') || str_contains($k, 'purchase') || str_contains($k, 'penerimaan') || str_contains($k, 'penyesuaian')) {
            $kategori = 'Stok & Pengadaan';
            $ikon = 'box';
        } elseif (str_contains($k, 'keuangan') || str_contains($k, 'laporan') || str_contains($k, 'pengeluaran') || str_contains($k, 'perawatan') || str_contains($k, 'dashboard')) {
            $kategori = 'Keuangan';
            $ikon = 'chart';
        } else {
            $kategori = 'Akun & CRM';
            $ikon = 'user';
        }

        $ringkasan = match (true) {
            str_contains($k, 'pesan sekarang') => 'Buat pesanan bingkai standar atau ukuran custom secara daring.',
            str_contains($k, 'pesanan saya') => 'Lacak status pengerjaan dan riwayat pesanan Anda.',
            str_contains($k, 'promosi aktif') => 'Lihat potongan harga dan penawaran yang berlaku hari ini.',
            str_contains($k, 'profil') => 'Perbarui nama, nomor HP, alamat, dan kata sandi akun.',
            str_contains($k, 'katalog model') => 'Atur daftar model bingkai, harga dasar, foto, dan varian warna.',
            str_contains($k, 'katalog') => 'Lihat koleksi bingkai kayu, minimalis, dan pilihan warna aktif.',
            str_contains($k, 'catat pesanan') => 'Input pesanan pelanggan walk-in langsung di toko.',
            str_contains($k, 'antrean') => 'Tinjau dan konfirmasi pesanan daring yang baru masuk.',
            str_contains($k, 'verifikasi') => 'Periksa bukti transfer atau QRIS dari pelanggan.',
            str_contains($k, 'akun pembayaran') => 'Kelola rekening transfer dan QRIS resmi toko.',
            str_contains($k, 'pesanan') => 'Pantau seluruh pesanan aktif, status produksi, dan serah terima.',
            str_contains($k, 'purchase order') => 'Buat dan pantau pemesanan bahan baku ke distributor.',
            str_contains($k, 'pigura standar') => 'Pantau dan perbarui stok bingkai siap pakai.',
            str_contains($k, 'bahan baku') => 'Kelola stok batang pigura, kaca, triplek, dan perlengkapan.',
            str_contains($k, 'distributor') => 'Daftar pemasok bahan baku dan riwayat kerja sama.',
            str_contains($k, 'pelanggan') => 'Kelola data pelanggan individu maupun reseller.',
            str_contains($k, 'sumber info') => 'Master saluran asal pelanggan mengenal Pigura Matahari.',
            str_contains($k, 'promosi') => 'Buat, jadwalkan, atau nonaktifkan promosi untuk pelanggan.',
            str_contains($k, 'karyawan') => 'Tambah akun staf, reset kata sandi, dan atur status aktif.',
            default => 'Buka halaman untuk mengelola layanan terkait di Pigura Matahari.',
        };

        return [
            'kategori' => $kategori,
            'ikon' => $ikon,
            'ringkasan' => $ringkasan,
        ];
    };

    $daftarMenu = collect($menu)->map(function ($item) use ($metaMenu) {
        $meta = $metaMenu($item['label']);
        return array_merge($item, $meta);
    });

    $kategoriTersedia = $daftarMenu->pluck('kategori')->unique()->values();
@endphp

<!-- Hero Band -->
<section class="pt-4 pb-12 md:pt-8 md:pb-16 text-center">
    <div class="inline-flex items-center gap-2 surface-pill px-4 py-1.5 text-[12px] tracking-body-sm text-muted-gray">
        <span class="w-1.5 h-1.5 rounded-full bg-shop-violet"></span>
        <span>Halo, {{ $user->nama }}</span>
        <span class="text-cool-stone">&middot;</span>
        <span class="text-ink-black font-medium">{{ $namaPeran }}</span>
    </div>

    <h1 class="mt-6 text-[36px] sm:text-[48px] font-medium tracking-[-0.055em] leading-[1.06] text-ink-black">
        pigura matahari<span class="text-shop-violet">.</span>
    </h1>

    <p class="mt-4 text-[16px] tracking-body-lg text-muted-gray max-w-[560px] mx-auto leading-[1.45]">
        {{ $deskripsiPeran }}
    </p>

    <!-- Signature 9999px Search Bar with 48px Violet Submit -->
    <form id="beranda-search-form" class="mt-8 max-w-[600px] mx-auto" role="search" aria-label="Cari menu Pigura Matahari">
        <div class="rounded-full bg-pure-white border border-ink-black/10 p-1 pl-5 flex items-center gap-2 shadow-pill focus-within:border-ink-black/25 transition-colors">
            <input id="beranda-search-input"
                   type="search"
                   autocomplete="off"
                   placeholder="Cari menu, katalog, pesanan, atau stok..."
                   class="w-full bg-transparent text-[16px] tracking-body-lg text-ink-black placeholder:text-muted-gray focus:outline-none py-2">
            <button type="submit"
                    aria-label="Cari menu"
                    class="w-12 h-12 rounded-full btn-violet flex items-center justify-center shrink-0 transition cursor-pointer">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
            </button>
        </div>
    </form>

    <!-- Category Quick-Filter Pills -->
    @if ($kategoriTersedia->count() > 1)
        <div class="mt-6 flex flex-wrap items-center justify-center gap-2.5" role="group" aria-label="Filter kategori menu">
            <button type="button"
                    data-cat-filter="semua"
                    aria-pressed="true"
                    class="cat-pill rounded-full px-4 py-2 text-[14px] font-medium tracking-body bg-ink-black text-pure-white shadow-pill transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-shop-violet">
                Semua ({{ $daftarMenu->count() }})
            </button>
            @foreach ($kategoriTersedia as $kat)
                <button type="button"
                        data-cat-filter="{{ $kat }}"
                        aria-pressed="false"
                        class="cat-pill surface-pill px-4 py-2 text-[14px] tracking-body text-ink-black hover:bg-canvas-mist transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-shop-violet">
                    {{ $kat }}
                </button>
            @endforeach
        </div>
    @endif
</section>

<!-- Section 1: Menu Utama -->
<section class="mt-4 md:mt-6" aria-labelledby="heading-menu-utama">
    <div class="flex items-center justify-between gap-4 mb-6">
        <div class="flex items-center gap-1.5">
            <h2 id="heading-menu-utama" class="text-[20px] font-semibold tracking-display text-ink-black">
                Akses Cepat
            </h2>
            <svg class="w-4 h-4 text-ink-black mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m9 6 6 6-6 6"/></svg>
        </div>
        <p id="beranda-menu-count" class="text-[12px] tracking-body-sm text-muted-gray">
            {{ $daftarMenu->count() }} halaman tersedia
        </p>
    </div>

    @if ($daftarMenu->isEmpty())
        <div class="surface-card p-10 text-center">
            <p class="text-[16px] tracking-body-lg text-ink-black font-medium">Belum ada menu yang aktif untuk akun ini.</p>
            <p class="mt-1.5 text-[14px] tracking-body text-muted-gray">Silakan hubungi pemilik toko untuk memastikan hak akses Anda.</p>
        </div>
    @else
        <div id="beranda-menu-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach ($daftarMenu as $item)
                <a href="{{ $item['url'] }}"
                   data-menu-card
                   data-category="{{ $item['kategori'] }}"
                   data-search="{{ mb_strtolower($item['label'] . ' ' . $item['kategori'] . ' ' . $item['ringkasan']) }}"
                   class="group surface-card p-2 flex flex-col transition-transform duration-200 hover:-translate-y-1">
                    <!-- Inner 20px Frame Surface -->
                    <div class="rounded-[20px] bg-canvas-mist px-5 py-4 flex items-center justify-between">
                        <span class="w-10 h-10 rounded-full bg-pure-white shadow-pill flex items-center justify-center text-ink-black">
                            @switch($item['ikon'])
                                @case('frame')
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="4" width="16" height="16" rx="3"/><rect x="8" y="8" width="8" height="8" rx="1.5"/></svg>
                                    @break
                                @case('spark')
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41 13.42 20.58a2 2 0 0 1-2.83 0L3 13V4a1 1 0 0 1 1-1h9l7.59 7.59a2 2 0 0 1 0 2.82Z"/><circle cx="7.5" cy="7.5" r="1.25"/></svg>
                                    @break
                                @case('inbox')
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3.5 13.5h5l1.5 2.5h4l1.5-2.5h5"/><path d="M5.45 5.11 3.5 13.5V19a1.5 1.5 0 0 0 1.5 1.5h14a1.5 1.5 0 0 0 1.5-1.5v-5.5l-1.95-8.39A1.5 1.5 0 0 0 17.09 4H6.91a1.5 1.5 0 0 0-1.46 1.11Z"/></svg>
                                    @break
                                @case('bag')
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8h12l1 12.5a1.5 1.5 0 0 1-1.5 1.5h-11A1.5 1.5 0 0 1 5 20.5L6 8Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg>
                                    @break
                                @case('box')
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Z"/><path d="M12 12 4 7.5M12 12l8-4.5M12 12v9"/></svg>
                                    @break
                                @case('chart')
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19h16"/><path d="M7 15v-4M12 15V7M17 15v-6"/></svg>
                                    @break
                                @default
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8.5" r="3.5"/><path d="M5.5 20a6.5 6.5 0 0 1 13 0"/></svg>
                            @endswitch
                        </span>
                        <span class="rounded-full bg-pure-white/90 px-3 py-1 text-[11px] tracking-body-sm text-muted-gray">
                            {{ $item['kategori'] }}
                        </span>
                    </div>

                    <div class="px-4 pt-4 pb-4 flex-1 flex flex-col">
                        <h3 class="text-[16px] font-semibold tracking-body-lg text-ink-black">
                            {{ $item['label'] }}
                        </h3>
                        <p class="mt-1.5 text-[14px] tracking-body text-muted-gray leading-[1.45]">
                            {{ $item['ringkasan'] }}
                        </p>
                        <div class="mt-auto pt-4 flex items-center justify-between text-[12px] tracking-body-sm text-ink-black">
                            <span>Buka halaman</span>
                            <svg class="w-4 h-4 text-muted-gray group-hover:text-ink-black group-hover:translate-x-0.5 transition-all" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>

        <!-- Filter Empty State -->
        <div id="beranda-empty-state" class="hidden surface-card p-10 text-center mt-4">
            <p class="text-[16px] font-medium tracking-body-lg text-ink-black">Menu tidak ditemukan</p>
            <p class="mt-1 text-[14px] tracking-body text-muted-gray">Coba kata kunci lain atau tampilkan semua kategori menu.</p>
            <button type="button" id="beranda-reset-filter" class="mt-5 surface-pill px-5 py-2 text-[14px] font-medium tracking-body text-ink-black hover:bg-canvas-mist transition cursor-pointer">
                Tampilkan Semua Menu
            </button>
        </div>
    @endif
</section>

<!-- Section 2: Surface Level 3 Editorial Spotlight Band -->
<section class="mt-16 md:mt-20 grid grid-cols-1 lg:grid-cols-12 gap-5" aria-label="Sorotan Pigura Matahari">
    <div class="lg:col-span-7 bg-ink-black text-pure-white rounded-[28px] shadow-card p-8 sm:p-10 flex flex-col justify-between min-h-[260px]">
        <div>
            <span class="inline-flex items-center gap-2 rounded-full bg-pure-white/10 px-3.5 py-1 text-[12px] tracking-body-sm text-pure-white/80">
                Koleksi Bengkel Purwokerto
            </span>
            <h2 class="mt-5 text-[24px] sm:text-[28px] font-medium tracking-display leading-[1.15]">
                @if ($user->role === 'pelanggan')
                    Temukan bingkai yang menyatu dengan karya Anda.
                @else
                    Tinjau katalog aktif sebagaimana dilihat pelanggan.
                @endif
            </h2>
            <p class="mt-3 text-[14px] sm:text-[16px] tracking-body-lg text-pure-white/70 max-w-[480px] leading-[1.5]">
                Lihat seluruh model bingkai kayu, minimalis, dan ukir lengkap dengan variasi warna dan estimasi harga dasar.
            </p>
        </div>

        <div class="mt-8 flex flex-wrap items-center gap-3">
            @if (\Illuminate\Support\Facades\Route::has('crm.katalog'))
                <a href="{{ route('crm.katalog') }}" class="btn-violet px-6 py-3 text-[14px] font-medium tracking-body inline-flex items-center gap-2 transition">
                    <span>Jelajahi Katalog</span>
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                </a>
            @endif
            @if ($user->role === 'pelanggan' && \Illuminate\Support\Facades\Route::has('pesanan.saya.create'))
                <a href="{{ route('pesanan.saya.create') }}" class="rounded-full bg-pure-white/12 hover:bg-pure-white/20 px-5 py-3 text-[14px] font-medium tracking-body text-pure-white transition">
                    Ajukan Pesanan Custom
                </a>
            @elseif ($user->role !== 'pelanggan' && \Illuminate\Support\Facades\Route::has('pesanan.antrean.index'))
                <a href="{{ route('pesanan.antrean.index') }}" class="rounded-full bg-pure-white/12 hover:bg-pure-white/20 px-5 py-3 text-[14px] font-medium tracking-body text-pure-white transition">
                    Buka Antrean Konfirmasi
                </a>
            @endif
        </div>
    </div>

    <div class="lg:col-span-5 surface-card p-8 sm:p-10 flex flex-col justify-between min-h-[260px]">
        <div>
            <div class="flex items-center justify-between gap-2">
                <span class="rounded-full bg-canvas-mist px-3.5 py-1 text-[12px] tracking-body-sm text-muted-gray">
                    Info Penawaran
                </span>
                <span class="w-2 h-2 rounded-full bg-shop-violet"></span>
            </div>
            <h2 class="mt-5 text-[22px] font-medium tracking-display text-ink-black leading-[1.2]">
                Promosi sedang berlangsung
            </h2>
            <p class="mt-2.5 text-[14px] tracking-body text-muted-gray leading-[1.5]">
                Cek daftar penawaran khusus untuk pemesanan bingkai custom maupun pembelian langsung yang berlaku hari ini.
            </p>
        </div>

        <div class="mt-8 flex flex-wrap items-center gap-3">
            @if (\Illuminate\Support\Facades\Route::has('crm.promosi-aktif'))
                <a href="{{ route('crm.promosi-aktif') }}" class="rounded-full bg-ink-black hover:bg-slate-ink text-pure-white px-5 py-2.5 text-[14px] font-medium tracking-body inline-flex items-center gap-2 transition">
                    <span>Lihat Promosi Aktif</span>
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m9 6 6 6-6 6"/></svg>
                </a>
            @endif
            @if ($user->role === 'pemilik' && \Illuminate\Support\Facades\Route::has('crm.promosi.index'))
                <a href="{{ route('crm.promosi.index') }}" class="surface-pill px-4 py-2.5 text-[14px] tracking-body text-ink-black hover:bg-canvas-mist transition">
                    Kelola Promosi
                </a>
            @elseif ($user->role === 'pelanggan' && \Illuminate\Support\Facades\Route::has('crm.profil.edit'))
                <a href="{{ route('crm.profil.edit') }}" class="surface-pill px-4 py-2.5 text-[14px] tracking-body text-ink-black hover:bg-canvas-mist transition">
                    Profil Saya
                </a>
            @endif
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const searchForm = document.getElementById('beranda-search-form');
        const searchInput = document.getElementById('beranda-search-input');
        const cards = Array.from(document.querySelectorAll('[data-menu-card]'));
        const catPills = Array.from(document.querySelectorAll('.cat-pill'));
        const countEl = document.getElementById('beranda-menu-count');
        const emptyEl = document.getElementById('beranda-empty-state');
        const resetBtn = document.getElementById('beranda-reset-filter');

        if (!cards.length) return;

        let activeCat = 'semua';

        const applyFilter = () => {
            const q = (searchInput?.value || '').trim().toLowerCase();
            let visible = 0;

            cards.forEach((card) => {
                const matchCat = activeCat === 'semua' || card.dataset.category === activeCat;
                const matchText = !q || (card.dataset.search || '').includes(q);
                const show = matchCat && matchText;
                card.classList.toggle('hidden', !show);
                if (show) visible++;
            });

            if (countEl) countEl.textContent = `${visible} halaman tersedia`;
            if (emptyEl) emptyEl.classList.toggle('hidden', visible > 0);
        };

        catPills.forEach((pill) => {
            pill.addEventListener('click', () => {
                activeCat = pill.dataset.catFilter || 'semua';
                catPills.forEach((p) => {
                    const isActive = p === pill;
                    p.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                    p.classList.toggle('bg-ink-black', isActive);
                    p.classList.toggle('text-pure-white', isActive);
                    p.classList.toggle('font-medium', isActive);
                    p.classList.toggle('surface-pill', !isActive);
                    p.classList.toggle('text-ink-black', !isActive);
                });
                applyFilter();
            });
        });

        searchInput?.addEventListener('input', applyFilter);

        searchForm?.addEventListener('submit', (e) => {
            e.preventDefault();
            applyFilter();
            const firstVisible = cards.find((c) => !c.classList.contains('hidden'));
            if (firstVisible && (searchInput?.value || '').trim().length > 0) {
                firstVisible.focus();
            }
        });

        resetBtn?.addEventListener('click', () => {
            if (searchInput) searchInput.value = '';
            activeCat = 'semua';
            catPills.forEach((p, idx) => {
                const isActive = idx === 0;
                p.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                p.classList.toggle('bg-ink-black', isActive);
                p.classList.toggle('text-pure-white', isActive);
                p.classList.toggle('font-medium', isActive);
                p.classList.toggle('surface-pill', !isActive);
                p.classList.toggle('text-ink-black', !isActive);
            });
            applyFilter();
        });
    });
</script>
@endpush
