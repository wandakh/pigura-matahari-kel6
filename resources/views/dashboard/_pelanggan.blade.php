@php
    $rp = fn (float|int $n): string => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $pesananList = $dashboard['pesanan'];
    $tagihanMap = $dashboard['tagihanMap'];
    $ring = $dashboard['ringkasan'];
    $promosiAktif = $dashboard['promosiAktif'];

    $tahapPesanan = function (string $status): array {
        return match ($status) {
            'menunggu_konfirmasi' => ['step' => 1, 'label' => 'Menunggu Konfirmasi', 'variant' => 'warning', 'ket' => 'Toko sedang memeriksa pengajuan Anda.'],
            'menunggu_bahan'      => ['step' => 2, 'label' => 'Menunggu Bahan', 'variant' => 'warning', 'ket' => 'Pesanan diterima, menunggu ketersediaan bahan/stok.'],
            'diterima'            => ['step' => 2, 'label' => 'Diterima', 'variant' => 'accent', 'ket' => 'Pesanan disetujui dan siap masuk antrean pengerjaan.'],
            'dikerjakan'          => ['step' => 3, 'label' => 'Sedang Dikerjakan', 'variant' => 'accent', 'ket' => 'Bingkai Anda sedang dalam proses perakitan di bengkel.'],
            'selesai'             => ['step' => 4, 'label' => 'Selesai · Siap Diambil', 'variant' => 'accent', 'ket' => 'Bingkai sudah jadi dan siap diambil atau diantar.'],
            'diambil_diantar'     => ['step' => 5, 'label' => 'Barang Sudah Diterima', 'variant' => 'success', 'ket' => 'Barang sudah diterima pelanggan.'],
            'dibatalkan'          => ['step' => 0, 'label' => 'Dibatalkan', 'variant' => 'danger', 'ket' => 'Pesanan dibatalkan.'],
            default               => ['step' => 1, 'label' => ucfirst($status), 'variant' => 'neutral', 'ket' => ''],
        };
    };

    $langkahLabel = [1 => 'Diajukan', 2 => 'Diterima', 3 => 'Dikerjakan', 4 => 'Siap Diambil', 5 => 'Barang Diterima'];
    $jam = now()->hour;
    $sapaan = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 18 ? 'Selamat sore' : 'Selamat malam'));
    $tanggalHariIni = now()->locale('id')->translatedFormat('l, d M Y');
@endphp

<!-- Hero Brand Banner Pelanggan -->
<section class="mb-7">
    <div data-parallax-root class="pm-hero-banner bg-ink-black text-pure-white px-6 py-7 sm:px-8 sm:py-8">
        <div data-parallax-layer="44" class="pm-hero-orb -top-20 -right-12 w-72 h-72" aria-hidden="true"></div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-end lg:justify-between gap-6">
            <div class="min-w-0">
                <p class="text-[12px] font-semibold uppercase tracking-[0.07em] text-shop-violet">
                    Dashboard Pelanggan &middot; {{ $tanggalHariIni }}
                </p>

                <h1 class="mt-2 text-[28px] sm:text-[36px] font-semibold tracking-display leading-[1.12] text-pure-white">
                    Status Pesanan Anda<span class="text-shop-violet">.</span>
                </h1>

                <p class="mt-2.5 text-[14px] sm:text-[15px] tracking-body text-pure-white/75 max-w-[600px] leading-[1.5]">
                    {{ $sapaan }}, {{ $user->nama }} — pantau progres pengerjaan bingkai, cek status pembayaran, dan temukan penawaran aktif langsung dari sini.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a href="{{ route('crm.katalog') }}"
                   class="rounded-full border border-pure-white/20 bg-pure-white/10 hover:bg-pure-white/16 px-5 py-2.5 text-[14px] font-medium tracking-body text-pure-white transition active:scale-[0.985]">
                    Jelajahi Katalog
                </a>
                <x-ui.button href="{{ route('pesanan.saya.create') }}" variant="primary">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                    <span>Pesan Bingkai</span>
                </x-ui.button>
            </div>
        </div>
    </div>
