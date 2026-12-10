@php
    $rp = fn (float|int $n): string => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $antreanKonfirmasi = $dashboard['antreanKonfirmasi'];
    $antreanVerifikasi = $dashboard['antreanVerifikasi'];
    $stokMenipis = $dashboard['stokMenipis'];
    $perawatanJatuhTempo = $dashboard['perawatanJatuhTempo'];
    $totalAntreanKonfirmasi = $dashboard['countKonfirmasi'] + $dashboard['countMenungguBahan'];
@endphp

<!-- Header Operasional Karyawan -->
<section class="pt-2 pb-8 md:pt-4 md:pb-10">
    <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-6">
        <div class="min-w-0">
            <span class="inline-flex items-center gap-2 surface-pill px-4 py-1.5 text-[12px] tracking-body-sm text-muted-gray">
                <span class="w-1.5 h-1.5 rounded-full bg-shop-violet"></span>
                <span>Halo, {{ $user->nama }}</span>
                <span class="text-cool-stone">&middot;</span>
                <span class="text-ink-black font-medium">Karyawan Operasional</span>
            </span>

            <h1 class="mt-4 text-[32px] sm:text-[40px] font-medium tracking-display leading-[1.08] text-ink-black">
                meja kerja harian<span class="text-shop-violet">.</span>
            </h1>

            <p class="mt-2.5 text-[15px] sm:text-[16px] tracking-body-lg text-muted-gray max-w-[600px] leading-[1.45]">
                Prioritas kerja hari ini — konfirmasi pesanan masuk, verifikasi bukti bayar, pantau stok menipis, dan perawatan mesin.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <x-ui.button href="{{ route('stok.penyesuaian.create') }}" variant="secondary">
                Penyesuaian Stok
            </x-ui.button>
            <x-ui.button href="{{ route('pesanan.pesanan.create') }}" variant="primary">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                <span>Catat Pesanan Toko</span>
            </x-ui.button>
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
            label="Produksi &amp; Penyerahan"
            :value="$dashboard['countDikerjakan'] . ' dikerjakan'"
            :meta="$dashboard['countSiapDiserahkan'] . ' siap diserahkan · ' . $perawatanJatuhTempo->count() . ' perawatan'" />
    </a>
</section>

<!-- Grid Kerja Utama: Pesanan & Verifikasi (Kiri 7) + Stok Menipis & Perawatan (Kanan 5) -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start mb-8">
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
                        <div class="rounded-[20px] bg-surface-alt border border-faint-border px-4 py-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-[14px] font-semibold text-ink-black tabular-nums">{{ $item->no_nota }}</span>
                                    <x-ui.badge :variant="$item->status === 'menunggu_konfirmasi' ? 'warning' : 'outline'">
                                        {{ $item->status === 'menunggu_konfirmasi' ? 'Baru Masuk' : 'Menunggu Bahan' }}
                                    </x-ui.badge>
                                </div>
                                <p class="mt-1 text-[13px] text-slate-ink truncate">
                                    {{ $item->pelanggan?->nama ?? '-' }}
                                    <span class="text-muted-gray">&middot; {{ ucfirst($item->jenis) }} &middot; {{ \Illuminate\Support\Carbon::parse($item->tanggal_pesan)->locale('id')->translatedFormat('d M Y') }}</span>
                                </p>
                            </div>
                            <x-ui.button href="{{ route('pesanan.antrean.show', $item) }}" variant="primary" size="sm" class="shrink-0">
                                Konfirmasi
                            </x-ui.button>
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

<!-- Pintasan Operasional Ringkas (Menu Kecil di Bawah) -->
<section class="surface-card px-6 py-5" aria-label="Pintasan menu karyawan">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <p class="text-[13px] font-medium text-muted-gray shrink-0">Menu Lainnya</p>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('pesanan.pesanan.index') }}" class="surface-pill px-4 py-1.5 text-[13px] text-ink-black hover:bg-canvas-mist transition">Daftar Pesanan</a>
            <a href="{{ route('stok.pigura-standar.index') }}" class="surface-pill px-4 py-1.5 text-[13px] text-ink-black hover:bg-canvas-mist transition">Stok Pigura</a>
            <a href="{{ route('stok.bahan-baku.index') }}" class="surface-pill px-4 py-1.5 text-[13px] text-ink-black hover:bg-canvas-mist transition">Bahan Baku</a>
            <a href="{{ route('stok.penerimaan.index') }}" class="surface-pill px-4 py-1.5 text-[13px] text-ink-black hover:bg-canvas-mist transition">Penerimaan Barang</a>
            <a href="{{ route('crm.pelanggan.index') }}" class="surface-pill px-4 py-1.5 text-[13px] text-ink-black hover:bg-canvas-mist transition">Pelanggan</a>
            <a href="{{ route('crm.katalog') }}" class="surface-pill px-4 py-1.5 text-[13px] text-ink-black hover:bg-canvas-mist transition">Katalog</a>
        </div>
    </div>
</section>
