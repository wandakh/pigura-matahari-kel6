@php
    $rp = fn (float|int $n): string => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $antreanKonfirmasi = $dashboard['antreanKonfirmasi'];
    $antreanVerifikasi = $dashboard['antreanVerifikasi'];
    $stokMenipis = $dashboard['stokMenipis'];
    $perawatanJatuhTempo = $dashboard['perawatanJatuhTempo'];
    $totalAntreanKonfirmasi = $dashboard['countKonfirmasi'] + $dashboard['countMenungguBahan'];
    $jam = now()->hour;
    $sapaan = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 18 ? 'Selamat sore' : 'Selamat malam'));
    $tanggalHariIni = now()->locale('id')->translatedFormat('l, d M Y');
@endphp

<!-- Hero Brand Banner Karyawan -->
<section class="mb-7">
    <div data-parallax-root class="pm-hero-banner bg-ink-black text-pure-white px-6 py-7 sm:px-8 sm:py-8">
        <div data-parallax-layer="44" class="pm-hero-orb -top-20 -right-12 w-72 h-72" aria-hidden="true"></div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-end lg:justify-between gap-6">
            <div class="min-w-0">
                <p class="text-[12px] font-semibold uppercase tracking-[0.07em] text-shop-violet">
                    Dashboard Karyawan &middot; {{ $tanggalHariIni }}
                </p>

                <h1 class="mt-2 text-[28px] sm:text-[36px] font-semibold tracking-display leading-[1.12] text-pure-white">
                    Meja Kerja Harian<span class="text-shop-violet">.</span>
                </h1>

                <p class="mt-2.5 text-[14px] sm:text-[15px] tracking-body text-pure-white/75 max-w-[600px] leading-[1.5]">
                    {{ $sapaan }}, {{ $user->nama }} — fokus prioritas hari ini: konfirmasi pesanan masuk, verifikasi bukti bayar, pantau stok menipis, dan perawatan mesin.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a href="{{ route('stok.penyesuaian.create') }}"
                   class="rounded-full border border-pure-white/20 bg-pure-white/10 hover:bg-pure-white/16 px-5 py-2.5 text-[14px] font-medium tracking-body text-pure-white transition active:scale-[0.985]">
                    Penyesuaian Stok
                </a>
                <x-ui.button href="{{ route('pesanan.pesanan.create') }}" variant="primary">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                    <span>Catat Pesanan Toko</span>
                </x-ui.button>
            </div>
        </div>
    </div>
</section>

<!-- 4 Kartu KPI Operasional (Klik Langsung ke Antrean) -->
<section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8" aria-label="Ringkasan tugas harian">
    <a href="{{ route('pesanan.antrean.index') }}" class="block transition-transform duration-150 hover:-translate-y-0.5">
        <x-ui.stat-card
            variant="dark"
            label="Pesanan Masuk"
            :value="$totalAntreanKonfirmasi . ' antrean'"
            :meta="$dashboard['countKonfirmasi'] . ' baru · ' . $dashboard['countMenungguBahan'] . ' tunggu stok'"
            :highlight="$totalAntreanKonfirmasi > 0" />
    </a>

    <a href="{{ route('pesanan.verifikasi.index') }}" class="block transition-transform duration-150 hover:-translate-y-0.5">
        <x-ui.stat-card
            label="Verifikasi Pembayaran"
            :value="$dashboard['countVerifikasi'] . ' bukti'"
            meta="Transfer & QRIS perlu dicek mutasi"
            :highlight="$dashboard['countVerifikasi'] > 0" />
    </a>

    <a href="{{ route('stok.menipis') }}" class="block transition-transform duration-150 hover:-translate-y-0.5">
        <x-ui.stat-card
            label="Stok Menipis"
            :value="$stokMenipis->count() . ' item'"
            meta="Di bawah atau sama batas minimum"
            :highlight="$stokMenipis->isNotEmpty()" />
    </a>

    <a href="{{ route('pesanan.pesanan.index') }}" class="block transition-transform duration-150 hover:-translate-y-0.5">
        <x-ui.stat-card
            label="Produksi & Penyerahan"
            :value="$dashboard['countDikerjakan'] . ' dikerjakan'"
            :meta="$dashboard['countSiapDiserahkan'] . ' siap diserahkan · ' . $perawatanJatuhTempo->count() . ' perawatan'" />
    </a>
</section>

