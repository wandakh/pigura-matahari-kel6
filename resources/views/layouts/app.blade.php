<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Pigura Matahari')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-pm.png') }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif

    @stack('head')
</head>
<body class="bg-canvas-mist text-ink-black min-h-screen antialiased selection:bg-violet-wash/50 selection:text-ink-black">
@php
    $pengguna = auth()->user();
    $peran = $pengguna?->role ?? 'pelanggan';
    $namaPeran = match ($peran) {
        'pemilik' => 'Pemilik',
        'karyawan' => 'Karyawan',
        default => 'Pelanggan',
    };

    $inisial = collect(explode(' ', trim($pengguna?->nama ?? 'PM')))
        ->filter()
        ->take(2)
        ->map(fn ($bagian) => mb_strtoupper(mb_substr($bagian, 0, 1)))
        ->implode('');

    // Kelompok menu navigasi lengkap (sidebar desktop & drawer mobile)
    $kelompokMenu = match ($peran) {
        'pemilik' => [
            'Umum & Katalog' => [
                ['label' => 'Beranda', 'route' => 'beranda'],
                ['label' => 'Katalog Pelanggan', 'route' => 'crm.katalog'],
                ['label' => 'Promosi Aktif', 'route' => 'crm.promosi-aktif'],
            ],
            'Pesanan & Pembayaran' => [
                ['label' => 'Daftar Pesanan', 'route' => 'pesanan.pesanan.index'],
                ['label' => 'Catat Pesanan Toko', 'route' => 'pesanan.pesanan.create'],
                ['label' => 'Antrean Konfirmasi', 'route' => 'pesanan.antrean.index'],
                ['label' => 'Verifikasi Pembayaran', 'route' => 'pesanan.verifikasi.index'],
                ['label' => 'Akun Pembayaran', 'route' => 'pesanan.akun-pembayaran.index'],
            ],
            'Stok & Pengadaan' => [
                ['label' => 'Stok Pigura Standar', 'route' => 'stok.pigura-standar.index'],
                ['label' => 'Bahan Baku', 'route' => 'stok.bahan-baku.index'],
                ['label' => 'Distributor', 'route' => 'stok.distributor.index'],
                ['label' => 'Purchase Order', 'route' => 'stok.purchase-order.index'],
                ['label' => 'Penerimaan Barang', 'route' => 'stok.penerimaan.index'],
                ['label' => 'Penyesuaian Stok', 'route' => 'stok.penyesuaian.create'],
                ['label' => 'Stok Menipis', 'route' => 'stok.menipis'],
                ['label' => 'Riwayat Harga Beli', 'route' => 'stok.riwayat-harga'],
            ],
            'CRM & Tim' => [
                ['label' => 'Model Pigura', 'route' => 'crm.model-pigura.index'],
                ['label' => 'Pelanggan', 'route' => 'crm.pelanggan.index'],
                ['label' => 'Sumber Info', 'route' => 'crm.sumber-info.index'],
                ['label' => 'Kelola Promosi', 'route' => 'crm.promosi.index'],
                ['label' => 'Akun Karyawan', 'route' => 'crm.akun-karyawan.index'],
            ],
            'Keuangan' => [
                ['label' => 'Dashboard Keuangan', 'route' => 'keuangan.dashboard'],
                ['label' => 'Laporan Keuangan', 'route' => 'keuangan.laporan'],
                ['label' => 'Pengeluaran', 'route' => 'keuangan.pengeluaran.index'],
                ['label' => 'Jadwal Perawatan', 'route' => 'keuangan.jadwal-perawatan.index'],
                ['label' => 'Perawatan Jatuh Tempo', 'route' => 'keuangan.perawatan.index'],
            ],
        ],
        'karyawan' => [
            'Umum & Katalog' => [
                ['label' => 'Beranda', 'route' => 'beranda'],
                ['label' => 'Katalog Pelanggan', 'route' => 'crm.katalog'],
                ['label' => 'Promosi Aktif', 'route' => 'crm.promosi-aktif'],
            ],
            'Pesanan' => [
                ['label' => 'Daftar Pesanan', 'route' => 'pesanan.pesanan.index'],
                ['label' => 'Catat Pesanan Toko', 'route' => 'pesanan.pesanan.create'],
                ['label' => 'Antrean Konfirmasi', 'route' => 'pesanan.antrean.index'],
                ['label' => 'Verifikasi Pembayaran', 'route' => 'pesanan.verifikasi.index'],
            ],
            'Stok & Gudang' => [
                ['label' => 'Stok Pigura Standar', 'route' => 'stok.pigura-standar.index'],
                ['label' => 'Bahan Baku', 'route' => 'stok.bahan-baku.index'],
                ['label' => 'Distributor', 'route' => 'stok.distributor.index'],
                ['label' => 'Penerimaan Barang', 'route' => 'stok.penerimaan.index'],
                ['label' => 'Penyesuaian Stok', 'route' => 'stok.penyesuaian.create'],
                ['label' => 'Stok Menipis', 'route' => 'stok.menipis'],
            ],
            'CRM & Pelanggan' => [
                ['label' => 'Pelanggan', 'route' => 'crm.pelanggan.index'],
            ],
            'Perawatan Mesin' => [
                ['label' => 'Perawatan Jatuh Tempo', 'route' => 'keuangan.perawatan.index'],
            ],
        ],
        default => [
            'Belanja & Katalog' => [
                ['label' => 'Beranda', 'route' => 'beranda'],
                ['label' => 'Katalog Pigura', 'route' => 'crm.katalog'],
                ['label' => 'Promosi Aktif', 'route' => 'crm.promosi-aktif'],
            ],
            'Pesanan & Akun' => [
                ['label' => 'Pesan Sekarang', 'route' => 'pesanan.saya.create'],
                ['label' => 'Pesanan Saya', 'route' => 'pesanan.saya.index'],
                ['label' => 'Profil Saya', 'route' => 'crm.profil.edit'],
            ],
        ],
    };

    $kelompokMenu = collect($kelompokMenu)
        ->map(fn ($items) => collect($items)->filter(fn ($i) => \Illuminate\Support\Facades\Route::has($i['route']))->values())
        ->filter(fn ($items) => $items->isNotEmpty());

    $semuaRouteMenu = $kelompokMenu
        ->flatMap(fn ($items) => $items->pluck('route'))
        ->all();
    $adaExactMatch = ! empty($semuaRouteMenu) && request()->routeIs(...$semuaRouteMenu);

    $cekAktif = function (string $routeName) use ($adaExactMatch): bool {
        if (request()->routeIs($routeName)) {
            return true;
        }
        if (! $adaExactMatch && str_ends_with($routeName, '.index')) {
            return request()->routeIs(str_replace('.index', '.*', $routeName));
        }
        return false;
    };

    $adaGrupAktif = $kelompokMenu->contains(
        fn ($daftarItem) => $daftarItem->contains(fn ($t) => $cekAktif($t['route']))
    );

    $ikonSvgPath = function (string $routeName): string {
        return match ($routeName) {
            'beranda'                        => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.5"/><path d="M9.5 21v-6a1 1 0 0 1 1-1h3a1 1 0 0 1 1 1v6"/>',
            'crm.katalog'                    => '<rect x="3.5" y="3.5" width="7" height="7" rx="2"/><rect x="13.5" y="3.5" width="7" height="7" rx="2"/><rect x="3.5" y="13.5" width="7" height="7" rx="2"/><rect x="13.5" y="13.5" width="7" height="7" rx="2"/>',
            'crm.promosi-aktif', 'crm.promosi.index' => '<path d="M20.59 13.41 13.42 20.58a2 2 0 0 1-2.83 0L3 13V4a1 1 0 0 1 1-1h9l7.59 7.59a2 2 0 0 1 0 2.82Z"/><circle cx="7.5" cy="7.5" r="1.25"/>',
            'pesanan.saya.create', 'pesanan.pesanan.create' => '<rect x="3.5" y="3.5" width="17" height="17" rx="5"/><path d="M12 8.5v7M8.5 12h7"/>',
            'pesanan.saya.index', 'pesanan.pesanan.index' => '<path d="M6 8h12l1 12.5a1.5 1.5 0 0 1-1.5 1.5h-11A1.5 1.5 0 0 1 5 20.5L6 8Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>',
            'pesanan.antrean.index'          => '<path d="M3.5 13.5h5l1.5 2.5h4l1.5-2.5h5"/><path d="M5.45 5.11 3.5 13.5V19a1.5 1.5 0 0 0 1.5 1.5h14a1.5 1.5 0 0 0 1.5-1.5v-5.5l-1.95-8.39A1.5 1.5 0 0 0 17.09 4H6.91a1.5 1.5 0 0 0-1.46 1.11Z"/>',
            'pesanan.verifikasi.index'       => '<path d="M12 3 5 6v6c0 4.5 3 7.8 7 9 4-1.2 7-4.5 7-9V6l-7-3Z"/><path d="m9 12 2 2 4-4"/>',
            'pesanan.akun-pembayaran.index'  => '<rect x="3" y="6" width="18" height="12" rx="2.5"/><path d="M3 10h18M7 14.5h3"/>',
            'stok.pigura-standar.index', 'crm.model-pigura.index' => '<rect x="4" y="4" width="16" height="16" rx="3"/><rect x="8" y="8" width="8" height="8" rx="1.5"/>',
            'stok.bahan-baku.index'          => '<path d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Z"/><path d="M12 12 4 7.5M12 12l8-4.5M12 12v9"/>',
            'stok.distributor.index'         => '<path d="M3 7h11v9H3z"/><path d="M14 10h4l3 3v3h-7z"/><circle cx="7.5" cy="17.5" r="1.5"/><circle cx="17.5" cy="17.5" r="1.5"/>',
            'stok.purchase-order.index'      => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z"/><path d="M14 3v5h5M9 13h6M9 17h4"/>',
            'stok.penerimaan.index'          => '<path d="M3.5 9.5 12 5l8.5 4.5v6.5L12 20.5 3.5 16V9.5Z"/><path d="m9 13 2 2 4-4"/>',
            'stok.penyesuaian.create'        => '<path d="M4 7h10M18 7h2M4 17h4M12 17h8"/><circle cx="16" cy="7" r="2"/><circle cx="10" cy="17" r="2"/>',
            'stok.menipis'                   => '<path d="M12 9v4M12 16.5h.01"/><path d="M10.3 4.3 2.5 18a1.8 1.8 0 0 0 1.56 2.7h15.88A1.8 1.8 0 0 0 21.5 18L13.7 4.3a1.95 1.95 0 0 0-3.4 0Z"/>',
            'stok.riwayat-harga'             => '<path d="M4 12a8 8 0 1 0 2.3-5.6L4 8.5"/><path d="M4 4v4.5h4.5M12 8v4l3 2"/>',
            'crm.pelanggan.index', 'crm.akun-karyawan.index' => '<circle cx="9.5" cy="8.5" r="3"/><path d="M3.5 19.5a6 6 0 0 1 12 0"/><circle cx="17" cy="9.5" r="2.2"/><path d="M16.5 14.5a4.5 4.5 0 0 1 4 4.5"/>',
            'crm.sumber-info.index'          => '<circle cx="12" cy="12" r="8.5"/><path d="m15.2 8.8-1.8 4.6-4.6 1.8 1.8-4.6 4.6-1.8Z"/>',
            'crm.profil.edit'                => '<circle cx="12" cy="8.5" r="3.5"/><path d="M5.5 20a6.5 6.5 0 0 1 13 0"/>',
            'keuangan.dashboard'             => '<path d="M4 19h16"/><path d="M7 15v-4M12 15V6M17 15v-6"/>',
            'keuangan.laporan'               => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z"/><path d="M14 3v5h5M8.5 13h7M8.5 16.5h7"/>',
            'keuangan.pengeluaran.index'     => '<rect x="3" y="6" width="18" height="13" rx="2.5"/><path d="M15.5 12.5h5.5M16 12.5h.01"/>',
            'keuangan.jadwal-perawatan.index', 'keuangan.perawatan.index' => '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L4 17a1.5 1.5 0 0 0 2.1 2.1l5.3-5.3a4 4 0 0 0 5.4-5.4l-2.1 2.1-2.1-2.1 2.1-2.1Z"/>',
            default                          => '<circle cx="12" cy="12" r="3.5"/>',
        };
    };
