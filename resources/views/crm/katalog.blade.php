@extends('layouts.app')

@section('title', 'Katalog Pigura — Pigura Matahari')

@section('content')
@php
    $peran = auth()->user()?->role ?? 'pelanggan';

    // Pemetaan warna bingkai ke kelas Tailwind literal & hex (untuk modal JS) tanpa inline style Blade
    $swatchWarna = function (string $namaWarna): array {
        $n = mb_strtolower(trim($namaWarna));

        return match (true) {
            str_contains($n, 'coklat tua') || str_contains($n, 'walnut') => [
                'hex' => '#4a3222', 'frame' => '#3f2a1d', 'bg' => '#edeae5',
                'hexClass' => 'bg-[#4a3222]', 'frameClass' => 'bg-[#3f2a1d]', 'bgClass' => 'bg-[#edeae5]',
            ],
            str_contains($n, 'coklat') || str_contains($n, 'kayu') || str_contains($n, 'jati') => [
                'hex' => '#7a5236', 'frame' => '#6b472d', 'bg' => '#efece6',
                'hexClass' => 'bg-[#7a5236]', 'frameClass' => 'bg-[#6b472d]', 'bgClass' => 'bg-[#efece6]',
            ],
            str_contains($n, 'natural') || str_contains($n, 'krem') || str_contains($n, 'beige') => [
                'hex' => '#c7a47b', 'frame' => '#b99368', 'bg' => '#f2efe9',
                'hexClass' => 'bg-[#c7a47b]', 'frameClass' => 'bg-[#b99368]', 'bgClass' => 'bg-[#f2efe9]',
            ],
            str_contains($n, 'hitam') || str_contains($n, 'gelap') => [
                'hex' => '#181818', 'frame' => '#141414', 'bg' => '#e9ebec',
                'hexClass' => 'bg-[#181818]', 'frameClass' => 'bg-[#141414]', 'bgClass' => 'bg-[#e9ebec]',
            ],
            str_contains($n, 'putih') || str_contains($n, 'ivory') => [
                'hex' => '#f5f5f2', 'frame' => '#ffffff', 'bg' => '#332f2d',
                'hexClass' => 'bg-[#f5f5f2]', 'frameClass' => 'bg-[#ffffff]', 'bgClass' => 'bg-[#332f2d]',
            ],
            str_contains($n, 'abu') || str_contains($n, 'slate') => [
                'hex' => '#7e8185', 'frame' => '#6d7074', 'bg' => '#eceeef',
                'hexClass' => 'bg-[#7e8185]', 'frameClass' => 'bg-[#6d7074]', 'bgClass' => 'bg-[#eceeef]',
            ],
            str_contains($n, 'emas') || str_contains($n, 'gold') => [
                'hex' => '#c49f54', 'frame' => '#b58d3d', 'bg' => '#332f2d',
                'hexClass' => 'bg-[#c49f54]', 'frameClass' => 'bg-[#b58d3d]', 'bgClass' => 'bg-[#332f2d]',
            ],
            str_contains($n, 'perak') || str_contains($n, 'silver') => [
                'hex' => '#b9bec2', 'frame' => '#a5abb0', 'bg' => '#eceeef',
                'hexClass' => 'bg-[#b9bec2]', 'frameClass' => 'bg-[#a5abb0]', 'bgClass' => 'bg-[#eceeef]',
            ],
            str_contains($n, 'merah') || str_contains($n, 'marun') => [
                'hex' => '#7c3333', 'frame' => '#6b2929', 'bg' => '#efeae8',
                'hexClass' => 'bg-[#7c3333]', 'frameClass' => 'bg-[#6b2929]', 'bgClass' => 'bg-[#efeae8]',
            ],
            str_contains($n, 'biru') || str_contains($n, 'navy') => [
                'hex' => '#354f6b', 'frame' => '#2b4159', 'bg' => '#eaedf0',
                'hexClass' => 'bg-[#354f6b]', 'frameClass' => 'bg-[#2b4159]', 'bgClass' => 'bg-[#eaedf0]',
            ],
            str_contains($n, 'hijau') || str_contains($n, 'sage') => [
                'hex' => '#4c6652', 'frame' => '#3e5443', 'bg' => '#ebeee9',
                'hexClass' => 'bg-[#4c6652]', 'frameClass' => 'bg-[#3e5443]', 'bgClass' => 'bg-[#ebeee9]',
            ],
            default => [
                'hex' => '#665a54', 'frame' => '#4f4641', 'bg' => '#ecebe8',
                'hexClass' => 'bg-[#665a54]', 'frameClass' => 'bg-[#4f4641]', 'bgClass' => 'bg-[#ecebe8]',
            ],
        };
    };

    $semuaWarna = $models
        ->flatMap(fn ($m) => $m->warna->pluck('nama_warna'))
        ->unique()
        ->sort()
        ->values();

    $sorotanHero = $models->take(4);
    $jumlahModel = $models->count();

    $dataModalJson = $models->mapWithKeys(function ($model) use ($swatchWarna) {
        $warnaList = $model->warna->map(fn ($w) => [
            'nama' => $w->nama_warna,
            'hex' => $swatchWarna($w->nama_warna)['hex'],
        ])->values();
        $utama = $swatchWarna($model->warna->first()?->nama_warna ?? $model->nama);

        return [
            $model->id => [
                'id' => $model->id,
                'nama' => $model->nama,
                'harga' => 'Rp ' . number_format($model->harga, 0, ',', '.'),
                'deskripsi' => $model->deskripsi ?: 'Bingkai pilihan Pigura Matahari yang dapat dipesan dalam ukuran standar maupun custom sesuai kebutuhan Anda.',
                'foto' => $model->foto ? asset('storage/' . $model->foto) : null,
                'bg' => $utama['bg'],
                'frame' => $utama['frame'],
                'warna' => $warnaList,
                'editUrl' => \Illuminate\Support\Facades\Route::has('crm.model-pigura.edit')
                    ? route('crm.model-pigura.edit', $model)
                    : '#',
            ],
        ];
    });
