@php
    $rp = fn (float|int $n): string => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $omzet7 = $dashboard['omzet7'];
    $totalOmzet7 = $dashboard['totalOmzet7'];
    $totalOmzet30 = $dashboard['totalOmzet30'];
    $pemasukanPerMetode30 = $dashboard['pemasukanPerMetode30'];
    $metodeHariIni = $dashboard['metodeHariIni'];
    $ringkasan = $dashboard['ringkasan'];
    $peringatan = $dashboard['peringatan'];
    $maxOmzet7 = max(1, (float) ($omzet7->max('omzet') ?? 0));
    $labelMetode = ['tunai' => 'Tunai', 'transfer' => 'Transfer Bank', 'qris' => 'QRIS'];
@endphp

<!-- Header Eksekutif Pemilik -->
<section class="pt-2 pb-8 md:pt-4 md:pb-10">
    <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-6">
        <div class="min-w-0">
            <span class="inline-flex items-center gap-2 surface-pill px-4 py-1.5 text-[12px] tracking-body-sm text-muted-gray">
                <span class="w-1.5 h-1.5 rounded-full bg-shop-violet"></span>
                <span>Halo, {{ $user->nama }}</span>
                <span class="text-cool-stone">&middot;</span>
                <span class="text-ink-black font-medium">Pemilik</span>
            </span>

            <h1 class="mt-4 text-[32px] sm:text-[40px] font-medium tracking-display leading-[1.08] text-ink-black">
                ringkasan bisnis<span class="text-shop-violet">.</span>
            </h1>

            <p class="mt-2.5 text-[15px] sm:text-[16px] tracking-body-lg text-muted-gray max-w-[600px] leading-[1.45]">
                Fokus pada performa omzet terverifikasi, rekapan arus kas harian, mingguan, dan bulanan Pigura Matahari.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <x-ui.button href="{{ route('keuangan.dashboard') }}" variant="secondary">
                Analisis Lengkap
            </x-ui.button>
            <x-ui.button href="{{ route('keuangan.laporan') }}" variant="primary">
                Laporan Keuangan
            </x-ui.button>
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

<!-- Baris Analitik: Tren Omzet 7 Hari + Metode Pembayaran 30 Hari -->
<section class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-7">
    <x-ui.card class="lg:col-span-7" padding="md">
        <x-slot:header>
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Tren Omzet 7 Hari Terakhir</h2>
                    <p class="mt-0.5 text-[12px] text-muted-gray">Akumulasi pembayaran terverifikasi per tanggal.</p>
                </div>
                <span class="text-[15px] font-semibold text-shop-violet tabular-nums">{{ $rp($totalOmzet7) }}</span>
            </div>
        </x-slot:header>

        @if ($omzet7->isEmpty())
            <p class="text-[14px] text-muted-gray py-6 text-center">Belum ada pemasukan terverifikasi dalam 7 hari terakhir.</p>
        @else
            <div class="space-y-3.5">
                @foreach ($omzet7 as $baris)
                    @php $persen = min(100, max(5, round(((float) $baris->omzet / $maxOmzet7) * 100))); @endphp
                    <div>
                        <div class="flex items-center justify-between text-[13px] mb-1.5">
                            <span class="text-slate-ink">{{ \Illuminate\Support\Carbon::parse($baris->tanggal)->locale('id')->translatedFormat('d M Y') }}</span>
                            <span class="font-medium text-ink-black tabular-nums">{{ $rp((float) $baris->omzet) }}</span>
                        </div>
                        <div class="h-2 rounded-full bg-canvas-mist overflow-hidden">
                            <div class="h-full rounded-full bg-shop-violet" style="width: {{ $persen }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-ui.card>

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