@endphp

    <!-- Persistent Collapsible Left Sidebar (Desktop >= lg) -->
    <aside id="desktop-sidebar"
           data-sidebar-collapsed="false"
           aria-label="Navigasi utama"
           class="hidden lg:flex print:hidden fixed inset-y-0 left-0 z-40 w-[252px] bg-pure-white border-r border-cool-stone/70 shadow-[2px_0_18px_-8px_rgba(10,37,64,0.12)] flex-col select-none transition-[width] duration-200">
        <!-- Brand Header + Collapse Toggle -->
        <div data-sidebar-header class="px-4 pt-4 pb-3.5 border-b border-faint-border flex items-center justify-between gap-2">
            <a href="{{ route('beranda') }}"
               title="Pigura Matahari — Beranda"
               class="flex items-center gap-2.5 min-w-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-shop-violet rounded-xl">
                <img src="{{ asset('images/logo-pm.png') }}"
                     alt="Logo Pigura Matahari"
                     class="w-9 h-9 rounded-[11px] object-cover shrink-0 shadow-[0_2px_8px_rgba(10,37,64,0.18)] ring-1 ring-ink-black/10">
                <span data-sidebar-expanded class="min-w-0">
                    <span class="block text-[16px] font-semibold tracking-display text-ink-black leading-tight truncate">
                        pigura matahari<span class="text-shop-violet">.</span>
                    </span>
                    <span class="block mt-0.5 text-[11px] tracking-body-sm text-ash-veil truncate">
                        Portal {{ $namaPeran }}
                    </span>
                </span>
            </a>

            <button type="button"
                    data-sidebar-toggle
                    aria-label="Tutup atau buka sidebar"
                    aria-expanded="true"
                    title="Tutup / buka sidebar"
                    class="w-8 h-8 rounded-full bg-canvas-mist hover:bg-faint-border text-ink-black flex items-center justify-center shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-shop-violet transition-colors cursor-pointer">
                <svg data-sidebar-chevron class="w-4 h-4 transition-transform duration-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
            </button>
        </div>

        <!-- Scrollable Collapsible Dropdown Navigation with Icons & Text Labels -->
        <nav class="flex-1 overflow-y-auto px-3 py-3.5 space-y-2 no-scrollbar">
            @foreach ($kelompokMenu as $judulKelompok => $daftarItem)
                @php
                    $kunciGrup = \Illuminate\Support\Str::slug($judulKelompok);
                    $grupAktif = $daftarItem->contains(fn ($t) => $cekAktif($t['route']));
                    $terbukaAwal = $grupAktif || (! $adaGrupAktif && $loop->first);
                @endphp
                <div data-sidebar-group class="border-b border-faint-border/60 last:border-b-0 pb-2 last:pb-0">
                    <button type="button"
                            data-sidebar-expanded
                            data-group-toggle="{{ $kunciGrup }}"
                            aria-expanded="{{ $terbukaAwal ? 'true' : 'false' }}"
                            class="w-full px-3 py-2 rounded-[12px] flex items-center justify-between gap-2 text-left text-[11px] font-semibold uppercase tracking-[0.05em] transition-colors cursor-pointer {{ $grupAktif ? 'text-ink-black bg-canvas-mist/90' : 'text-ash-veil hover:text-ink-black hover:bg-canvas-mist/60' }}">
                        <span class="truncate">{{ $judulKelompok }}</span>
                        <svg data-group-chevron class="w-3.5 h-3.5 shrink-0 text-slate-ink/70 transition-transform duration-200 {{ $terbukaAwal ? 'rotate-180' : '' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </button>

                    <div data-group-panel="{{ $kunciGrup }}"
                         data-group-open="{{ $terbukaAwal ? 'true' : 'false' }}"
                         data-accordion-closed="{{ $terbukaAwal ? 'false' : 'true' }}"
                         class="pm-accordion-panel">
                        <div class="pm-accordion-inner">
                            <div data-group-list class="mt-1 space-y-1">
                                @foreach ($daftarItem as $tautan)
                                    @php
                                        $sedangAktif = $cekAktif($tautan['route']);
                                    @endphp
                                    <a href="{{ route($tautan['route']) }}"
                                       title="{{ $tautan['label'] }}"
                                       @if($sedangAktif) aria-current="page" @endif
                                       data-sidebar-link
                                       class="flex items-center justify-between gap-2.5 rounded-full px-3.5 py-2 text-[14px] tracking-body focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-shop-violet transition-colors {{ $sedangAktif ? 'bg-shop-violet/10 text-ink-black font-semibold border border-shop-violet/18' : 'text-ink-black/80 font-medium border border-transparent hover:text-ink-black hover:bg-canvas-mist' }}">
                                        <span class="flex items-center gap-2.5 min-w-0">
                                            <svg class="w-[18px] h-[18px] shrink-0 {{ $sedangAktif ? 'text-shop-violet' : 'text-slate-ink/80' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $ikonSvgPath($tautan['route']) !!}</svg>
                                            <span data-sidebar-expanded class="truncate">{{ $tautan['label'] }}</span>
                                        </span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </nav>

        <!-- Bottom Account & Logout -->
        @if ($pengguna)
            <div class="p-3 border-t border-faint-border space-y-2.5 bg-canvas-mist/60">
                <div data-sidebar-account class="flex items-center gap-2.5 px-1.5">
                    <div title="{{ $pengguna->nama }} ({{ $namaPeran }})" class="w-9 h-9 rounded-full border border-cool-stone/70 bg-pure-white flex items-center justify-center text-[12px] font-semibold text-ink-black shrink-0">
                        {{ $inisial }}
                    </div>
                    <div data-sidebar-expanded class="min-w-0">
                        <p class="text-[13px] font-semibold tracking-body text-ink-black truncate">{{ $pengguna->nama }}</p>
                        <p class="text-[11px] tracking-body-sm text-ash-veil truncate">{{ $namaPeran }} · {{ '@' . $pengguna->username }}</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            title="Keluar"
                            class="w-full surface-pill py-2 px-3 text-[13px] font-medium tracking-body text-ink-black/85 hover:text-ink-black hover:bg-canvas-mist inline-flex items-center justify-center gap-2 transition-colors cursor-pointer">
                        <svg class="w-4 h-4 text-slate-ink shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
                        <span data-sidebar-expanded>Keluar</span>
                    </button>
                </form>
            </div>
        @endif
    </aside>

    <!-- Mobile & Tablet Top Header (< lg) -->
    <header class="lg:hidden print:hidden sticky top-0 z-30 bg-pure-white/95 backdrop-blur-sm border-b border-faint-border h-14 px-4 flex items-center justify-between gap-3">
        <a href="{{ route('beranda') }}" class="flex items-center gap-2.5 min-w-0">
            <img src="{{ asset('images/logo-pm.png') }}"
                 alt="Logo Pigura Matahari"
                 class="w-8 h-8 rounded-[10px] object-cover shrink-0 shadow-[0_2px_6px_rgba(10,37,64,0.16)] ring-1 ring-ink-black/10">
            <span class="text-[17px] font-semibold tracking-display text-ink-black truncate">
                pigura matahari<span class="text-shop-violet">.</span>
            </span>
        </a>
        <button type="button"
                data-menu-open
                aria-label="Buka menu navigasi"
                aria-controls="menu-drawer"
                aria-expanded="false"
                class="surface-pill px-3.5 py-1.5 inline-flex items-center gap-2 text-[13px] font-medium text-ink-black hover:bg-canvas-mist transition-colors cursor-pointer shrink-0">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h12"/></svg>
            <span>Menu</span>
        </button>
    </header>

    <!-- Slide-over Full Menu Drawer (Mobile & Tablet) -->
    <div id="menu-drawer" class="hidden lg:hidden print:hidden fixed inset-0 z-50" role="dialog" aria-modal="true" aria-label="Semua menu navigasi">
        <div data-menu-close class="fixed inset-0 bg-ink-black/25 backdrop-blur-[2px]"></div>
        <div class="fixed inset-y-3 left-3 w-[calc(100%-24px)] max-w-[320px] surface-card p-5 flex flex-col overflow-hidden">
            <div class="flex items-center justify-between gap-2 pb-4 border-b border-faint-border">
                <div class="flex items-center gap-2.5 min-w-0">
                    <img src="{{ asset('images/logo-pm.png') }}"
                         alt="Logo Pigura Matahari"
                         class="w-9 h-9 rounded-[11px] object-cover shrink-0 shadow-[0_2px_8px_rgba(10,37,64,0.18)] ring-1 ring-ink-black/10">
                    <div class="min-w-0">
                        <p class="text-[16px] font-semibold tracking-display text-ink-black leading-tight truncate">
                            pigura matahari<span class="text-shop-violet">.</span>
                        </p>
                        @if ($pengguna)
                            <p class="text-[12px] tracking-body-sm text-muted-gray mt-0.5 truncate">
                                {{ $pengguna->nama }} · {{ $namaPeran }}
                            </p>
                        @endif
                    </div>
                </div>
                <button type="button" data-menu-close aria-label="Tutup menu" class="surface-pill px-3 py-1.5 text-[12px] font-medium text-ink-black hover:bg-canvas-mist transition-colors cursor-pointer shrink-0">
                    Tutup
                </button>
            </div>

            <div class="flex-1 overflow-y-auto py-3.5 space-y-2 no-scrollbar">
                @foreach ($kelompokMenu as $judulKelompok => $daftarItem)
                    @php
                        $kunciGrupMobile = 'mobile-' . \Illuminate\Support\Str::slug($judulKelompok);
                        $grupAktif = $daftarItem->contains(fn ($t) => $cekAktif($t['route']));
                        $terbukaAwal = $grupAktif || (! $adaGrupAktif && $loop->first);
                    @endphp
                    <div class="border-b border-faint-border/60 last:border-b-0 pb-2 last:pb-0">
                        <button type="button"
                                data-group-toggle="{{ $kunciGrupMobile }}"
                                aria-expanded="{{ $terbukaAwal ? 'true' : 'false' }}"
                                class="w-full px-3 py-2 rounded-[12px] flex items-center justify-between gap-2 text-left text-[11px] font-semibold uppercase tracking-[0.05em] transition-colors cursor-pointer {{ $grupAktif ? 'text-ink-black bg-canvas-mist/90' : 'text-ash-veil hover:text-ink-black hover:bg-canvas-mist/60' }}">
                            <span class="truncate">{{ $judulKelompok }}</span>
                            <svg data-group-chevron class="w-3.5 h-3.5 shrink-0 text-slate-ink/70 transition-transform duration-200 {{ $terbukaAwal ? 'rotate-180' : '' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </button>
                        <div data-group-panel="{{ $kunciGrupMobile }}"
                             data-group-open="{{ $terbukaAwal ? 'true' : 'false' }}"
                             data-accordion-closed="{{ $terbukaAwal ? 'false' : 'true' }}"
                             class="pm-accordion-panel">
                            <div class="pm-accordion-inner">
                                <div class="mt-1 space-y-1">
                                    @foreach ($daftarItem as $tautan)
                                        @php
                                            $sedangAktif = $cekAktif($tautan['route']);
                                        @endphp
                                        <a href="{{ route($tautan['route']) }}"
                                           @if($sedangAktif) aria-current="page" @endif
                                           class="flex items-center justify-between gap-2.5 rounded-full px-3.5 py-2.5 text-[14px] tracking-body transition-colors {{ $sedangAktif ? 'bg-shop-violet/10 text-ink-black font-semibold border border-shop-violet/18' : 'text-ink-black/80 font-medium border border-transparent hover:bg-canvas-mist' }}">
                                            <span class="flex items-center gap-2.5 min-w-0">
                                                <svg class="w-[18px] h-[18px] shrink-0 {{ $sedangAktif ? 'text-shop-violet' : 'text-slate-ink/80' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $ikonSvgPath($tautan['route']) !!}</svg>
                                                <span class="truncate">{{ $tautan['label'] }}</span>
                                            </span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($pengguna)
                <div class="pt-4 border-t border-faint-border">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full surface-pill py-2.5 px-4 text-[14px] font-medium tracking-body text-ink-black hover:bg-canvas-mist inline-flex items-center justify-center gap-2 transition-colors cursor-pointer">
                            <svg class="w-4 h-4 text-muted-gray" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
                            <span>Keluar</span>
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>

    <!-- Main Shell Wrapper -->
    <div id="main-shell" class="lg:pl-[252px] print:pl-0 min-h-screen flex flex-col transition-[padding] duration-200">
        <main class="pm-page-enter flex-1 w-full max-w-[1200px] mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-20 md:pt-9 md:pb-24 print:max-w-none print:p-0">
            @yield('content')
        </main>

        <!-- Minimal Dark Footer Band (DESIGN.md Layout) -->
        <footer class="bg-ink-black text-pure-white mt-auto print:hidden">
            <div class="max-w-[1200px] mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-14">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-10 pb-10 border-b border-pure-white/10">
                    <div class="md:col-span-5">
                        <div class="flex items-center gap-3">
                            <img src="{{ asset('images/logo-pm.png') }}"
                                 alt="Logo Pigura Matahari"
                                 class="w-9 h-9 rounded-[11px] object-cover shrink-0 ring-1 ring-pure-white/15">
                            <p class="text-[22px] font-medium tracking-display text-pure-white">
                                pigura matahari<span class="text-shop-violet">.</span>
                            </p>
                        </div>
                        <p class="mt-3 text-[14px] tracking-body text-pure-white/65 max-w-[360px] leading-[1.55]">
                            Bengkel dan galeri pigura Purwokerto untuk bingkai standar, pesanan custom, dan perawatan koleksi karya Anda.
                        </p>
                    </div>

                    <div class="md:col-span-4 space-y-2.5">
                        <p class="text-[12px] tracking-body-sm text-pure-white/45">Jelajahi</p>
                        <div class="flex flex-col gap-2 text-[14px] tracking-body">
                            <a href="{{ route('beranda') }}" class="text-pure-white/80 hover:text-pure-white transition-colors w-fit">Beranda</a>
                            @if (\Illuminate\Support\Facades\Route::has('crm.katalog'))
                                <a href="{{ route('crm.katalog') }}" class="text-pure-white/80 hover:text-pure-white transition-colors w-fit">Katalog Model Pigura</a>
                            @endif
                            @if (\Illuminate\Support\Facades\Route::has('crm.promosi-aktif'))
                                <a href="{{ route('crm.promosi-aktif') }}" class="text-pure-white/80 hover:text-pure-white transition-colors w-fit">Promosi Aktif</a>
                            @endif
                        </div>
                    </div>

                    <div class="md:col-span-3 space-y-2.5">
                        <p class="text-[12px] tracking-body-sm text-pure-white/45">Akun Anda</p>
                        @if ($pengguna)
                            <p class="text-[14px] tracking-body text-pure-white">{{ $pengguna->nama }}</p>
                            <p class="text-[12px] tracking-body-sm text-pure-white/55">{{ $namaPeran }} · {{ '@' . $pengguna->username }}</p>
                            <form method="POST" action="{{ route('logout') }}" class="pt-2">
                                @csrf
                                <button type="submit" class="rounded-full border border-pure-white/20 px-4 py-1.5 text-[12px] font-medium tracking-body-sm text-pure-white hover:bg-pure-white/10 transition-colors cursor-pointer">
                                    Keluar
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                <div class="pt-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-[12px] tracking-body-sm text-pure-white/45">
                    <p>&copy; {{ date('Y') }} Pigura Matahari Purwokerto.</p>
                    <p>Sistem Informasi Operasional &amp; Pemesanan Bingkai</p>
                </div>
            </div>
        </footer>
    </div>

    <x-toast-notifications />

    <!-- Reusable DESIGN.md Confirmation Dialog (triggered by form[data-confirm]) -->
    <div id="confirm-modal"
         class="hidden fixed inset-0 z-50 flex items-center justify-center p-4"
         role="dialog"
         aria-modal="true"
         aria-labelledby="confirm-modal-title"
         aria-describedby="confirm-modal-message">
        <div data-confirm-cancel class="fixed inset-0 bg-ink-black/30 backdrop-blur-[2px]"></div>
        <div class="pm-modal-panel relative z-10 w-full max-w-[440px] surface-card p-6 sm:p-7 shadow-float">
            <div class="flex items-start justify-between gap-4">
                <div class="w-11 h-11 rounded-[16px] bg-canvas-mist flex items-center justify-center text-ink-black shrink-0">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4"/><path d="M12 17h.01"/><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/></svg>
                </div>
                <button type="button"
                        data-confirm-cancel
                        aria-label="Tutup dialog konfirmasi"
                        class="w-8 h-8 rounded-full bg-canvas-mist hover:bg-faint-border flex items-center justify-center text-ink-black transition-colors cursor-pointer">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </div>

            <h3 id="confirm-modal-title" class="mt-4 text-[18px] font-semibold tracking-display text-ink-black">
                Konfirmasi Tindakan
            </h3>
            <p id="confirm-modal-message" class="mt-2 text-[14px] tracking-body text-muted-gray leading-[1.5]"></p>

            <div class="mt-6 pt-4 border-t border-faint-border flex items-center justify-end gap-2.5">
                <button type="button"
                        data-confirm-cancel
                        class="surface-pill px-5 py-2.5 text-[14px] font-medium tracking-body text-ink-black hover:bg-canvas-mist transition cursor-pointer">
                    Batal
                </button>
                <button type="button"
                        id="confirm-modal-accept"
                        class="rounded-full bg-ink-black hover:bg-slate-ink text-pure-white px-5 py-2.5 text-[14px] font-medium tracking-body transition cursor-pointer">
                    Ya, Lanjutkan
                </button>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const drawer = document.getElementById('menu-drawer');
            const openButtons = document.querySelectorAll('[data-menu-open]');
            const closeButtons = document.querySelectorAll('[data-menu-close]');

            const setDrawer = (open) => {
                if (!drawer) return;
                drawer.classList.toggle('hidden', !open);
                document.body.classList.toggle('overflow-hidden', open);
                openButtons.forEach((btn) => btn.setAttribute('aria-expanded', open ? 'true' : 'false'));
            };

            openButtons.forEach((btn) => btn.addEventListener('click', () => setDrawer(true)));
            closeButtons.forEach((btn) => btn.addEventListener('click', () => setDrawer(false)));

            // Collapsible Menu Groups (Desktop Sidebar & Mobile Drawer — Smooth CSS Grid Accordion)
            document.querySelectorAll('[data-group-toggle]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const key = btn.dataset.groupToggle;
                    const panel = document.querySelector(`[data-group-panel="${key}"]`);
                    if (!panel) return;
                    const willOpen = panel.dataset.groupOpen !== 'true';
                    panel.dataset.groupOpen = willOpen ? 'true' : 'false';
                    panel.dataset.accordionClosed = willOpen ? 'false' : 'true';
                    btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
                    btn.querySelector('[data-group-chevron]')?.classList.toggle('rotate-180', willOpen);
                });
            });

            // Desktop Collapsible Sidebar (persisted in localStorage)
            const desktopSidebar = document.getElementById('desktop-sidebar');
            const mainShell = document.getElementById('main-shell');
            const sidebarToggle = document.querySelector('[data-sidebar-toggle]');
            const sidebarChevron = document.querySelector('[data-sidebar-chevron]');
            const sidebarHeader = desktopSidebar?.querySelector('[data-sidebar-header]');

            const applySidebarState = (collapsed) => {
                if (!desktopSidebar || !mainShell) return;
                desktopSidebar.dataset.sidebarCollapsed = collapsed ? 'true' : 'false';
                desktopSidebar.classList.toggle('w-[252px]', !collapsed);
                desktopSidebar.classList.toggle('w-[76px]', collapsed);
                mainShell.classList.toggle('lg:pl-[252px]', !collapsed);
                mainShell.classList.toggle('lg:pl-[76px]', collapsed);

                sidebarHeader?.classList.toggle('flex-col', collapsed);
                sidebarHeader?.classList.toggle('px-2', collapsed);
                sidebarHeader?.classList.toggle('px-4', !collapsed);
                sidebarHeader?.classList.toggle('justify-between', !collapsed);

                desktopSidebar.querySelectorAll('[data-sidebar-expanded]').forEach((el) => {
                    el.classList.toggle('hidden', collapsed);
                    if (el.hasAttribute('data-group-toggle')) {
                        el.classList.toggle('flex', !collapsed);
                    }
                });
                desktopSidebar.querySelectorAll('[data-sidebar-link]').forEach((link) => {
                    link.classList.toggle('justify-center', collapsed);
                    link.classList.toggle('justify-between', !collapsed);
                    link.classList.toggle('px-0', collapsed);
                    link.classList.toggle('px-3.5', !collapsed);
                });
                desktopSidebar.querySelectorAll('[data-group-panel]').forEach((panel) => {
                    const list = panel.querySelector('[data-group-list]');
                    if (collapsed) {
                        panel.dataset.accordionClosed = 'false';
                        list?.classList.remove('mt-1');
                    } else {
                        panel.dataset.accordionClosed = panel.dataset.groupOpen === 'true' ? 'false' : 'true';
                        list?.classList.add('mt-1');
                    }
                });
                const acc = desktopSidebar.querySelector('[data-sidebar-account]');
                acc?.classList.toggle('justify-center', collapsed);
                acc?.classList.toggle('px-0', collapsed);
                acc?.classList.toggle('px-1.5', !collapsed);

                sidebarChevron?.classList.toggle('rotate-180', collapsed);
                sidebarToggle?.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            };

            if (desktopSidebar) {
                const saved = localStorage.getItem('pm_sidebar_collapsed') === '1';
                applySidebarState(saved);
                sidebarToggle?.addEventListener('click', () => {
                    const next = desktopSidebar.dataset.sidebarCollapsed !== 'true';
                    localStorage.setItem('pm_sidebar_collapsed', next ? '1' : '0');
                    applySidebarState(next);
                });
            }

            const profileBtn = document.querySelector('[data-profile-toggle]');
            const profilePopover = document.getElementById('profile-popover');
            if (profileBtn && profilePopover) {
                const setProfile = (open) => {
                    profilePopover.classList.toggle('hidden', !open);
                    profileBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
                };
                profileBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    setProfile(profilePopover.classList.contains('hidden'));
                });
                document.addEventListener('click', (e) => {
                    if (!profilePopover.contains(e.target) && !profileBtn.contains(e.target)) {
                        setProfile(false);
                    }
                });
            }

            // Password visibility toggles for password fields
            document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const input = document.getElementById(btn.dataset.togglePassword);
                    if (!input) return;
                    const showing = input.type === 'text';
                    input.type = showing ? 'password' : 'text';
                    btn.setAttribute('aria-pressed', showing ? 'false' : 'true');
                    btn.setAttribute('aria-label', showing ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi');
                    btn.querySelector('[data-eye-open]')?.classList.toggle('hidden', !showing);
                    btn.querySelector('[data-eye-closed]')?.classList.toggle('hidden', showing);
                });
            });

            // Reusable Confirmation Modal for form[data-confirm]
            const confirmModal = document.getElementById('confirm-modal');
            const confirmTitle = document.getElementById('confirm-modal-title');
            const confirmMessage = document.getElementById('confirm-modal-message');
            const confirmAccept = document.getElementById('confirm-modal-accept');
            let pendingForm = null;

            const closeConfirm = (accepted = false) => {
                const cancelledForm = !accepted ? pendingForm : null;
                confirmModal?.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
                pendingForm = null;
                if (cancelledForm) {
                    cancelledForm.dispatchEvent(new CustomEvent('confirm-cancelled'));
                }
            };

            document.querySelectorAll('form[data-confirm]').forEach((form) => {
                form.addEventListener('submit', (e) => {
                    if (form.dataset.confirmed === 'true' || !confirmModal) return;
                    e.preventDefault();
                    pendingForm = form;
                    if (confirmTitle) confirmTitle.textContent = form.dataset.confirmTitle || 'Konfirmasi Tindakan';
                    if (confirmMessage) confirmMessage.textContent = form.dataset.confirm || '';
                    if (confirmAccept) confirmAccept.textContent = form.dataset.confirmLabel || 'Ya, Lanjutkan';
                    confirmModal.classList.remove('hidden');
                    document.body.classList.add('overflow-hidden');
                    confirmAccept?.focus();
                });
            });

            confirmAccept?.addEventListener('click', () => {
                if (!pendingForm) return;
                const formToSubmit = pendingForm;
                formToSubmit.dataset.confirmed = 'true';
                closeConfirm(true);
                formToSubmit.requestSubmit ? formToSubmit.requestSubmit() : formToSubmit.submit();
            });

            document.querySelectorAll('[data-confirm-cancel]').forEach((btn) => {
                btn.addEventListener('click', () => closeConfirm(false));
            });

            // Side toast notifications with countdown bar, hover pause, and slide-out dismiss.
            document.querySelectorAll('[data-toast]').forEach((el) => {
                const delay = Number(el.dataset.autoDismiss || 4500);
                const progress = el.querySelector('[data-toast-progress]');
                const closeBtn = el.querySelector('[data-toast-close]');
                let remaining = delay;
                let startedAt = Date.now();
                let timer = null;
                let dismissed = false;

                if (progress) {
                    progress.style.animationDuration = `${delay}ms`;
                }

                const dismiss = () => {
                    if (dismissed) return;
                    dismissed = true;
                    clearTimeout(timer);
                    el.classList.add('is-leaving');
                    setTimeout(() => {
                        const stack = el.parentElement;
                        el.remove();
                        if (stack && stack.children.length === 0) {
                            stack.remove();
                        }
                    }, 280);
                };

                const pause = () => {
                    if (dismissed || timer === null) return;
                    clearTimeout(timer);
                    timer = null;
                    remaining = Math.max(0, remaining - (Date.now() - startedAt));
                    if (progress) {
                        progress.style.animationPlayState = 'paused';
                    }
                };

                const resume = () => {
                    if (dismissed || timer !== null) return;
                    startedAt = Date.now();
                    if (progress) {
                        progress.style.animationPlayState = 'running';
                    }
                    timer = setTimeout(dismiss, Math.max(remaining, 150));
                };

                closeBtn?.addEventListener('click', dismiss);
                el.addEventListener('mouseenter', pause);
                el.addEventListener('mouseleave', resume);
                el.addEventListener('focusin', pause);
                el.addEventListener('focusout', resume);
                resume();
            });

            // Smooth KPI Number Count-Up
            document.querySelectorAll('[data-countup]').forEach((el) => {
                const raw = (el.textContent || '').trim();
                const match = raw.match(/^(.*?)(-?\d[\d.]*)(.*)$/);
                if (!match) return;
                const prefix = match[1];
                const numStr = match[2];
                const suffix = match[3];
                const target = Number(numStr.replace(/\./g, ''));
                if (!Number.isFinite(target) || target === 0) return;

                const duration = 680;
                const start = performance.now();
                const tick = (now) => {
                    const progress = Math.min(1, (now - start) / duration);
                    const eased = 1 - Math.pow(1 - progress, 3);
                    const current = Math.round(target * eased);
                    el.textContent = prefix + current.toLocaleString('id-ID') + suffix;
                    if (progress < 1) {
                        requestAnimationFrame(tick);
                    } else {
                        el.textContent = raw;
                    }
                };
                requestAnimationFrame(tick);
            });

            // Micro-Parallax (Hero Banners) & Gallery 3D Tilt (Catalog Cards) — Mouse/Trackpad (works on touchscreen laptops too)
            document.querySelectorAll('[data-parallax-root]').forEach((root) => {
                const layers = root.querySelectorAll('[data-parallax-layer]');
                if (!layers.length) return;
                root.addEventListener('pointermove', (e) => {
                    if (e.pointerType === 'touch') return;
                    const rect = root.getBoundingClientRect();
                    const nx = ((e.clientX - rect.left) / rect.width - 0.5) * 2;
                    const ny = ((e.clientY - rect.top) / rect.height - 0.5) * 2;
                    layers.forEach((layer) => {
                        const depth = Number(layer.dataset.parallaxLayer || 16);
                        layer.style.transform = `translate3d(${(nx * depth).toFixed(1)}px, ${(ny * depth).toFixed(1)}px, 0)`;
                    });
                });
                root.addEventListener('pointerleave', () => {
                    layers.forEach((layer) => {
                        layer.style.transform = 'translate3d(0, 0, 0)';
                    });
                });
            });

            document.querySelectorAll('[data-tilt-card]').forEach((card) => {
                card.addEventListener('pointermove', (e) => {
                    if (e.pointerType === 'touch') return;
                    const rect = card.getBoundingClientRect();
                    const nx = ((e.clientX - rect.left) / rect.width - 0.5) * 2;
                    const ny = ((e.clientY - rect.top) / rect.height - 0.5) * 2;
                    const rx = (-ny * 6.5).toFixed(2);
                    const ry = (nx * 6.5).toFixed(2);
                    card.style.transform = `perspective(900px) translateY(-5px) rotateX(${rx}deg) rotateY(${ry}deg)`;
                });
                card.addEventListener('pointerleave', () => {
                    card.style.transform = '';
                });
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    setDrawer(false);
                    if (profilePopover) {
                        profilePopover.classList.add('hidden');
                        profileBtn?.setAttribute('aria-expanded', 'false');
                    }
                    closeConfirm();
                }
            });
        });
    </script>

    @stack('scripts')
</body>
</html>