@endphp

<!-- Hero Discovery Constellation Band (DESIGN.md Signature) -->
<section class="pt-2 pb-12 md:pt-4 md:pb-16">
    <div class="mb-5">
        <a href="{{ route('beranda') }}"
           class="inline-flex items-center gap-1.5 surface-pill px-4 py-1.5 text-[13px] tracking-body text-ink-black hover:bg-canvas-mist focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-shop-violet transition-colors">
            <svg class="w-4 h-4 text-muted-gray" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
            <span>Kembali ke Beranda</span>
        </a>
    </div>

    @if ($sorotanHero->isNotEmpty())
        <!-- Floating Product Constellation Row (Desktop) -->
        <div class="hidden lg:grid grid-cols-4 gap-4 max-w-[920px] mx-auto mb-10 items-end">
            @foreach ($sorotanHero as $index => $sorot)
                @php
                    $warnaUtama = $sorot->warna->first()?->nama_warna ?? $sorot->nama;
                    $gaya = $swatchWarna($warnaUtama);
                    $offset = match ($index) {
                        0 => 'translate-y-3',
                        1 => '-translate-y-2',
                        2 => '-translate-y-1',
                        default => 'translate-y-4',
                    };
                @endphp
                <button type="button"
                        data-open-detail="{{ $sorot->id }}"
                        class="text-left surface-card p-2 transition-transform duration-200 hover:-translate-y-2 cursor-pointer {{ $offset }}">
                    <div class="aspect-square rounded-[20px] overflow-hidden relative flex items-center justify-center {{ $gaya['bgClass'] }}">
                        @if ($sorot->foto)
                            <img src="{{ asset('storage/' . $sorot->foto) }}"
                                 alt="{{ $sorot->nama }}"
                                 class="w-full h-full object-cover">
                        @else
                            <!-- Architectural Frame Silhouette -->
                            <div class="w-[68%] h-[76%] rounded-[6px] p-2.5 shadow-card flex items-center justify-center {{ $gaya['frameClass'] }}">
                                <div class="w-full h-full bg-pure-white rounded-[2px] p-3 flex items-center justify-center">
                                    <div class="w-full h-full bg-canvas-mist rounded-[1px]"></div>
                                </div>
                            </div>
                        @endif
                    </div>
                    <div class="px-2.5 pt-2.5 pb-1.5">
                        <p class="text-[14px] font-semibold tracking-body text-ink-black truncate">{{ $sorot->nama }}</p>
                        <p class="mt-0.5 text-[11px] tracking-micro text-muted-gray">
                            Rp {{ number_format($sorot->harga, 0, ',', '.') }} &middot; {{ $sorot->warna->count() }} warna
                        </p>
                    </div>
                </button>
            @endforeach
        </div>
    @endif

    <!-- Centered Wordmark + Search Bar -->
    <div class="text-center max-w-[660px] mx-auto">
        <h1 class="text-[36px] sm:text-[46px] font-medium tracking-[-0.055em] leading-[1.06] text-ink-black">
            katalog pigura<span class="text-shop-violet">.</span>
        </h1>
        <p class="mt-3 text-[16px] tracking-body-lg text-muted-gray leading-[1.45]">
            Koleksi bingkai aktif Pigura Matahari — dari profil kayu klasik hingga garis minimalis untuk foto dan karya seni.
        </p>

        <!-- Signature 9999px Search Input with Violet Circular Submit -->
        <form id="katalog-search-form" class="mt-7 max-w-[580px] mx-auto" role="search" aria-label="Cari model pigura">
            <div class="rounded-full bg-pure-white border border-ink-black/10 p-1 pl-5 flex items-center gap-2 shadow-pill focus-within:border-ink-black/25 transition-colors">
                <input id="katalog-search-input"
                       type="search"
                       autocomplete="off"
                       placeholder="Cari model bingkai, gaya, atau warna..."
                       class="w-full bg-transparent text-[16px] tracking-body-lg text-ink-black placeholder:text-muted-gray focus:outline-none py-2">
                <button type="submit"
                        aria-label="Cari di katalog"
                        class="w-12 h-12 rounded-full btn-violet flex items-center justify-center shrink-0 transition cursor-pointer">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                </button>
            </div>
        </form>
    </div>

    <!-- Category / Color Filter Pills (DESIGN.md Category Pill Spec) -->
    @if ($models->isNotEmpty())
        <div class="mt-7 flex flex-wrap items-center justify-center gap-2" role="group" aria-label="Filter warna pigura">
            <button type="button"
                    data-warna-filter="semua"
                    aria-pressed="true"
                    class="warna-pill rounded-full px-4 py-1.5 text-[14px] font-medium tracking-body bg-ink-black text-pure-white shadow-pill inline-flex items-center gap-2 transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-shop-violet">
                <span>Semua Model</span>
                <span class="text-[12px] opacity-75">{{ $jumlahModel }}</span>
            </button>

            @foreach ($semuaWarna as $namaWarna)
                @php $sw = $swatchWarna($namaWarna); @endphp
                <button type="button"
                        data-warna-filter="{{ mb_strtolower($namaWarna) }}"
                        aria-pressed="false"
                        class="warna-pill surface-pill py-1.5 pl-2 pr-4 text-[14px] tracking-body text-ink-black hover:bg-canvas-mist inline-flex items-center gap-2 transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-shop-violet">
                    <span class="w-4 h-4 rounded-full border border-ink-black/15 shrink-0 {{ $sw['hexClass'] }}"></span>
                    <span>{{ $namaWarna }}</span>
                </button>
            @endforeach
        </div>
    @endif
