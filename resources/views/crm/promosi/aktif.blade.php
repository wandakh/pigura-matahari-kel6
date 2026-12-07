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

<!-- Editorial Header Band -->
<section class="pt-4 pb-10 md:pt-6 md:pb-12">
    <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-6">
        <div>
            <span class="inline-flex items-center gap-2 surface-pill px-4 py-1.5 text-[12px] tracking-body-sm text-muted-gray">
                <span class="w-1.5 h-1.5 rounded-full bg-shop-violet"></span>
                <span>Penawaran Berlangsung Hari Ini</span>
                <span class="text-cool-stone">&middot;</span>
                <span class="text-ink-black font-medium">{{ $promosi->count() }} promo</span>
            </span>

            <h1 class="mt-5 text-[34px] sm:text-[44px] font-medium tracking-[-0.055em] leading-[1.06] text-ink-black">
                promosi aktif<span class="text-shop-violet">.</span>
            </h1>

            <p class="mt-3 text-[16px] tracking-body-lg text-muted-gray max-w-[540px] leading-[1.45]">
                Daftar penawaran khusus dan potongan harga Pigura Matahari yang sedang berlaku hari ini.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            @if (\Illuminate\Support\Facades\Route::has('crm.katalog'))
                <a href="{{ route('crm.katalog') }}" class="surface-pill px-5 py-2.5 text-[14px] font-medium tracking-body text-ink-black hover:bg-canvas-mist transition">
                    Lihat Katalog
                </a>
            @endif
            @if ($peran === 'pemilik' && \Illuminate\Support\Facades\Route::has('crm.promosi.index'))
                <a href="{{ route('crm.promosi.index') }}" class="rounded-full bg-ink-black hover:bg-slate-ink text-pure-white px-5 py-2.5 text-[14px] font-medium tracking-body transition">
                    Kelola Promosi
                </a>
            @elseif ($peran === 'pelanggan' && \Illuminate\Support\Facades\Route::has('pesanan.saya.create'))
                <a href="{{ route('pesanan.saya.create') }}" class="btn-violet px-6 py-2.5 text-[14px] font-medium tracking-body transition">
                    Pesan Sekarang
                </a>
            @endif
        </div>
    </div>
</section>

@if ($promosi->isEmpty())
    <!-- Clean Empty State -->
    <section class="mt-4">
        <div class="surface-card p-12 sm:p-16 text-center max-w-[620px] mx-auto">
            <div class="w-14 h-14 rounded-[20px] bg-canvas-mist mx-auto flex items-center justify-center text-ink-black">
                <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41 13.42 20.58a2 2 0 0 1-2.83 0L3 13V4a1 1 0 0 1 1-1h9l7.59 7.59a2 2 0 0 1 0 2.82Z"/><circle cx="7.5" cy="7.5" r="1.25"/></svg>
            </div>
            <h2 class="mt-5 text-[20px] font-medium tracking-display text-ink-black">
                Belum ada promosi yang berlangsung hari ini
            </h2>
            <p class="mt-2 text-[14px] tracking-body text-muted-gray leading-[1.55]">
                Anda tetap dapat menjelajahi seluruh koleksi bingkai Pigura Matahari atau mengajukan pesanan custom kapan saja.
            </p>
            <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
                @if (\Illuminate\Support\Facades\Route::has('crm.katalog'))
                    <a href="{{ route('crm.katalog') }}" class="btn-violet px-6 py-3 text-[14px] font-medium tracking-body inline-flex items-center gap-2 transition">
                        <span>Jelajahi Katalog Pigura</span>
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                    </a>
                @endif
                @if ($peran === 'pemilik' && \Illuminate\Support\Facades\Route::has('crm.promosi.create'))
                    <a href="{{ route('crm.promosi.create') }}" class="surface-pill px-5 py-3 text-[14px] font-medium tracking-body text-ink-black hover:bg-canvas-mist transition">
                        Buat Promosi Baru
                    </a>
                @endif
            </div>
        </div>
    </section>
