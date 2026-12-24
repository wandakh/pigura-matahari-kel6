@php
    $rp = fn (float|int $n): string => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $omzet7 = $dashboard['omzet7'];
    $omzet30 = $dashboard['omzet30'];
    $totalOmzet7 = $dashboard['totalOmzet7'];
    $totalOmzet30 = $dashboard['totalOmzet30'];
    $pemasukanPerMetode30 = $dashboard['pemasukanPerMetode30'];
    $metodeHariIni = $dashboard['metodeHariIni'];
    $ringkasan = $dashboard['ringkasan'];
    $peringatan = $dashboard['peringatan'];
    $labelMetode = ['tunai' => 'Tunai', 'transfer' => 'Transfer Bank', 'qris' => 'QRIS'];
    $jam = now()->hour;
    $sapaan = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 18 ? 'Selamat sore' : 'Selamat malam'));
    $tanggalHariIni = now()->locale('id')->translatedFormat('l, d M Y');
@endphp

<!-- Hero Brand Banner Pemilik (Deep Navy + Architectural Gold Corner Frame + Micro-Parallax) -->
<section class="mb-7">
    <div data-parallax-root class="pm-hero-banner bg-ink-black text-pure-white px-6 py-7 sm:px-8 sm:py-8">
        <!-- Ambient Sun-Gold Orb (Micro-Parallax Layer) -->
        <div data-parallax-layer="44" class="pm-hero-orb -top-20 -right-12 w-72 h-72" aria-hidden="true"></div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-end lg:justify-between gap-6">
            <div class="min-w-0">
                <p class="text-[12px] font-semibold uppercase tracking-[0.07em] text-shop-violet">
                    Dashboard Pemilik &middot; {{ $tanggalHariIni }}
                </p>

                <h1 class="mt-2 text-[28px] sm:text-[36px] font-semibold tracking-display leading-[1.12] text-pure-white">
                    Ringkasan Bisnis<span class="text-shop-violet">.</span>
                </h1>

                <p class="mt-2.5 text-[14px] sm:text-[15px] tracking-body text-pure-white/75 max-w-[600px] leading-[1.5]">
                    {{ $sapaan }}, {{ $user->nama }} — pantau performa omzet terverifikasi serta rekapan arus kas harian, mingguan, dan bulanan Pigura Matahari.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a href="{{ route('keuangan.dashboard') }}"
                   class="rounded-full border border-pure-white/20 bg-pure-white/10 hover:bg-pure-white/16 px-5 py-2.5 text-[14px] font-medium tracking-body text-pure-white transition active:scale-[0.985]">
                    Analisis Lengkap
                </a>
                <x-ui.button href="{{ route('keuangan.laporan') }}" variant="primary">
                    Laporan Keuangan
                </x-ui.button>
            </div>
        </div>
    </div>
</section>

<!-- 4 Kartu KPI Keuangan Utama (Stripe Fintech Precision + Shop 28px Radii) -->
<section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-7" aria-label="Metrik keuangan utama">
    <x-ui.stat-card
        variant="dark"
        label="Omzet 30 Hari Terakhir"
        :value="$rp($totalOmzet30)"
        :meta="'7 hari: ' . $rp($totalOmzet7) . ' · Pembayaran terverifikasi'"
        highlight />

    <x-ui.stat-card
        label="Omzet Hari Ini"
        :value="$rp($ringkasan['harian']['pemasukan'])"
        :meta="'Pengeluaran hari ini: ' . $rp($ringkasan['harian']['pengeluaran'])" />

    <x-ui.stat-card
        label="Pengeluaran Bulan Ini"
        :value="$rp($dashboard['pengeluaranBulanIni'])"
        :meta="'Selisih bersih: ' . $rp($ringkasan['bulanan']['selisih'])" />

    <x-ui.stat-card
        label="Sisa Tagihan Berjalan"
        :value="$rp($dashboard['sisaTagihanTotal'])"
        :meta="$dashboard['jumlahBelumLunas'] . ' pesanan belum lunas'" />
</section>