</section>

<!-- Ringkasan Status Singkat (3 KPI Seimbang) -->
<section class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-8" aria-label="Ringkasan pesanan Anda">
    <x-ui.stat-card
        label="Sedang Diproses"
        :value="$ring['berjalan'] . ' pesanan'"
        meta="Menunggu konfirmasi, diterima, atau dikerjakan" />

    <x-ui.stat-card
        label="Siap Diambil / Diantar"
        :value="$ring['siap_diambil'] . ' pesanan'"
        :meta="$ring['selesai'] . ' pesanan barang sudah diterima'"
        :highlight="$ring['siap_diambil'] > 0" />

    <x-ui.stat-card
        variant="dark"
        label="Sisa Tagihan Aktif"
        :value="$rp($ring['sisa_tagihan'])"
        :meta="$ring['sisa_tagihan'] > 0 ? 'Selesaikan DP atau pelunasan via QRIS / Transfer' : 'Seluruh pesanan aktif Anda sudah lunas'"
        :highlight="$ring['sisa_tagihan'] > 0" />
</section>

<!-- Blok Utama: Pelacakan Progres Pesanan Langsung di Dashboard -->
<section class="mb-10" aria-labelledby="heading-lacak-pesanan">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <div class="flex items-center gap-2">
            <h2 id="heading-lacak-pesanan" class="text-[20px] font-semibold tracking-display text-ink-black">
                Progres Pesanan Anda
            </h2>
            <svg class="w-4 h-4 text-ink-black mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m9 6 6 6-6 6"/></svg>
        </div>
        <a href="{{ route('pesanan.saya.index') }}" class="text-[13px] font-medium tracking-body text-shop-violet hover:underline">
            Lihat semua riwayat pesanan
        </a>
    </div>

    @if ($pesananList->isEmpty())
        @if ($ring['selesai'] > 0)
            <x-ui.empty-state
                title="Tidak ada pesanan yang sedang berjalan"
                description="Semua pesanan Anda sudah diterima dan tersimpan rapi di riwayat Pesanan Saya.">
                <x-slot:action>
                    <x-ui.button href="{{ route('pesanan.saya.index') }}" variant="secondary">Lihat Riwayat Pesanan</x-ui.button>
                    <x-ui.button href="{{ route('pesanan.saya.create') }}" variant="primary">Pesan Bingkai Baru</x-ui.button>
                </x-slot:action>
            </x-ui.empty-state>
        @else
            <x-ui.empty-state
                title="Belum ada pesanan bingkai"
                description="Jelajahi katalog model pigura terlebih dahulu atau langsung ajukan pesanan bingkai standar maupun ukuran custom.">
                <x-slot:action>
                    <x-ui.button href="{{ route('crm.katalog') }}" variant="secondary">Lihat Katalog</x-ui.button>
                    <x-ui.button href="{{ route('pesanan.saya.create') }}" variant="primary">Buat Pesanan Pertama</x-ui.button>
                </x-slot:action>
            </x-ui.empty-state>
        @endif
    @else
        <div class="space-y-4">
            @foreach ($pesananList as $p)
                @php
                    $info = $tahapPesanan($p->status);
                    $tag = $tagihanMap->get($p->id);
                    $totalHarga = (float) ($tag->total_harga ?? 0);
                    $sisaTag = (float) ($tag->sisa_tagihan ?? 0);
                    $menungguVerif = $p->pembayaran->contains('status', 'menunggu_verifikasi');
                    $perluBayar = in_array($p->status, \App\Services\PesananService::STATUS_BISA_BAYAR, true)
                        && $sisaTag > 0
                        && ! $menungguVerif;
                    $ringkasItem = $p->detail
                        ->map(fn ($d) => ($d->modelPigura?->nama ?? 'Bingkai') . ' × ' . $d->jumlah)
                        ->take(2)
                        ->implode(', ');
                    if ($p->detail->count() > 2) {
                        $ringkasItem .= ' +' . ($p->detail->count() - 2) . ' lainnya';
                    }
                @endphp

                <article class="surface-card p-6 sm:p-7">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <span class="text-[17px] font-semibold tracking-display text-ink-black tabular-nums">{{ $p->no_nota }}</span>
                                <x-ui.badge :variant="$info['variant']">{{ $info['label'] }}</x-ui.badge>
                                @if ($menungguVerif)
                                    <x-ui.badge variant="outline">Bukti Diverifikasi Toko</x-ui.badge>
                                @elseif ($sisaTag <= 0 && $p->status !== 'dibatalkan' && $totalHarga > 0)
                                    <x-ui.badge variant="success">Lunas</x-ui.badge>
                                @endif
                            </div>

                            <p class="mt-2 text-[14px] tracking-body text-slate-ink">
                                {{ $ringkasItem ?: 'Pesanan bingkai ' . $p->jenis }}
                                <span class="text-muted-gray">&middot; {{ ucfirst($p->jenis) }} &middot; {{ \Illuminate\Support\Carbon::parse($p->tanggal_pesan)->locale('id')->translatedFormat('d M Y') }}</span>
                            </p>
                            <p class="mt-1 text-[13px] tracking-body-sm text-muted-gray">
                                {{ $info['ket'] }}
                                @if ($p->status === 'diambil_diantar' && $p->tgl_penyerahan)
                                    <span class="text-slate-ink"> · Diterima {{ \Illuminate\Support\Carbon::parse($p->tgl_penyerahan)->locale('id')->translatedFormat('d M Y, H:i') }}</span>
                                @elseif ($p->target_selesai && ! in_array($p->status, ['diambil_diantar', 'dibatalkan'], true))
                                    <span class="text-slate-ink"> · Target selesai {{ \Illuminate\Support\Carbon::parse($p->target_selesai)->locale('id')->translatedFormat('d M Y') }}</span>
                                @endif
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-3 shrink-0 lg:text-right">
                            <div class="mr-1">
                                <p class="text-[11px] tracking-body-sm text-muted-gray">
                                    {{ $sisaTag > 0 && $p->status !== 'dibatalkan' ? 'Sisa Tagihan' : 'Total Pesanan' }}
                                </p>
                                <p class="text-[17px] font-semibold tracking-display text-ink-black tabular-nums">
                                    {{ $rp($sisaTag > 0 && $p->status !== 'dibatalkan' ? $sisaTag : $totalHarga) }}
                                </p>
                            </div>

                            @if ($perluBayar)
                                <x-ui.button href="{{ route('pesanan.saya.show', $p) }}" variant="primary" size="sm">
                                    Bayar Sekarang
                                </x-ui.button>
                            @elseif ($p->status === 'selesai' && $sisaTag <= 0)
                                <x-ui.button href="{{ route('pesanan.saya.show', $p) }}" variant="primary" size="sm">
                                    Konfirmasi Diterima
                                </x-ui.button>
                            @else
                                <x-ui.button href="{{ route('pesanan.saya.show', $p) }}" variant="secondary" size="sm">
                                    Detail &amp; Lacak
                                </x-ui.button>
                            @endif
                        </div>
                    </div>

                    @if ($p->status !== 'dibatalkan')
                        <!-- Stepper Progres 5 Tahap (Diajukan -> Diterima -> Dikerjakan -> Siap Diambil -> Barang Diterima) -->
                        <div class="mt-5 pt-5 border-t border-faint-border">
                            <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 sm:gap-3">
                                @foreach ($langkahLabel as $no => $namaLangkah)
                                    @php
                                        $sudahLewat = $info['step'] > $no || $p->status === 'diambil_diantar';
                                        $sedangIni = $info['step'] === $no && $p->status !== 'diambil_diantar';
                                    @endphp
                                    <div>
                                        <div class="h-1.5 rounded-full overflow-hidden bg-faint-border">
                                            <div class="h-full rounded-full transition-all {{ $sudahLewat ? 'w-full bg-signal-success' : ($sedangIni ? 'w-full bg-shop-violet' : 'w-0') }}"></div>
                                        </div>
                                        <p class="mt-2 text-[11px] sm:text-[12px] tracking-body-sm {{ $sedangIni ? 'font-semibold text-ink-black' : ($sudahLewat ? 'font-medium text-signal-success' : 'text-muted-gray') }}">
                                            {{ $no }}. {{ $namaLangkah }}
                                        </p>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </article>
            @endforeach
        </div>
    @endif