</section>

<!-- Section: Koleksi Model Pigura -->
<section class="mt-6 md:mt-8" aria-labelledby="heading-koleksi-pigura">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div class="flex items-center gap-2">
            <h2 id="heading-koleksi-pigura" class="text-[20px] font-semibold tracking-display text-ink-black">
                Koleksi Model Pigura
            </h2>
            <svg class="w-4 h-4 text-ink-black mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m9 6 6 6-6 6"/></svg>
            <span id="katalog-count" class="ml-1 text-[12px] tracking-body-sm text-muted-gray">
                {{ $jumlahModel }} model
            </span>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            @if ($models->count() > 1)
                <label class="sr-only" for="katalog-sort">Urutkan model</label>
                <div class="relative">
                    <select id="katalog-sort"
                            class="surface-pill appearance-none pl-4 pr-10 py-2 text-[13px] tracking-body text-ink-black focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-shop-violet cursor-pointer">
                        <option value="nama-asc">Urutkan: Nama A–Z</option>
                        <option value="harga-asc">Harga Terendah</option>
                        <option value="harga-desc">Harga Tertinggi</option>
                    </select>
                    <svg class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-muted-gray" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                </div>
            @endif

            @if ($peran === 'pemilik' && \Illuminate\Support\Facades\Route::has('crm.model-pigura.create'))
                <a href="{{ route('crm.model-pigura.create') }}"
                   class="surface-pill px-4 py-2 text-[13px] font-medium tracking-body text-ink-black hover:bg-canvas-mist inline-flex items-center gap-1.5 transition">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                    <span>Tambah Model</span>
                </a>
            @endif
        </div>
    </div>

    @if ($models->isEmpty())
        <div class="surface-card p-12 text-center max-w-[560px] mx-auto">
            <div class="w-14 h-14 rounded-[20px] bg-canvas-mist mx-auto flex items-center justify-center text-ink-black">
                <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="4" width="16" height="16" rx="3"/><rect x="8" y="8" width="8" height="8" rx="1.5"/></svg>
            </div>
            <h3 class="mt-5 text-[18px] font-medium tracking-display text-ink-black">
                Katalog model belum tersedia
            </h3>
            <p class="mt-2 text-[14px] tracking-body text-muted-gray leading-[1.5]">
                Saat ini belum ada model pigura aktif yang ditampilkan. Silakan cek kembali beberapa saat lagi atau hubungi toko kami.
            </p>
            @if ($peran === 'pemilik' && \Illuminate\Support\Facades\Route::has('crm.model-pigura.create'))
                <a href="{{ route('crm.model-pigura.create') }}" class="mt-6 btn-violet px-6 py-2.5 text-[14px] font-medium tracking-body inline-flex items-center gap-2 transition">
                    <span>Tambah Model Pertama</span>
                </a>
            @endif
        </div>
    @else
        <!-- 4-Column Product Card Grid (28px outer card, 20px inner image, dual-layer soft shadow, zero border) -->
        <div id="katalog-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
            @foreach ($models as $model)
                @php
                    $daftarNamaWarna = $model->warna->pluck('nama_warna');
                    $warnaPertama = $daftarNamaWarna->first() ?? $model->nama;
                    $gaya = $swatchWarna($warnaPertama);
                    $warnaKey = $daftarNamaWarna->map(fn ($w) => mb_strtolower($w))->implode('|');
                    $fotoUrl = $model->foto ? asset('storage/' . $model->foto) : '';
                @endphp
                <article data-model-card
                         data-id="{{ $model->id }}"
                         data-nama="{{ mb_strtolower($model->nama) }}"
                         data-harga="{{ (int) $model->harga }}"
                         data-warna="{{ $warnaKey }}"
                         data-search="{{ mb_strtolower($model->nama . ' ' . ($model->deskripsi ?? '') . ' ' . $daftarNamaWarna->implode(' ')) }}"
                         class="group surface-card p-2 flex flex-col transition-transform duration-200 hover:-translate-y-1">
                    <!-- Inner 1:1 Image Frame (20px radius, 8px inset white frame) -->
                    <button type="button"
                            data-open-detail="{{ $model->id }}"
                            aria-label="Lihat detail {{ $model->nama }}"
                            class="aspect-square w-full rounded-[20px] overflow-hidden relative flex items-center justify-center text-left cursor-pointer {{ $gaya['bgClass'] }}">
                        @if ($model->foto)
                            <img src="{{ $fotoUrl }}"
                                 alt="{{ $model->nama }}"
                                 loading="lazy"
                                 class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-[1.03]">
                        @else
                            <!-- Bespoke Gallery Frame Composition -->
                            <div class="w-[66%] h-[76%] rounded-[6px] p-3 shadow-card flex items-center justify-center transition-transform duration-300 group-hover:scale-[1.03] {{ $gaya['frameClass'] }}">
                                <div class="w-full h-full bg-pure-white rounded-[2px] p-3.5 flex items-center justify-center shadow-inner">
                                    <div class="w-full h-full rounded-[1px] bg-canvas-mist flex items-center justify-center">
                                        <span class="text-[11px] tracking-body-sm text-muted-gray/70">Pigura</span>
                                    </div>
                                </div>
                            </div>
                        @endif

                        <!-- Overlay Product Type Chip (DESIGN.md Product Image Tile) -->
                        @if ($model->warna->isNotEmpty())
                            <span class="absolute bottom-3 left-3 rounded-[12px] bg-pure-white/88 backdrop-blur-sm px-3 py-1 text-[12px] font-medium tracking-body-sm text-ink-black">
                                {{ $model->warna->count() }} pilihan warna
                            </span>
                        @endif
                    </button>

                    <!-- Card Content -->
                    <div class="px-3 pt-3.5 pb-3 flex-1 flex flex-col">
                        <div class="flex items-start justify-between gap-2">
                            <h3 class="text-[14px] font-semibold tracking-body text-ink-black leading-[1.3]">
                                {{ $model->nama }}
                            </h3>
                        </div>

                        <p class="mt-1 text-[16px] font-normal tracking-body-lg text-ink-black">
                            Rp {{ number_format($model->harga, 0, ',', '.') }}
                        </p>

                        @if ($model->deskripsi)
                            <p class="mt-1.5 text-[12px] tracking-body-sm text-muted-gray leading-[1.45] line-clamp-2">
                                {{ $model->deskripsi }}
                            </p>
                        @endif

                        <!-- Color Swatches (maks. 4 tampil di kartu agar tinggi grid seragam) -->
                        @if ($model->warna->isNotEmpty())
                            <div class="mt-3 flex flex-wrap items-center gap-1.5">
                                @foreach ($model->warna->take(4) as $warna)
                                    @php $swItem = $swatchWarna($warna->nama_warna); @endphp
                                    <span class="rounded-full bg-canvas-mist px-2.5 py-1 text-[11px] tracking-body-sm text-slate-ink inline-flex items-center gap-1.5">
                                        <span class="w-2.5 h-2.5 rounded-full border border-ink-black/15 shrink-0 {{ $swItem['hexClass'] }}"></span>
                                        <span>{{ $warna->nama_warna }}</span>
                                    </span>
                                @endforeach
                                @if ($model->warna->count() > 4)
                                    <span class="rounded-full bg-canvas-mist px-2.5 py-1 text-[11px] font-medium tracking-body-sm text-muted-gray">
                                        +{{ $model->warna->count() - 4 }}
                                    </span>
                                @endif
                            </div>
                        @else
                            <p class="mt-3 text-[11px] tracking-body-sm text-muted-gray">Warna standar bengkel</p>
                        @endif

                        <!-- Action Row -->
                        <div class="mt-auto pt-4 flex items-center gap-2">
                            <button type="button"
                                    data-open-detail="{{ $model->id }}"
                                    class="rounded-full bg-canvas-mist hover:bg-faint-border px-3.5 py-2 text-[12px] font-medium tracking-body-sm text-ink-black transition cursor-pointer">
                                Detail
                            </button>

                            @if ($peran === 'pelanggan' && \Illuminate\Support\Facades\Route::has('pesanan.saya.create'))
                                <a href="{{ route('pesanan.saya.create') }}"
                                   class="flex-1 text-center rounded-full bg-ink-black hover:bg-slate-ink text-pure-white px-4 py-2 text-[12px] font-medium tracking-body-sm transition">
                                    Pesan Bingkai
                                </a>
                            @elseif ($peran === 'pemilik' && \Illuminate\Support\Facades\Route::has('crm.model-pigura.edit'))
                                <a href="{{ route('crm.model-pigura.edit', $model) }}"
                                   class="flex-1 text-center surface-pill hover:bg-canvas-mist text-ink-black px-3.5 py-2 text-[12px] font-medium tracking-body-sm transition">
                                    Ubah Model
                                </a>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <!-- Filter Empty State -->
        <div id="katalog-empty-filter" class="hidden surface-card p-12 text-center mt-4">
            <p class="text-[16px] font-medium tracking-body-lg text-ink-black">Tidak ada model yang cocok</p>
            <p class="mt-1.5 text-[14px] tracking-body text-muted-gray">Coba ubah kata kunci pencarian atau pilih warna lain.</p>
            <button type="button" id="katalog-reset-btn" class="mt-5 surface-pill px-5 py-2 text-[14px] font-medium tracking-body text-ink-black hover:bg-canvas-mist transition cursor-pointer">
                Reset Filter Katalog
            </button>
        </div>
    @endif