<!-- Grid Kerja Utama: Pesanan & Verifikasi (Kiri 7) + Stok Menipis & Perawatan (Kanan 5) -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <!-- Kolom Kiri: Pesanan Masuk & Verifikasi Pembayaran -->
    <div class="lg:col-span-7 space-y-6">
        <!-- 1. Pesanan Masuk / Antrean Konfirmasi -->
        <x-ui.card padding="md">
            <x-slot:header>
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Pesanan Masuk &amp; Konfirmasi</h2>
                        <p class="mt-0.5 text-[12px] text-muted-gray">Pengajuan daring yang menunggu dicek dan dikonfirmasi.</p>
                    </div>
                    <a href="{{ route('pesanan.antrean.index') }}" class="text-[12px] font-medium text-shop-violet hover:underline shrink-0">
                        Semua Antrean
                    </a>
                </div>
            </x-slot:header>

            @if ($antreanKonfirmasi->isEmpty())
                <div class="rounded-[20px] bg-surface-alt border border-faint-border px-5 py-6 text-center">
                    <p class="text-[14px] font-medium text-ink-black">Tidak ada antrean konfirmasi</p>
                    <p class="mt-1 text-[12px] text-muted-gray">Seluruh pengajuan pesanan daring sudah ditangani.</p>
                </div>
            @else
                <div class="space-y-3">
                    @foreach ($antreanKonfirmasi as $item)
                        @php
                            $stokKurangItem = $item->jenis === 'standar' && $item->detail
                                ->filter(fn ($d) => $d->piguraStandar !== null)
                                ->groupBy('pigura_standar_id')
                                ->contains(fn ($grp) => $grp->sum('jumlah') > $grp->first()->piguraStandar->stok);
                        @endphp
                        <div class="rounded-[20px] bg-surface-alt border border-faint-border px-4 py-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-[14px] font-semibold text-ink-black tabular-nums">{{ $item->no_nota }}</span>
                                    <x-ui.badge :variant="$item->status === 'menunggu_konfirmasi' ? 'warning' : 'outline'">
                                        {{ $item->status === 'menunggu_konfirmasi' ? 'Baru Masuk' : 'Menunggu Bahan' }}
                                    </x-ui.badge>
                                    @if ($stokKurangItem)
                                        <x-ui.badge variant="warning">Stok Kurang</x-ui.badge>
                                    @endif
                                </div>
                                <p class="mt-1 text-[13px] text-slate-ink truncate">
                                    {{ $item->pelanggan?->nama ?? '-' }}
                                    <span class="text-muted-gray">&middot; {{ ucfirst($item->jenis) }} &middot; {{ \Illuminate\Support\Carbon::parse($item->tanggal_pesan)->locale('id')->translatedFormat('d M Y') }}</span>
                                </p>
                            </div>
                            @if ($stokKurangItem)
                                <x-ui.button href="{{ route('pesanan.antrean.show', $item) }}" variant="secondary" size="sm" class="shrink-0">
                                    Periksa
                                </x-ui.button>
                            @else
                                <x-ui.button href="{{ route('pesanan.antrean.show', $item) }}" variant="primary" size="sm" class="shrink-0">
                                    Konfirmasi
                                </x-ui.button>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.card>

        <!-- 2. Verifikasi Pembayaran Masuk -->
        <x-ui.card padding="md">
            <x-slot:header>
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Verifikasi Pembayaran</h2>
                        <p class="mt-0.5 text-[12px] text-muted-gray">Cocokkan bukti transfer atau QRIS pelanggan dengan mutasi.</p>
                    </div>
                    <a href="{{ route('pesanan.verifikasi.index') }}" class="text-[12px] font-medium text-shop-violet hover:underline shrink-0">
                        Semua Bukti
                    </a>
                </div>
            </x-slot:header>

            @if ($antreanVerifikasi->isEmpty())
                <div class="rounded-[20px] bg-surface-alt border border-faint-border px-5 py-6 text-center">
                    <p class="text-[14px] font-medium text-ink-black">Tidak ada bukti menunggu verifikasi</p>
                    <p class="mt-1 text-[12px] text-muted-gray">Semua pembayaran masuk sudah diperiksa.</p>
                </div>
            @else
                <div class="space-y-3">
                    @foreach ($antreanVerifikasi as $b)
                        <div class="rounded-[20px] bg-surface-alt border border-faint-border px-4 py-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-[14px] font-semibold text-ink-black tabular-nums">{{ $rp((float) $b->nominal) }}</span>
                                    <x-ui.badge variant="accent">{{ strtoupper($b->metode) }} &middot; {{ strtoupper($b->jenis) }}</x-ui.badge>
                                </div>
                                <p class="mt-1 text-[13px] text-slate-ink truncate">
                                    {{ $b->pesanan?->no_nota ?? '-' }} &middot; {{ $b->pesanan?->pelanggan?->nama ?? '-' }}
                                </p>
                            </div>
                            <x-ui.button href="{{ route('pesanan.verifikasi.show', $b) }}" variant="dark" size="sm" class="shrink-0">
                                Periksa Bukti
                            </x-ui.button>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.card>
    </div>

    <!-- Kolom Kanan: Stok Menipis & Perawatan Jatuh Tempo -->
    <div class="lg:col-span-5 space-y-6">
        <!-- 3. Stok Menipis (Fokus Utama Operasional Karyawan) -->
        <x-ui.card padding="md">
            <x-slot:header>
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Stok Menipis</h2>
                        <p class="mt-0.5 text-[12px] text-muted-gray">Barang yang perlu segera restok atau opname.</p>
                    </div>
                    <a href="{{ route('stok.menipis') }}" class="text-[12px] font-medium text-shop-violet hover:underline shrink-0">
                        Lihat Semua
                    </a>
                </div>
            </x-slot:header>

            @if ($stokMenipis->isEmpty())
                <div class="rounded-[20px] bg-surface-alt border border-faint-border px-5 py-6 text-center">
                    <x-ui.badge variant="success">Stok Aman</x-ui.badge>
                    <p class="mt-2 text-[13px] text-muted-gray">Seluruh bahan baku dan pigura standar di atas batas minimum.</p>
                </div>
            @else
                <div class="space-y-2.5">
                    @foreach ($stokMenipis->take(6) as $st)
                        <div class="rounded-[18px] bg-surface-alt border border-faint-border px-4 py-3 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-[14px] font-medium text-ink-black truncate">{{ $st->barang }}</p>
                                <p class="text-[12px] text-muted-gray">
                                    {{ $st->jenis === 'bahan_baku' ? 'Bahan Baku' : 'Pigura Standar' }} &middot; Min. {{ $st->batas_minimum }}
                                </p>
                            </div>
                            <x-ui.badge :variant="(int) $st->stok === 0 ? 'danger' : 'warning'" class="tabular-nums shrink-0">
                                Sisa {{ $st->stok }}
                            </x-ui.badge>
                        </div>
                    @endforeach
                </div>

                <div class="mt-4 pt-4 border-t border-faint-border flex flex-wrap gap-2">
                    <x-ui.button href="{{ route('stok.penerimaan.index') }}" variant="secondary" size="sm" class="flex-1">
                        Penerimaan PO
                    </x-ui.button>
                    <x-ui.button href="{{ route('stok.penyesuaian.create') }}" variant="dark" size="sm" class="flex-1">
                        Sesuaikan Stok
                    </x-ui.button>
                </div>
            @endif
        </x-ui.card>

        <!-- 4. Perawatan Mesin Jatuh Tempo -->
        <x-ui.card padding="md">
            <x-slot:header>
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Perawatan Mesin</h2>
                        <p class="mt-0.5 text-[12px] text-muted-gray">Tugas perawatan berkala yang jatuh tempo.</p>
                    </div>
                    <a href="{{ route('keuangan.perawatan.index') }}" class="text-[12px] font-medium text-shop-violet hover:underline shrink-0">
                        Detail
                    </a>
                </div>
            </x-slot:header>

            @if ($perawatanJatuhTempo->isEmpty())
                <div class="rounded-[20px] bg-surface-alt border border-faint-border px-5 py-5 text-center">
                    <p class="text-[13px] text-muted-gray">Tidak ada perawatan mesin yang jatuh tempo hari ini.</p>
                </div>
            @else
                <div class="space-y-2.5">
                    @foreach ($perawatanJatuhTempo as $jw)
                        <div class="rounded-[18px] bg-surface-alt border border-faint-border px-4 py-3 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-[14px] font-medium text-ink-black truncate">{{ $jw->tugas }}</p>
                                <p class="text-[12px] text-muted-gray">
                                    Jadwal {{ \Illuminate\Support\Carbon::parse($jw->tanggal_berikutnya)->locale('id')->translatedFormat('d M Y') }}
                                </p>
                            </div>
                            <x-ui.button href="{{ route('keuangan.perawatan.create', $jw->id) }}" variant="secondary" size="sm" class="shrink-0">
                                Konfirmasi
                            </x-ui.button>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.card>
    </div>
</div>