</section>

<!-- Baris Bawah Seimbang: Promo Aktif & Pintasan Ringkas -->
<section class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <x-ui.card class="lg:col-span-7" padding="md">
        <x-slot:header>
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-[17px] font-semibold tracking-display text-ink-black">Promosi Berlangsung</h2>
                    <p class="mt-0.5 text-[12px] text-muted-gray">Penawaran aktif yang bisa Anda manfaatkan hari ini.</p>
                </div>
                <a href="{{ route('crm.promosi-aktif') }}" class="text-[12px] font-medium text-shop-violet hover:underline shrink-0">
                    Semua Promo
                </a>
            </div>
        </x-slot:header>

        @if ($promosiAktif->isEmpty())
            <p class="text-[14px] text-muted-gray py-2">Belum ada promosi khusus hari ini. Cek katalog untuk melihat harga terbaru.</p>
        @else
            <div class="space-y-3">
                @foreach ($promosiAktif as $promo)
                    <div class="rounded-[20px] bg-surface-alt border border-faint-border px-4 py-3.5">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[14px] font-semibold text-ink-black">{{ $promo->judul }}</p>
                            <x-ui.badge variant="accent">Aktif</x-ui.badge>
                        </div>
                        @if ($promo->isi)
                            <p class="mt-1 text-[13px] text-muted-gray line-clamp-2">{{ $promo->isi }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </x-ui.card>

    <x-ui.card class="lg:col-span-5" padding="md">
        <x-slot:header>
            <h2 class="text-[17px] font-semibold tracking-display text-ink-black">Menu Cepat</h2>
            <p class="mt-0.5 text-[12px] text-muted-gray">Akses layanan pelanggan lainnya.</p>
        </x-slot:header>

        <div class="space-y-2">
            <a href="{{ route('crm.katalog') }}" class="flex items-center justify-between rounded-[16px] bg-surface-alt border border-faint-border px-4 py-3 text-[14px] font-medium text-ink-black hover:bg-canvas-mist transition-colors">
                <span>Katalog Model &amp; Warna Pigura</span>
                <svg class="w-4 h-4 text-muted-gray" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m9 6 6 6-6 6"/></svg>
            </a>
            <a href="{{ route('pesanan.saya.index') }}" class="flex items-center justify-between rounded-[16px] bg-surface-alt border border-faint-border px-4 py-3 text-[14px] font-medium text-ink-black hover:bg-canvas-mist transition-colors">
                <span>Semua Riwayat Pesanan Saya</span>
                <svg class="w-4 h-4 text-muted-gray" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m9 6 6 6-6 6"/></svg>
            </a>
            <a href="{{ route('crm.profil.edit') }}" class="flex items-center justify-between rounded-[16px] bg-surface-alt border border-faint-border px-4 py-3 text-[14px] font-medium text-ink-black hover:bg-canvas-mist transition-colors">
                <span>Pengaturan Profil &amp; Kata Sandi</span>
                <svg class="w-4 h-4 text-muted-gray" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m9 6 6 6-6 6"/></svg>
            </a>
        </div>
    </x-ui.card>
</section>