</section>

<!-- Surface Level 3 Promo & Custom Framing Banner -->
<section class="mt-16 md:mt-20" aria-label="Promosi dan pemesanan custom">
    <div class="bg-ink-black text-pure-white rounded-[28px] shadow-card p-8 sm:p-10 md:p-12 flex flex-col md:flex-row md:items-center md:justify-between gap-8">
        <div class="max-w-[580px]">
            <span class="inline-flex items-center gap-2 rounded-full bg-pure-white/10 px-3.5 py-1 text-[12px] tracking-body-sm text-pure-white/80">
                <span class="w-1.5 h-1.5 rounded-full bg-shop-violet"></span>
                <span>Penawaran &amp; Ukuran Custom</span>
            </span>
            <h2 class="mt-4 text-[24px] sm:text-[30px] font-medium tracking-display leading-[1.15]">
                Butuh ukuran khusus atau promo potongan harga?
            </h2>
            <p class="mt-2.5 text-[15px] sm:text-[16px] tracking-body-lg text-pure-white/70 leading-[1.5]">
                Semua model pigura dapat dipesan sesuai ukuran foto, ijazah, atau lukisan Anda. Cek promosi yang sedang berlaku sebelum mengajukan pesanan.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3 shrink-0">
            @if (\Illuminate\Support\Facades\Route::has('crm.promosi-aktif'))
                <a href="{{ route('crm.promosi-aktif') }}" class="btn-violet px-6 py-3 text-[14px] font-medium tracking-body inline-flex items-center gap-2 transition">
                    <span>Lihat Promosi Aktif</span>
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                </a>
            @endif
            @if ($peran === 'pelanggan' && \Illuminate\Support\Facades\Route::has('pesanan.saya.create'))
                <a href="{{ route('pesanan.saya.create') }}" class="rounded-full bg-pure-white/12 hover:bg-pure-white/20 px-5 py-3 text-[14px] font-medium tracking-body text-pure-white transition">
                    Pesan Sekarang
                </a>
            @endif
        </div>
    </div>
