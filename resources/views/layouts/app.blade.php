<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Pigura Matahari')</title>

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

    // Navigasi utama pada rail 64px kiri (sesuai role & route yang terdaftar)
    $navUtama = [
        [
            'label' => 'Beranda',
            'route' => 'beranda',
            'aktif' => request()->routeIs('beranda'),
            'ikon'  => 'home',
        ],
        [
            'label' => 'Katalog Pigura',
            'route' => 'crm.katalog',
            'aktif' => request()->routeIs('crm.katalog'),
            'ikon'  => 'grid',
        ],
        [
            'label' => 'Promosi Aktif',
            'route' => 'crm.promosi-aktif',
            'aktif' => request()->routeIs('crm.promosi-aktif'),
            'ikon'  => 'spark',
        ],
    ];

    if ($peran === 'pelanggan') {
        $navUtama[] = [
            'label' => 'Pesan Sekarang',
            'route' => 'pesanan.saya.create',
            'aktif' => request()->routeIs('pesanan.saya.create'),
            'ikon'  => 'plus',
        ];
        $navUtama[] = [
            'label' => 'Pesanan Saya',
            'route' => 'pesanan.saya.index',
            'aktif' => request()->routeIs('pesanan.saya.index', 'pesanan.saya.show'),
            'ikon'  => 'bag',
        ];
        $navUtama[] = [
            'label' => 'Profil Saya',
            'route' => 'crm.profil.edit',
            'aktif' => request()->routeIs('crm.profil.*'),
            'ikon'  => 'user',
        ];
    } else {
        $navUtama[] = [
            'label' => 'Pesanan',
            'route' => 'pesanan.pesanan.index',
            'aktif' => request()->routeIs('pesanan.pesanan.*'),
            'ikon'  => 'bag',
        ];
        $navUtama[] = [
            'label' => 'Antrean Konfirmasi',
            'route' => 'pesanan.antrean.index',
            'aktif' => request()->routeIs('pesanan.antrean.*'),
            'ikon'  => 'inbox',
        ];
        if ($peran === 'pemilik') {
            $navUtama[] = [
                'label' => 'Kelola Model',
                'route' => 'crm.model-pigura.index',
                'aktif' => request()->routeIs('crm.model-pigura.*'),
                'ikon'  => 'layers',
            ];
        }
        $navUtama[] = [
            'label' => 'Stok Pigura',
            'route' => 'stok.pigura-standar.index',
            'aktif' => request()->routeIs('stok.*'),
            'ikon'  => 'box',
        ];
    }

    $navUtama = collect($navUtama)
        ->filter(fn ($item) => \Illuminate\Support\Facades\Route::has($item['route']))
        ->values();

    // Kelompok menu lengkap untuk panel laci (drawer)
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
@endphp

    <!-- Persistent 64px Left Sidebar Nav Rail (Desktop) -->
    <aside aria-label="Navigasi utama" class="hidden md:flex fixed inset-y-0 left-0 z-40 w-16 bg-pure-white flex-col items-center justify-between py-4 select-none">
        <!-- Brand Monogram -->
        <a href="{{ route('beranda') }}"
           title="Pigura Matahari"
           class="w-12 h-12 rounded-[20px] flex items-center justify-center text-[18px] font-semibold tracking-display text-ink-black hover:bg-canvas-mist focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-shop-violet transition-colors">
            <span>pm</span><span class="text-shop-violet">.</span>
        </a>

        <!-- Center Icon Rail -->
        <nav class="flex flex-col items-center gap-1.5">
            @foreach ($navUtama as $item)
                <a href="{{ route($item['route']) }}"
                   aria-label="{{ $item['label'] }}"
                   @if($item['aktif']) aria-current="page" @endif
                   class="group relative w-12 h-12 rounded-[20px] flex items-center justify-center focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-shop-violet transition-colors {{ $item['aktif'] ? 'bg-canvas-mist text-ink-black' : 'text-muted-gray hover:text-ink-black hover:bg-canvas-mist/60' }}">
                    @switch($item['ikon'])
                        @case('home')
                            <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.5"/><path d="M9.5 21v-6a1 1 0 0 1 1-1h3a1 1 0 0 1 1 1v6"/></svg>
                            @break
                        @case('grid')
                            <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="3.5" y="3.5" width="7" height="7" rx="2"/><rect x="13.5" y="3.5" width="7" height="7" rx="2"/><rect x="3.5" y="13.5" width="7" height="7" rx="2"/><rect x="13.5" y="13.5" width="7" height="7" rx="2"/></svg>
                            @break
                        @case('spark')
                            <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41 13.42 20.58a2 2 0 0 1-2.83 0L3 13V4a1 1 0 0 1 1-1h9l7.59 7.59a2 2 0 0 1 0 2.82Z"/><circle cx="7.5" cy="7.5" r="1.25"/></svg>
                            @break
                        @case('plus')
                            <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="3.5" y="3.5" width="17" height="17" rx="5"/><path d="M12 8.5v7M8.5 12h7"/></svg>
                            @break
                        @case('bag')
                            <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8h12l1 12.5a1.5 1.5 0 0 1-1.5 1.5h-11A1.5 1.5 0 0 1 5 20.5L6 8Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg>
                            @break
                        @case('inbox')
                            <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3.5 13.5h5l1.5 2.5h4l1.5-2.5h5"/><path d="M5.45 5.11 3.5 13.5V19a1.5 1.5 0 0 0 1.5 1.5h14a1.5 1.5 0 0 0 1.5-1.5v-5.5l-1.95-8.39A1.5 1.5 0 0 0 17.09 4H6.91a1.5 1.5 0 0 0-1.46 1.11Z"/></svg>
                            @break
                        @case('layers')
                            <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="4" width="16" height="16" rx="3"/><rect x="7.5" y="7.5" width="9" height="9" rx="1.5"/></svg>
                            @break
                        @case('box')
                            <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Z"/><path d="M12 12 4 7.5M12 12l8-4.5M12 12v9"/></svg>
                            @break
                        @case('user')
                            <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8.5" r="3.5"/><path d="M5.5 20a6.5 6.5 0 0 1 13 0"/></svg>
                            @break
                    @endswitch
                    <span class="pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity duration-150 absolute left-14 whitespace-nowrap rounded-full bg-ink-black text-pure-white text-[12px] tracking-body-sm px-3 py-1.5 shadow-float">
                        {{ $item['label'] }}
                    </span>
                </a>
            @endforeach

            <!-- All Menu Drawer Button -->
            <button type="button"
                    data-menu-open
                    aria-label="Semua menu"
                    aria-controls="menu-drawer"
                    aria-expanded="false"
                    class="group relative w-12 h-12 rounded-[20px] flex items-center justify-center text-muted-gray hover:text-ink-black hover:bg-canvas-mist/60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-shop-violet transition-colors cursor-pointer">
                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><path d="M5 7h14M5 12h14M5 17h10"/></svg>
                <span class="pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity duration-150 absolute left-14 whitespace-nowrap rounded-full bg-ink-black text-pure-white text-[12px] tracking-body-sm px-3 py-1.5 shadow-float">
                    Semua Menu
                </span>
            </button>
        </nav>

        <!-- Bottom Profile Avatar & Logout -->
        <div class="flex flex-col items-center gap-2">
            @if ($pengguna)
                <button type="button"
                        data-profile-toggle
                        aria-label="Akun {{ $pengguna->nama }}"
                        aria-controls="profile-popover"
                        aria-expanded="false"
                        class="group relative w-8 h-8 rounded-full border border-faint-border bg-canvas-mist text-[11px] font-medium tracking-micro text-ink-black flex items-center justify-center hover:border-ink-black/30 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-shop-violet transition-colors cursor-pointer">
                    {{ $inisial }}
                    <span class="pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity duration-150 absolute left-12 whitespace-nowrap rounded-full bg-ink-black text-pure-white text-[12px] tracking-body-sm px-3 py-1.5 shadow-float">
                        {{ $pengguna->nama }} · {{ $namaPeran }}
                    </span>
                </button>
            @endif
        </div>
    </aside>

    <!-- Floating Profile Popover (Desktop) -->
    @if ($pengguna)
        <div id="profile-popover" class="hidden fixed bottom-4 left-20 z-50 w-64 surface-card p-4">
            <div class="flex items-center gap-3 pb-3 border-b border-faint-border">
                <div class="w-10 h-10 rounded-full border border-faint-border bg-canvas-mist flex items-center justify-center text-[13px] font-medium text-ink-black shrink-0">
                    {{ $inisial }}
                </div>
                <div class="min-w-0">
                    <p class="text-[14px] font-medium tracking-body text-ink-black truncate">{{ $pengguna->nama }}</p>
                    <p class="text-[12px] tracking-body-sm text-muted-gray truncate">{{ $namaPeran }} · {{ '@' . $pengguna->username }}</p>
                </div>
            </div>
            <div class="pt-3 flex flex-col gap-1.5">
                @if ($peran === 'pelanggan' && \Illuminate\Support\Facades\Route::has('crm.profil.edit'))
                    <a href="{{ route('crm.profil.edit') }}" class="w-full rounded-full px-3.5 py-2 text-[14px] tracking-body text-ink-black hover:bg-canvas-mist transition-colors">
                        Pengaturan Profil
                    </a>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full text-left rounded-full px-3.5 py-2 text-[14px] tracking-body text-muted-gray hover:text-ink-black hover:bg-canvas-mist transition-colors cursor-pointer">
                        Keluar dari Akun
                    </button>
                </form>
            </div>
        </div>
    @endif

    <!-- Mobile Top Header -->
    <header class="md:hidden sticky top-0 z-30 bg-pure-white/95 backdrop-blur-sm h-14 px-4 flex items-center justify-between">
        <a href="{{ route('beranda') }}" class="text-[18px] font-medium tracking-display text-ink-black">
            pigura matahari<span class="text-shop-violet">.</span>
        </a>
        <div class="flex items-center gap-2">
            @if ($pengguna)
                <span class="rounded-full bg-canvas-mist px-3 py-1 text-[12px] tracking-body-sm text-muted-gray">
                    {{ $namaPeran }}
                </span>
            @endif
            <button type="button" data-menu-open aria-label="Buka menu" class="w-10 h-10 rounded-full bg-canvas-mist flex items-center justify-center text-ink-black cursor-pointer">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><path d="M5 7h14M5 12h14M5 17h10"/></svg>
            </button>
        </div>
    </header>

    <!-- Slide-over Full Menu Drawer (Desktop & Mobile) -->
    <div id="menu-drawer" class="hidden fixed inset-0 z-50" role="dialog" aria-modal="true" aria-label="Semua menu navigasi">
        <div data-menu-close class="fixed inset-0 bg-ink-black/25 backdrop-blur-[2px]"></div>
        <div class="fixed inset-y-3 left-3 md:left-20 w-[calc(100%-24px)] max-w-[340px] surface-card p-6 flex flex-col overflow-hidden">
            <div class="flex items-center justify-between pb-4 border-b border-faint-border">
                <div>
                    <p class="text-[18px] font-medium tracking-display text-ink-black">
                        pigura matahari<span class="text-shop-violet">.</span>
                    </p>
                    @if ($pengguna)
                        <p class="text-[12px] tracking-body-sm text-muted-gray mt-0.5">
                            {{ $pengguna->nama }} · {{ $namaPeran }}
                        </p>
                    @endif
                </div>
                <button type="button" data-menu-close aria-label="Tutup menu" class="w-9 h-9 rounded-full bg-canvas-mist flex items-center justify-center text-ink-black hover:bg-faint-border transition-colors cursor-pointer">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto py-4 space-y-6 no-scrollbar">
                @foreach ($kelompokMenu as $judulKelompok => $daftarItem)
                    <div>
                        <p class="px-3 mb-2 text-[11px] font-medium uppercase tracking-[0.04em] text-muted-gray">
                            {{ $judulKelompok }}
                        </p>
                        <div class="space-y-1">
                            @foreach ($daftarItem as $tautan)
                                @php
                                    $routePola = str_ends_with($tautan['route'], '.index')
                                        ? str_replace('.index', '.*', $tautan['route'])
                                        : $tautan['route'];
                                    $sedangAktif = request()->routeIs($tautan['route'], $routePola);
                                @endphp
                                <a href="{{ route($tautan['route']) }}"
                                   @if($sedangAktif) aria-current="page" @endif
                                   class="flex items-center justify-between rounded-full px-3.5 py-2.5 text-[14px] tracking-body transition-colors {{ $sedangAktif ? 'bg-canvas-mist text-ink-black font-medium' : 'text-slate-ink hover:bg-canvas-mist/70' }}">
                                    <span>{{ $tautan['label'] }}</span>
                                    <svg class="w-3.5 h-3.5 {{ $sedangAktif ? 'text-ink-black' : 'text-muted-gray' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m9 6 6 6-6 6"/></svg>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($pengguna)
                <div class="pt-4 border-t border-faint-border">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full surface-pill py-2.5 px-4 text-[14px] font-medium tracking-body text-ink-black hover:bg-canvas-mist transition-colors cursor-pointer">
                            Keluar
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>

    <!-- Main Shell Wrapper -->
    <div class="md:pl-16 min-h-screen flex flex-col">
        <main class="flex-1 w-full max-w-[1200px] mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-20 md:pt-10 md:pb-24">
            @if (session('sukses') || session('success'))
                <div role="status" data-auto-dismiss="4500" class="mb-6 surface-card px-5 py-3.5 flex items-center justify-between gap-4 transition-all duration-300">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-2 h-2 rounded-full bg-shop-violet shrink-0"></span>
                        <p class="text-[14px] tracking-body text-ink-black">
                            {{ session('sukses') ?? session('success') }}
                        </p>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup notifikasi" class="text-[12px] tracking-body-sm text-muted-gray hover:text-ink-black cursor-pointer shrink-0">
                        Tutup
                    </button>
                </div>
            @endif

            @if (session('peringatan'))
                <div role="status" data-auto-dismiss="5500" class="mb-6 bg-slate-ink text-pure-white rounded-[28px] shadow-card px-5 py-3.5 flex items-center justify-between gap-4 transition-all duration-300">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-2 h-2 rounded-full bg-pure-white shrink-0"></span>
                        <p class="text-[14px] tracking-body text-pure-white/90">
                            {{ session('peringatan') }}
                        </p>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup peringatan" class="text-[12px] tracking-body-sm text-pure-white/65 hover:text-pure-white cursor-pointer shrink-0">
                        Tutup
                    </button>
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="mb-6 bg-ink-black text-pure-white rounded-[28px] shadow-card px-5 py-4 flex items-start justify-between gap-4">
                    <div class="space-y-1">
                        <p class="text-[14px] font-medium tracking-body">Perlu perhatian</p>
                        <ul class="text-[13px] tracking-body text-pure-white/80 space-y-0.5">
                            @foreach ($errors->all() as $pesanError)
                                <li>{{ $pesanError }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup pesan kesalahan" class="text-[12px] tracking-body-sm text-pure-white/70 hover:text-pure-white cursor-pointer shrink-0">
                        Tutup
                    </button>
                </div>
            @endif

            @yield('content')
        </main>

        <!-- Minimal Dark Footer Band (DESIGN.md Layout) -->
        <footer class="bg-ink-black text-pure-white mt-auto">
            <div class="max-w-[1200px] mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-14">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-10 pb-10 border-b border-pure-white/10">
                    <div class="md:col-span-5">
                        <p class="text-[22px] font-medium tracking-display text-pure-white">
                            pigura matahari<span class="text-shop-violet">.</span>
                        </p>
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

    <!-- Reusable DESIGN.md Confirmation Dialog (triggered by form[data-confirm]) -->
    <div id="confirm-modal"
         class="hidden fixed inset-0 z-50 flex items-center justify-center p-4"
         role="dialog"
         aria-modal="true"
         aria-labelledby="confirm-modal-title"
         aria-describedby="confirm-modal-message">
        <div data-confirm-cancel class="fixed inset-0 bg-ink-black/30 backdrop-blur-[2px]"></div>
        <div class="relative z-10 w-full max-w-[440px] surface-card p-6 sm:p-7 shadow-float">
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

            const closeConfirm = () => {
                confirmModal?.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
                pendingForm = null;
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
                closeConfirm();
                formToSubmit.requestSubmit ? formToSubmit.requestSubmit() : formToSubmit.submit();
            });

            document.querySelectorAll('[data-confirm-cancel]').forEach((btn) => {
                btn.addEventListener('click', closeConfirm);
            });

            // Auto-dismiss flash notifications (pause on hover)
            document.querySelectorAll('[data-auto-dismiss]').forEach((el) => {
                const delay = Number(el.dataset.autoDismiss || 4500);
                let timer = null;

                const dismiss = () => {
                    el.classList.add('opacity-0', '-translate-y-1', 'pointer-events-none');
                    setTimeout(() => el.remove(), 300);
                };

                const start = () => {
                    clearTimeout(timer);
                    timer = setTimeout(dismiss, delay);
                };

                el.addEventListener('mouseenter', () => clearTimeout(timer));
                el.addEventListener('mouseleave', start);
                start();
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
