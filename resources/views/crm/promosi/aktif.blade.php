@extends('layouts.app')

@section('title', 'Promosi Aktif — Pigura Matahari')

@section('content')
@php
    $peran = auth()->user()?->role ?? 'pelanggan';

    $formatPeriode = function ($mulai, $selesai): string {
        if (! $mulai && ! $selesai) {
            return 'Berlaku tanpa batas waktu';
        }

        $fmt = fn ($tgl) => \Carbon\Carbon::parse($tgl)->locale('id')->translatedFormat('d M Y');

        if ($mulai && $selesai) {
            return $fmt($mulai) . ' – ' . $fmt($selesai);
        }

        if ($mulai) {
            return 'Mulai ' . $fmt($mulai);
        }

        return 'Berlaku hingga ' . $fmt($selesai);
    };

    $promoUtama = $promosi->first();
    $promoLainnya = $promosi->slice(1)->values();
@endphp

    <x-ui.page-header
        eyebrow="Penawaran Berlangsung Hari Ini · {{ $promosi->count() }} promo"
        title="promosi aktif"
        subtitle="Daftar penawaran khusus dan potongan harga Pigura Matahari yang sedang berlaku hari ini.">
        <x-slot:actions>
            @if (\Illuminate\Support\Facades\Route::has('crm.katalog'))
                <x-ui.button href="{{ route('crm.katalog') }}" variant="secondary">
                    Lihat Katalog
                </x-ui.button>
            @endif
            @if ($peran === 'pemilik' && \Illuminate\Support\Facades\Route::has('crm.promosi.index'))
                <x-ui.button href="{{ route('crm.promosi.index') }}" variant="dark">
                    Kelola Promosi
                </x-ui.button>
            @elseif ($peran === 'pelanggan' && \Illuminate\Support\Facades\Route::has('pesanan.saya.create'))
                <x-ui.button href="{{ route('pesanan.saya.create') }}" variant="primary">
                    Pesan Sekarang
                </x-ui.button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

@if ($promosi->isEmpty())
    <x-ui.empty-state
        class="mt-4"
        title="Belum ada promosi yang berlangsung hari ini"
        description="Anda tetap dapat menjelajahi seluruh koleksi bingkai Pigura Matahari atau mengajukan pesanan custom kapan saja.">
        <x-slot:icon>
            <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41 13.42 20.58a2 2 0 0 1-2.83 0L3 13V4a1 1 0 0 1 1-1h9l7.59 7.59a2 2 0 0 1 0 2.82Z"/><circle cx="7.5" cy="7.5" r="1.25"/></svg>
        </x-slot:icon>
        <x-slot:action>
            @if (\Illuminate\Support\Facades\Route::has('crm.katalog'))
                <x-ui.button href="{{ route('crm.katalog') }}" variant="primary">
                    <span>Jelajahi Katalog Pigura</span>
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                </x-ui.button>
            @endif
            @if ($peran === 'pemilik' && \Illuminate\Support\Facades\Route::has('crm.promosi.create'))
                <x-ui.button href="{{ route('crm.promosi.create') }}" variant="secondary">
                    Buat Promosi Baru
                </x-ui.button>
            @endif
        </x-slot:action>
    </x-ui.empty-state>