</section>

<!-- Quick View Detail Modal (28px White Card, 20px Inner Visual) -->
<div id="katalog-modal"
     data-models="{{ json_encode($dataModalJson) }}"
     class="hidden fixed inset-0 z-50 flex items-center justify-center p-4"
     role="dialog"
     aria-modal="true"
     aria-labelledby="modal-model-nama">
    <div data-close-modal class="fixed inset-0 bg-ink-black/35 backdrop-blur-[2px]"></div>
    <div class="relative z-10 w-full max-w-[680px] max-h-[90vh] overflow-y-auto surface-card p-3 sm:p-4 shadow-float grid grid-cols-1 sm:grid-cols-12 gap-5">
        <button type="button"
                data-close-modal
                aria-label="Tutup detail model"
                class="absolute top-4 right-4 z-20 w-9 h-9 rounded-full bg-pure-white/90 shadow-pill flex items-center justify-center text-ink-black hover:bg-canvas-mist transition cursor-pointer">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg>
        </button>

        <div id="modal-model-visual" class="sm:col-span-6 aspect-square rounded-[20px] overflow-hidden bg-canvas-mist flex items-center justify-center"></div>

        <div class="sm:col-span-6 p-2 sm:py-3 sm:pr-3 flex flex-col justify-between">
            <div>
                <p class="text-[11px] uppercase tracking-[0.04em] text-muted-gray">Model Pigura Aktif</p>
                <h3 id="modal-model-nama" class="mt-1.5 text-[22px] font-medium tracking-display text-ink-black leading-[1.15]"></h3>
                <p id="modal-model-harga" class="mt-2 text-[20px] font-normal tracking-body-lg text-ink-black"></p>
                <p id="modal-model-deskripsi" class="mt-3 text-[14px] tracking-body text-muted-gray leading-[1.55]"></p>

                <div class="mt-5">
                    <p class="text-[12px] tracking-body-sm text-muted-gray mb-2">Pilihan Warna Tersedia</p>
                    <div id="modal-model-warna" class="flex flex-wrap gap-1.5"></div>
                </div>
            </div>

            <div class="mt-6 pt-4 border-t border-faint-border flex flex-wrap items-center gap-2.5">
                @if ($peran === 'pelanggan' && \Illuminate\Support\Facades\Route::has('pesanan.saya.create'))
                    <a href="{{ route('pesanan.saya.create') }}" class="flex-1 text-center btn-violet px-5 py-2.5 text-[14px] font-medium tracking-body transition">
                        Pesan Model Ini
                    </a>
                @elseif ($peran === 'pemilik')
                    <a id="modal-edit-link" href="#" class="flex-1 text-center rounded-full bg-ink-black text-pure-white px-5 py-2.5 text-[14px] font-medium tracking-body hover:bg-slate-ink transition">
                        Ubah Model
                    </a>
                @endif
                <button type="button" data-close-modal class="surface-pill px-4 py-2.5 text-[14px] tracking-body text-ink-black hover:bg-canvas-mist transition cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const modal = document.getElementById('katalog-modal');
        const modelsData = JSON.parse(modal?.dataset.models || '{}');
        const searchForm = document.getElementById('katalog-search-form');
        const searchInput = document.getElementById('katalog-search-input');
        const sortSelect = document.getElementById('katalog-sort');
        const grid = document.getElementById('katalog-grid');
        const cards = Array.from(document.querySelectorAll('[data-model-card]'));
        const warnaPills = Array.from(document.querySelectorAll('.warna-pill'));
        const countEl = document.getElementById('katalog-count');
        const emptyEl = document.getElementById('katalog-empty-filter');
        const resetBtn = document.getElementById('katalog-reset-btn');

        let activeWarna = 'semua';

        const applyFilterAndSort = () => {
            if (!cards.length) return;
            const q = (searchInput?.value || '').trim().toLowerCase();
            let visible = 0;

            cards.forEach((card) => {
                const warnaList = (card.dataset.warna || '').split('|').filter(Boolean);
                const matchWarna = activeWarna === 'semua' || warnaList.includes(activeWarna);
                const matchText = !q || (card.dataset.search || '').includes(q);
                const show = matchWarna && matchText;
                card.classList.toggle('hidden', !show);
                if (show) visible++;
            });

            if (grid && sortSelect) {
                const mode = sortSelect.value;
                const sorted = [...cards].sort((a, b) => {
                    if (mode === 'harga-asc') return Number(a.dataset.harga) - Number(b.dataset.harga);
                    if (mode === 'harga-desc') return Number(b.dataset.harga) - Number(a.dataset.harga);
                    return (a.dataset.nama || '').localeCompare(b.dataset.nama || '', 'id');
                });
                sorted.forEach((el) => grid.appendChild(el));
            }

            if (countEl) countEl.textContent = `${visible} model`;
            if (emptyEl) emptyEl.classList.toggle('hidden', visible > 0);
        };

        warnaPills.forEach((pill) => {
            pill.addEventListener('click', () => {
                activeWarna = pill.dataset.warnaFilter || 'semua';
                warnaPills.forEach((p) => {
                    const isActive = p === pill;
                    p.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                    p.classList.toggle('bg-ink-black', isActive);
                    p.classList.toggle('text-pure-white', isActive);
                    p.classList.toggle('font-medium', isActive);
                    p.classList.toggle('surface-pill', !isActive);
                    p.classList.toggle('text-ink-black', !isActive);
                });
                applyFilterAndSort();
            });
        });

        searchInput?.addEventListener('input', applyFilterAndSort);
        sortSelect?.addEventListener('change', applyFilterAndSort);
        searchForm?.addEventListener('submit', (e) => {
            e.preventDefault();
            applyFilterAndSort();
            grid?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });

        resetBtn?.addEventListener('click', () => {
            if (searchInput) searchInput.value = '';
            if (sortSelect) sortSelect.value = 'nama-asc';
            activeWarna = 'semua';
            warnaPills.forEach((p, idx) => {
                const isActive = idx === 0;
                p.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                p.classList.toggle('bg-ink-black', isActive);
                p.classList.toggle('text-pure-white', isActive);
                p.classList.toggle('font-medium', isActive);
                p.classList.toggle('surface-pill', !isActive);
                p.classList.toggle('text-ink-black', !isActive);
            });
            applyFilterAndSort();
        });

        // Quick View Modal
        const modalVisual = document.getElementById('modal-model-visual');
        const modalNama = document.getElementById('modal-model-nama');
        const modalHarga = document.getElementById('modal-model-harga');
        const modalDeskripsi = document.getElementById('modal-model-deskripsi');
        const modalWarna = document.getElementById('modal-model-warna');
        const modalEditLink = document.getElementById('modal-edit-link');

        const closeModal = () => {
            modal?.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        };

        const openModal = (id) => {
            const item = modelsData[id];
            if (!item || !modal) return;

            modalNama.textContent = item.nama;
            modalHarga.textContent = item.harga;
            modalDeskripsi.textContent = item.deskripsi;
            if (modalEditLink) modalEditLink.setAttribute('href', item.editUrl);

            modalVisual.style.backgroundColor = item.bg;
            modalVisual.innerHTML = '';

            if (item.foto) {
                const img = document.createElement('img');
                img.src = item.foto;
                img.alt = item.nama;
                img.className = 'w-full h-full object-cover';
                modalVisual.appendChild(img);
            } else {
                const outer = document.createElement('div');
                outer.className = 'w-[66%] h-[76%] rounded-[6px] p-3.5 shadow-card flex items-center justify-center';
                outer.style.backgroundColor = item.frame;
                outer.innerHTML = '<div class="w-full h-full bg-pure-white rounded-[2px] p-4 flex items-center justify-center"><div class="w-full h-full bg-canvas-mist rounded-[1px]"></div></div>';
                modalVisual.appendChild(outer);
            }

            modalWarna.innerHTML = '';
            if (item.warna.length) {
                item.warna.forEach((w) => {
                    const chip = document.createElement('span');
                    chip.className = 'rounded-full bg-canvas-mist px-3 py-1 text-[12px] tracking-body-sm text-slate-ink inline-flex items-center gap-1.5';
                    const dot = document.createElement('span');
                    dot.className = 'w-2.5 h-2.5 rounded-full border border-ink-black/15 shrink-0';
                    dot.style.backgroundColor = w.hex;
                    const label = document.createElement('span');
                    label.textContent = w.nama;
                    chip.appendChild(dot);
                    chip.appendChild(label);
                    modalWarna.appendChild(chip);
                });
            } else {
                const fallback = document.createElement('span');
                fallback.className = 'text-[12px] text-muted-gray';
                fallback.textContent = 'Warna standar bengkel';
                modalWarna.appendChild(fallback);
            }

            modal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        };

        document.querySelectorAll('[data-open-detail]').forEach((btn) => {
            btn.addEventListener('click', () => openModal(btn.dataset.openDetail));
        });
        document.querySelectorAll('[data-close-modal]').forEach((btn) => {
            btn.addEventListener('click', closeModal);
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeModal();
        });
    });
</script>
@endpush
