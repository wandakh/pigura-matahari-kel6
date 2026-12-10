@extends('layouts.app')

@section('title', 'Periksa Bukti Pembayaran — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Verifikasi Pembayaran · {{ strtoupper($pembayaran->metode) }}"
        title="{{ $pembayaran->pesanan?->no_nota ?? 'Pembayaran #' . $pembayaran->id }}"
        subtitle="Pelanggan: {{ $pembayaran->pesanan?->pelanggan?->nama ?? '-' }} · Jenis: {{ strtoupper($pembayaran->jenis) }}"
        :back-url="route('pesanan.verifikasi.index')"
        back-label="Kembali ke Verifikasi">
        <x-slot:actions>
            <x-ui.badge :variant="$pembayaran->status === 'terverifikasi' ? 'accent' : ($pembayaran->status === 'ditolak' ? 'dark' : 'outline')">
                {{ str_replace('_', ' ', ucfirst($pembayaran->status)) }}
            </x-ui.badge>
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Side-by-Side: Bukti Pembayaran vs Ringkasan & Aksi -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Kiri: Foto Bukti -->
        <x-ui.card class="lg:col-span-6" padding="sm">
            <div class="px-2 pb-3 flex items-center justify-between gap-2">
                <p class="text-[13px] font-medium text-ink-black">Bukti Transfer / QRIS</p>
                @if ($pembayaran->bukti_path)
                    <a href="{{ route('pesanan.pembayaran.bukti', $pembayaran) }}" target="_blank" rel="noopener noreferrer"
                       class="text-[12px] text-shop-violet hover:underline">
                        Buka ukuran penuh
                    </a>
                @endif
            </div>
            <div class="rounded-[20px] bg-canvas-mist overflow-hidden min-h-[320px] flex items-center justify-center">
                @if ($pembayaran->bukti_path)
                    <img src="{{ route('pesanan.pembayaran.bukti', $pembayaran) }}"
                         alt="Bukti pembayaran {{ $pembayaran->pesanan?->no_nota }}"
                         class="w-full h-auto max-h-[540px] object-contain">
                @else
                    <p class="text-[13px] text-muted-gray px-6 text-center">Tidak ada file foto bukti (transaksi dicatat langsung di toko).</p>
                @endif
            </div>
        </x-ui.card>

        <!-- Kanan: Detail + SOP + Aksi -->
        <div class="lg:col-span-6 space-y-6">
            <x-ui.card padding="lg">
                <x-slot:header>
                    <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Ringkasan Transaksi</h2>
                </x-slot:header>

                <dl class="space-y-3 text-[14px] tracking-body">
                    <div class="flex justify-between gap-4">
                        <dt class="text-muted-gray">Nominal Diklaim Pelanggan</dt>
                        <dd class="text-[18px] font-medium text-ink-black">Rp {{ number_format((float) $pembayaran->nominal, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-muted-gray">Total / Sisa Tagihan Pesanan</dt>
                        <dd class="text-ink-black">
                            Rp {{ number_format((float) ($tagihan->total_harga ?? 0), 0, ',', '.') }}
                            / Sisa Rp {{ number_format((float) ($tagihan->sisa_tagihan ?? 0), 0, ',', '.') }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-muted-gray">Tujuan Bayar</dt>
                        <dd class="text-ink-black text-right">
                            @if ($pembayaran->akunPembayaran)
                                {{ $pembayaran->akunPembayaran->metode === 'transfer' ? $pembayaran->akunPembayaran->nama_bank . ' ' . $pembayaran->akunPembayaran->no_rekening : 'QRIS' }}
                                ({{ $pembayaran->akunPembayaran->atas_nama }})
                            @else
                                Tunai
                            @endif
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-muted-gray">Nomor Referensi Pelanggan</dt>
                        <dd class="text-ink-black">{{ $pembayaran->no_referensi ?: 'Belum diisi' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-muted-gray">Waktu Unggah</dt>
                        <dd class="text-ink-black">{{ $pembayaran->tanggal?->locale('id')->translatedFormat('d M Y, H:i') }}</dd>
                    </div>
                </dl>
            </x-ui.card>

            @if ($pembayaran->status === 'menunggu_verifikasi')
                <!-- SOP 4 Poin + Terima -->
                <x-ui.card padding="lg">
                    <x-slot:header>
                        <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Verifikasi &amp; Terima</h2>
                        <p class="mt-1 text-[12px] text-muted-gray">
                            Pastikan dana benar-benar masuk di mutasi m-banking / aplikasi merchant QRIS, nominal sama persis, dan nomor referensi belum dipakai pesanan lain.
                        </p>
                    </x-slot:header>

                    <form method="POST" action="{{ route('pesanan.verifikasi.terima', $pembayaran) }}" class="space-y-4">
                        @csrf
                        @method('PATCH')
                        <x-ui.input
                            name="no_referensi"
                            label="Nomor Referensi Mutasi / RRN"
                            :value="$pembayaran->no_referensi"
                            maxlength="100"
                            hint="Catat RRN/ID transaksi mutasi untuk mencegah klaim ganda." />
                        <x-ui.button type="submit" variant="primary" size="lg" class="w-full">
                            Verifikasi &amp; Masukkan ke Omzet
                        </x-ui.button>
                    </form>
                </x-ui.card>

                <!-- Tolak -->
                <x-ui.card padding="lg">
                    <x-slot:header>
                        <h2 class="text-[16px] font-semibold tracking-display text-ink-black">Tolak Bukti Pembayaran</h2>
                    </x-slot:header>

                    <form method="POST" action="{{ route('pesanan.verifikasi.tolak', $pembayaran) }}" class="space-y-4">
                        @csrf
                        @method('PATCH')
                        <x-ui.textarea
                            name="catatan"
                            label="Alasan Penolakan"
                            rows="2"
                            required
                            placeholder="Contoh: Dana belum masuk mutasi / nominal tidak sesuai struk." />
                        <x-ui.button type="submit" variant="danger" class="w-full">
                            Tolak Pembayaran
                        </x-ui.button>
                    </form>
                </x-ui.card>
            @else
                <x-ui.card padding="md">
                    <p class="text-[13px] text-muted-gray">
                        Diproses oleh <strong class="font-medium text-ink-black">{{ $pembayaran->verifikator?->nama ?? '-' }}</strong>
                        pada {{ $pembayaran->diverifikasi_pada?->locale('id')->translatedFormat('d M Y, H:i') }}.
                    </p>
                    @if ($pembayaran->catatan)
                        <p class="mt-2 text-[14px] text-ink-black">Catatan: {{ $pembayaran->catatan }}</p>
                    @endif
                </x-ui.card>
            @endif
        </div>
    </div>
@endsection