<!-- Blok Utama: Rekapan Harian, Mingguan, dan Bulanan -->
<section class="mb-7" aria-labelledby="heading-rekapan">
    <x-ui.card padding="md">
        <x-slot:header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 id="heading-rekapan" class="text-[18px] font-semibold tracking-display text-ink-black">
                        Rekapan Harian, Mingguan &amp; Bulanan
                    </h2>
                    <p class="mt-0.5 text-[13px] tracking-body-sm text-muted-gray">
                        Perbandingan pemasukan terverifikasi, pengeluaran, dan selisih bersih di tiga periode utama.
                    </p>
                </div>
                <x-ui.button href="{{ route('keuangan.laporan') }}" variant="secondary" size="sm">
                    Buka Laporan Rinci
                </x-ui.button>
            </div>
        </x-slot:header>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @foreach ([
                ['judul' => 'Rekapan Harian', 'data' => $ringkasan['harian']],
                ['judul' => 'Rekapan Mingguan', 'data' => $ringkasan['mingguan']],
                ['judul' => 'Rekapan Bulanan', 'data' => $ringkasan['bulanan']],
            ] as $blok)
                @php $positif = $blok['data']['selisih'] >= 0; @endphp
                <div class="rounded-[20px] bg-surface-alt border border-faint-border p-5 flex flex-col justify-between gap-4">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-[14px] font-semibold tracking-body text-ink-black">{{ $blok['judul'] }}</p>
                        <span class="rounded-full bg-pure-white border border-faint-border px-2.5 py-0.5 text-[11px] text-muted-gray">
                            {{ $blok['data']['label'] }}
                        </span>
                    </div>

                    <dl class="space-y-2 text-[13px] tracking-body">
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-muted-gray">Pemasukan</dt>
                            <dd class="font-medium text-ink-black tabular-nums">{{ $rp($blok['data']['pemasukan']) }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-muted-gray">Pengeluaran</dt>
                            <dd class="font-medium text-slate-ink tabular-nums">{{ $rp($blok['data']['pengeluaran']) }}</dd>
                        </div>
                        <div class="pt-2.5 border-t border-faint-border flex items-center justify-between gap-2">
                            <dt class="font-medium text-ink-black">Selisih Bersih</dt>
                            <dd class="text-[15px] font-semibold tabular-nums {{ $positif ? 'text-signal-success' : 'text-signal-danger' }}">
                                {{ $rp($blok['data']['selisih']) }}
                            </dd>
                        </div>
                    </dl>
                </div>
            @endforeach
        </div>
    </x-ui.card>
</section>

<!-- Baris Analitik: Grafik Omzet Interaktif (7 & 30 Hari) + Metode Pembayaran -->
<section class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-7">
    <x-ui.omzet-chart class="lg:col-span-7" :omzet7="$omzet7" :omzet30="$omzet30" id="beranda-omzet-chart" />

    <x-ui.card class="lg:col-span-5" padding="md">
        <x-slot:header>
            <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Komposisi Metode Bayar</h2>
            <p class="mt-0.5 text-[12px] text-muted-gray">Pemasukan 30 hari terakhir &amp; hari ini per saluran.</p>
        </x-slot:header>

        <div class="space-y-3">
            @foreach ($labelMetode as $kode => $nama)
                @php
                    $val30 = (float) ($pemasukanPerMetode30[$kode] ?? 0);
                    $valHari = (float) ($metodeHariIni[$kode] ?? 0);
                    $p = $totalOmzet30 > 0 ? round(($val30 / $totalOmzet30) * 100) : 0;
                @endphp
                <div class="rounded-[18px] bg-surface-alt border border-faint-border px-4 py-3.5">
                    <div class="flex items-center justify-between text-[14px]">
                        <span class="font-medium text-ink-black">{{ $nama }}</span>
                        <span class="font-semibold text-ink-black tabular-nums">{{ $rp($val30) }}</span>
                    </div>
                    <div class="mt-1 flex items-center justify-between text-[12px] text-muted-gray tabular-nums">
                        <span>Hari ini: {{ $rp($valHari) }}</span>
                        <span>{{ $p }}%</span>
                    </div>
                </div>
            @endforeach
        </div>
    </x-ui.card>
</section>

<!-- Strip Menu Kecil: Pantauan Operasional (Stok Menipis, Antrean, Perawatan) & Pintasan Manajemen -->
<section class="surface-card p-6 space-y-5" aria-label="Pantauan operasional ringkas dan pintasan manajemen">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
        <div>
            <h2 class="text-[15px] font-semibold tracking-display text-ink-black">Pantauan Operasional (Menu Ringkas)</h2>
            <p class="text-[12px] text-muted-gray">Dikelola tim operasional — klik untuk meninjau detail bila diperlukan.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('stok.menipis') }}" class="surface-pill px-3.5 py-1.5 text-[13px] text-ink-black hover:bg-canvas-mist inline-flex items-center gap-2 transition">
                <span>Stok Menipis</span>
                <span class="rounded-full px-2 py-0.5 text-[11px] font-medium tabular-nums {{ $peringatan['stok_menipis'] > 0 ? 'bg-signal-danger/10 text-signal-danger' : 'bg-canvas-mist text-muted-gray' }}">
                    {{ $peringatan['stok_menipis'] }}
                </span>
            </a>

            <a href="{{ route('pesanan.antrean.index') }}" class="surface-pill px-3.5 py-1.5 text-[13px] text-ink-black hover:bg-canvas-mist inline-flex items-center gap-2 transition">
                <span>Antrean Konfirmasi</span>
                <span class="rounded-full px-2 py-0.5 text-[11px] font-medium tabular-nums {{ $peringatan['menunggu_konfirmasi'] > 0 ? 'bg-signal-warning/10 text-signal-warning' : 'bg-canvas-mist text-muted-gray' }}">
                    {{ $peringatan['menunggu_konfirmasi'] }}
                </span>
            </a>

            <a href="{{ route('pesanan.verifikasi.index') }}" class="surface-pill px-3.5 py-1.5 text-[13px] text-ink-black hover:bg-canvas-mist inline-flex items-center gap-2 transition">
                <span>Verifikasi Bayar</span>
                <span class="rounded-full px-2 py-0.5 text-[11px] font-medium tabular-nums {{ $peringatan['menunggu_verifikasi'] > 0 ? 'bg-shop-violet/10 text-shop-violet' : 'bg-canvas-mist text-muted-gray' }}">
                    {{ $peringatan['menunggu_verifikasi'] }}
                </span>
            </a>

            <a href="{{ route('keuangan.perawatan.index') }}" class="surface-pill px-3.5 py-1.5 text-[13px] text-ink-black hover:bg-canvas-mist inline-flex items-center gap-2 transition">
                <span>Perawatan</span>
                <span class="rounded-full px-2 py-0.5 text-[11px] font-medium tabular-nums {{ $peringatan['perawatan'] > 0 ? 'bg-signal-warning/10 text-signal-warning' : 'bg-canvas-mist text-muted-gray' }}">
                    {{ $peringatan['perawatan'] }}
                </span>
            </a>
        </div>
    </div>

    <div class="pt-4 border-t border-faint-border flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <p class="text-[12px] font-medium text-muted-gray shrink-0">Kelola Master &amp; Pengadaan</p>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('keuangan.pengeluaran.index') }}" class="rounded-full bg-surface-alt border border-faint-border px-3.5 py-1.5 text-[12px] text-slate-ink hover:text-ink-black hover:bg-canvas-mist transition">Pengeluaran</a>
            <a href="{{ route('stok.purchase-order.index') }}" class="rounded-full bg-surface-alt border border-faint-border px-3.5 py-1.5 text-[12px] text-slate-ink hover:text-ink-black hover:bg-canvas-mist transition">Purchase Order</a>
            <a href="{{ route('pesanan.akun-pembayaran.index') }}" class="rounded-full bg-surface-alt border border-faint-border px-3.5 py-1.5 text-[12px] text-slate-ink hover:text-ink-black hover:bg-canvas-mist transition">Akun Pembayaran</a>
            <a href="{{ route('crm.model-pigura.index') }}" class="rounded-full bg-surface-alt border border-faint-border px-3.5 py-1.5 text-[12px] text-slate-ink hover:text-ink-black hover:bg-canvas-mist transition">Model Pigura</a>
            <a href="{{ route('crm.promosi.index') }}" class="rounded-full bg-surface-alt border border-faint-border px-3.5 py-1.5 text-[12px] text-slate-ink hover:text-ink-black hover:bg-canvas-mist transition">Promosi</a>
            <a href="{{ route('crm.akun-karyawan.index') }}" class="rounded-full bg-surface-alt border border-faint-border px-3.5 py-1.5 text-[12px] text-slate-ink hover:text-ink-black hover:bg-canvas-mist transition">Akun Karyawan</a>
        </div>
    </div>
</section>