@else
    <!-- Featured Active Promo — Surface Level 3 Dark Card -->
    <section aria-label="Promosi utama">
        <article class="bg-ink-black text-pure-white rounded-[28px] shadow-card p-8 sm:p-12 relative overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <span class="inline-flex items-center gap-2 rounded-full bg-pure-white/12 px-4 py-1.5 text-[12px] tracking-body-sm text-pure-white/90">
                    <span class="w-1.5 h-1.5 rounded-full bg-shop-violet"></span>
                    <span>{{ $formatPeriode($promoUtama->mulai, $promoUtama->selesai) }}</span>
                </span>
                <span class="text-[12px] tracking-body-sm text-pure-white/50">
                    Penawaran Utama
                </span>
            </div>

            <h2 class="mt-6 text-[26px] sm:text-[34px] font-medium tracking-display leading-[1.12] max-w-[720px]">
                {{ $promoUtama->judul }}
            </h2>

            <p class="mt-4 text-[16px] tracking-body-lg text-pure-white/75 max-w-[660px] leading-[1.55] whitespace-pre-line">
                {{ $promoUtama->isi ?: 'Nikmati penawaran spesial ini untuk pemesanan bingkai pilihan di Pigura Matahari.' }}
            </p>

            <div class="mt-9 flex flex-wrap items-center gap-3">
                @if ($peran === 'pelanggan' && \Illuminate\Support\Facades\Route::has('pesanan.saya.create'))
                    <a href="{{ route('pesanan.saya.create') }}" class="btn-violet px-6 py-3 text-[14px] font-medium tracking-body inline-flex items-center gap-2 transition">
                        <span>Gunakan Saat Memesan</span>
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                    </a>
                @endif
                @if (\Illuminate\Support\Facades\Route::has('crm.katalog'))
                    <a href="{{ route('crm.katalog') }}" class="{{ $peran === 'pelanggan' ? 'rounded-full bg-pure-white/12 hover:bg-pure-white/20 text-pure-white' : 'btn-violet' }} px-6 py-3 text-[14px] font-medium tracking-body inline-flex items-center gap-2 transition">
                        <span>Pilih Model di Katalog</span>
                    </a>
                @endif
            </div>
        </article>
    </section>

    <!-- Remaining Active Promos Grid -->
    @if ($promoLainnya->isNotEmpty())
        <section class="mt-14 md:mt-16" aria-labelledby="heading-promo-lainnya">
            <div class="flex items-center gap-1.5 mb-6">
                <h2 id="heading-promo-lainnya" class="text-[20px] font-semibold tracking-display text-ink-black">
                    Penawaran Lainnya
                </h2>
                <svg class="w-4 h-4 text-ink-black mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m9 6 6 6-6 6"/></svg>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                @foreach ($promoLainnya as $item)
                    <article class="surface-card p-2 flex flex-col">
                        <div class="rounded-[20px] bg-canvas-mist px-6 py-4 flex items-center justify-between gap-3">
                            <span class="text-[12px] tracking-body-sm text-slate-ink font-medium">
                                {{ $formatPeriode($item->mulai, $item->selesai) }}
                            </span>
                            <span class="rounded-full bg-pure-white px-3 py-1 text-[11px] tracking-body-sm text-muted-gray shadow-pill">
                                Aktif
                            </span>
                        </div>

                        <div class="px-5 pt-5 pb-5 flex-1 flex flex-col">
                            <h3 class="text-[18px] font-medium tracking-display text-ink-black leading-[1.25]">
                                {{ $item->judul }}
                            </h3>
                            <p class="mt-2.5 text-[14px] tracking-body text-muted-gray leading-[1.55] whitespace-pre-line">
                                {{ $item->isi ?: 'Hubungi toko atau pilih model di katalog untuk menikmati penawaran ini.' }}
                            </p>

                            <div class="mt-auto pt-6 flex items-center gap-3">
                                @if ($peran === 'pelanggan' && \Illuminate\Support\Facades\Route::has('pesanan.saya.create'))
                                    <a href="{{ route('pesanan.saya.create') }}" class="rounded-full bg-ink-black hover:bg-slate-ink text-pure-white px-4 py-2 text-[12px] font-medium tracking-body-sm transition">
                                        Pesan Bingkai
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