@else
    <!-- Featured Active Promo — Showstopping Sunburst + Gold Voucher Stage -->
    @php
        $nilaiUtama = (float) $promoUtama->nilai_potongan;
        $angkaBesar = $nilaiUtama > 0
            ? ($promoUtama->jenis_potongan === 'persen'
                ? rtrim(rtrim(number_format($nilaiUtama, 2, ',', '.'), '0'), ',') . '%'
                : 'Rp ' . number_format($nilaiUtama, 0, ',', '.'))
            : 'SPESIAL';
        $subAngka = $nilaiUtama > 0
            ? ($promoUtama->jenis_potongan === 'persen' ? 'DISKON LANGSUNG' : 'POTONGAN / PCS')
            : 'PENAWARAN TOKO';
        $sisaHari = $promoUtama->selesai
            ? (int) today()->diffInDays(\Carbon\Carbon::parse($promoUtama->selesai), false)
            : null;
    @endphp
    <section aria-label="Promosi utama">
        <article data-parallax-root class="pm-promo-stage bg-ink-black text-pure-white p-7 sm:p-10 lg:p-12">
            <!-- Ambient Sunburst & Golden Orbs (Micro-Parallax Layers) -->
            <div data-parallax-layer="46" class="pm-hero-orb -top-24 right-4 w-96 h-96" aria-hidden="true"></div>
            <div data-parallax-layer="-26" class="pm-hero-orb -bottom-24 -left-12 w-72 h-72 opacity-60" aria-hidden="true"></div>
            <svg data-parallax-layer="-16" class="pointer-events-none absolute -right-16 -top-16 w-[420px] h-[420px] text-brand-gold-bright/12" viewBox="0 0 200 200" fill="none" aria-hidden="true">
                <circle cx="100" cy="100" r="46" stroke="currentColor" stroke-width="1.2" stroke-dasharray="4 4"/>
                <circle cx="100" cy="100" r="74" stroke="currentColor" stroke-width="1" stroke-dasharray="3 6"/>
                <g stroke="currentColor" stroke-width="1.4" stroke-linecap="round">
                    <path d="M100 6v24M100 170v24M6 100h24M170 100h24M33 33l17 17M150 150l17 17M167 33l-17 17M50 150l-17 17"/>
                </g>
            </svg>

            <div class="relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">
                <!-- Kolom Kiri: Headline Meriah, Periode, & Tombol Klaim -->
                <div class="lg:col-span-7">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-2 rounded-full bg-brand-gold-bright/20 border border-brand-gold-bright/45 px-3.5 py-1 text-[11px] font-semibold uppercase tracking-[0.07em] text-brand-gold-bright">
                            <span class="w-2 h-2 rounded-full bg-brand-gold-bright pm-pulse-dot"></span>
                            Promo Berlangsung
                        </span>
                        @if ($sisaHari !== null && $sisaHari >= 0)
                            <span class="inline-flex items-center rounded-full bg-pure-white/12 px-3.5 py-1 text-[12px] font-medium tracking-body-sm text-pure-white/90">
                                {{ $sisaHari === 0 ? 'Berakhir Hari Ini!' : 'Sisa ' . $sisaHari . ' hari lagi' }}
                            </span>
                        @endif
                        <span class="inline-flex items-center rounded-full bg-pure-white/10 px-3.5 py-1 text-[12px] tracking-body-sm text-pure-white/75">
                            {{ $formatPeriode($promoUtama->mulai, $promoUtama->selesai) }}
                        </span>
                    </div>

                    <h2 class="mt-5 text-[30px] sm:text-[40px] font-semibold tracking-display leading-[1.08] text-pure-white">
                        {{ $promoUtama->judul }}
                    </h2>

                    <p class="mt-3 text-[13px] font-semibold uppercase tracking-[0.05em] text-brand-gold-bright">
                        Berlaku untuk: {{ $promoUtama->labelCakupan() }}
                    </p>

                    <p class="mt-3 text-[15px] sm:text-[16px] tracking-body-lg text-pure-white/80 max-w-[580px] leading-[1.55] whitespace-pre-line">
                        {{ $promoUtama->isi ?: 'Nikmati potongan harga spesial ini secara otomatis saat mengajukan pesanan bingkai di Pigura Matahari.' }}
                    </p>

                    <div class="mt-8 flex flex-wrap items-center gap-3">
                        @if ($peran === 'pelanggan' && \Illuminate\Support\Facades\Route::has('pesanan.saya.create'))
                            <a href="{{ route('pesanan.saya.create', ['promosi_id' => $promoUtama->id]) }}" class="btn-violet pm-btn-shimmer px-7 py-3.5 text-[15px] font-semibold tracking-body inline-flex items-center gap-2 transition">
                                <span>Klaim &amp; Gunakan Sekarang</span>
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                            </a>
                        @endif
                        @if (\Illuminate\Support\Facades\Route::has('crm.katalog'))
                            <a href="{{ route('crm.katalog') }}" class="{{ $peran === 'pelanggan' ? 'rounded-full border border-pure-white/20 bg-pure-white/10 hover:bg-pure-white/18 text-pure-white' : 'btn-violet pm-btn-shimmer' }} px-6 py-3.5 text-[14px] font-medium tracking-body inline-flex items-center gap-2 transition">
                                <span>Pilih Model di Katalog</span>
                            </a>
                        @endif
                    </div>
                </div>

                <!-- Kolom Kanan: Kartu Kupon Emas Raksasa Berkilau (Interactive Parallax) -->
                <div class="lg:col-span-5 flex justify-center lg:justify-end">
                    <div data-parallax-layer="20" class="w-full max-w-[340px]">
                        <div class="pm-gold-voucher pm-float-slow rounded-[24px] p-6 sm:p-7 text-center">
                            <div class="rounded-[18px] border border-dashed border-ink-black/30 px-5 py-6">
                                <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-ink-black/75">
                                    {{ $subAngka }}
                                </p>
                                <p class="mt-2 text-[38px] sm:text-[46px] font-semibold tracking-display leading-none text-ink-black tabular-nums">
                                    {{ $angkaBesar }}
                                </p>
                                @if ($promoUtama->modelPigura)
                                    <p class="mt-3 inline-flex items-center rounded-full bg-ink-black text-pure-white px-3.5 py-1 text-[11px] font-medium tracking-body-sm">
                                        Khusus {{ $promoUtama->modelPigura->nama }}
                                    </p>
                                @endif
                                <p class="mt-4 pt-3.5 border-t border-ink-black/15 text-[12px] font-medium text-ink-black/80">
                                    Potongan langsung terhitung otomatis saat memesan
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </article>
    </section>

    <!-- Remaining Active Promos Grid (Voucher Ticket Style) -->
    @if ($promoLainnya->isNotEmpty())
        <section class="mt-12 md:mt-14" aria-labelledby="heading-promo-lainnya">
            <div class="flex items-center gap-1.5 mb-6">
                <h2 id="heading-promo-lainnya" class="text-[20px] font-semibold tracking-display text-ink-black">
                    Penawaran Lainnya
                </h2>
                <svg class="w-4 h-4 text-ink-black mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m9 6 6 6-6 6"/></svg>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                @foreach ($promoLainnya as $item)
                    <article class="surface-card pm-hover-card p-2 flex flex-col border-shop-violet/25">
                        <div class="rounded-[20px] bg-ink-black surface-dark-brand px-6 py-4 flex flex-wrap items-center justify-between gap-2 text-pure-white">
                            <span class="inline-flex items-center rounded-full bg-brand-gold-bright text-ink-black font-semibold px-3.5 py-1 text-[12px] tracking-body-sm">
                                {{ $item->labelPotongan() }}
                            </span>
                            <span class="text-[12px] tracking-body-sm text-pure-white/75">
                                {{ $formatPeriode($item->mulai, $item->selesai) }}
                            </span>
                        </div>

                        <div class="px-5 pt-5 pb-5 flex-1 flex flex-col">
                            <p class="text-[12px] font-semibold uppercase tracking-[0.04em] text-shop-violet">{{ $item->labelCakupan() }}</p>
                            <h3 class="mt-1.5 text-[19px] font-semibold tracking-display text-ink-black leading-[1.25]">
                                {{ $item->judul }}
                            </h3>
                            <p class="mt-2 text-[14px] tracking-body text-muted-gray leading-[1.55] whitespace-pre-line">
                                {{ $item->isi ?: 'Hubungi toko atau pilih model di katalog untuk menikmati penawaran ini.' }}
                            </p>

                            <div class="mt-auto pt-6 flex items-center gap-3">
                                @if ($peran === 'pelanggan' && \Illuminate\Support\Facades\Route::has('pesanan.saya.create'))
                                    <a href="{{ route('pesanan.saya.create', ['promosi_id' => $item->id]) }}" class="rounded-full bg-ink-black hover:bg-slate-ink text-pure-white px-5 py-2.5 text-[13px] font-medium tracking-body-sm transition active:scale-[0.985]">
                                        Klaim &amp; Gunakan Promo
                                    </a>
                                @endif
                                @if (\Illuminate\Support\Facades\Route::has('crm.katalog'))
                                    <a href="{{ route('crm.katalog') }}" class="text-[13px] font-medium tracking-body text-ink-black hover:text-shop-violet inline-flex items-center gap-1 transition">
                                        <span>Lihat Katalog</span>
                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m9 6 6 6-6 6"/></svg>
                                    </a>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif
@endif
@endsection
