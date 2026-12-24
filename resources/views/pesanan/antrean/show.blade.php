@extends('layouts.app')

@section('title', 'Konfirmasi ' . $pesanan->no_nota . ' — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Antrean Konfirmasi"
        title="{{ $pesanan->no_nota }}"
        subtitle="Pelanggan: {{ $pesanan->pelanggan?->nama ?? '-' }} · Bingkai {{ $pesanan->jenis }} · Status: {{ str_replace('_', ' ', $pesanan->status) }}"
        :back-url="route('pesanan.antrean.index')"
        back-label="Kembali ke Antrean" />

    @if ($stokKurang->isNotEmpty())
        <x-ui.card variant="dark" padding="md" class="mb-6">
            <p class="text-[14px] font-medium text-pure-white">Peringatan Stok Pigura Standar Kurang</p>
            <p class="mt-1 text-[13px] text-pure-white/75">
                Pesanan ini belum dapat dikonfirmasi karena stok pigura standar tidak mencukupi. Anda dapat menolak/membatalkan pesanan atau menambah stok terlebih dahulu.
            </p>
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach ($stokKurang as $k)
                    <span class="rounded-full bg-pure-white/15 px-3.5 py-1 text-[12px] text-pure-white tabular-nums">
                        Ukuran {{ $k['ukuran'] }}: butuh {{ $k['butuh'] }}, stok {{ $k['stok'] }}
                    </span>
                @endforeach
            </div>
        </x-ui.card>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-7">
            <x-ui.table>
                <x-slot:toolbar>
                    <p class="text-[15px] font-medium text-ink-black">Item yang Diajukan</p>
                    <x-ui.badge variant="neutral">{{ $pesanan->detail->count() }} item</x-ui.badge>
                </x-slot:toolbar>
                <x-slot:head>
                    <th class="px-6 py-3.5">Model &amp; Warna</th>
                    <th class="px-6 py-3.5">Ukuran</th>
                    <th class="px-6 py-3.5">Qty</th>
                    <th class="px-6 py-3.5 text-right">Subtotal</th>
                </x-slot:head>
                @foreach ($pesanan->detail as $d)
                    <tr>
                        <td class="px-6 py-4">
                            <p class="font-medium">{{ $d->modelPigura?->nama ?? '-' }}</p>
                            <p class="text-[12px] text-muted-gray">{{ $d->warna?->nama_warna ?? 'Standar' }}</p>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if ($d->piguraStandar)
                                Standar {{ $d->piguraStandar->ukuran }} (Stok: {{ $d->piguraStandar->stok }})
                            @else
                                {{ rtrim(rtrim((string) $d->panjang_cm, '0'), '.') }} &times; {{ rtrim(rtrim((string) $d->lebar_cm, '0'), '.') }} cm
                            @endif
                        </td>
                        <td class="px-6 py-4">{{ $d->jumlah }}</td>
                        <td class="px-6 py-4 text-right whitespace-nowrap">
                            Rp {{ number_format($d->jumlah * $d->harga_satuan, 0, ',', '.') }}
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>

            @if ($pesanan->catatan_khusus)
                <x-ui.card class="mt-6" padding="md">
                    <p class="text-[12px] text-muted-gray">Catatan Pelanggan</p>
                    <p class="mt-1.5 text-[14px] text-ink-black">{{ $pesanan->catatan_khusus }}</p>
                </x-ui.card>
            @endif
        </div>

        <aside class="lg:col-span-5 space-y-5">
            @if ($stokKurang->isEmpty())
                <x-ui.card padding="lg">
                    <x-slot:header>
                        <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Terima Pesanan</h2>
                        <p class="mt-1 text-[13px] text-muted-gray">
                            Konfirmasi pesanan agar stok pigura standar terpotong otomatis dan pelanggan dapat melanjutkan pembayaran.
                        </p>
                    </x-slot:header>

                    <form method="POST" action="{{ route('pesanan.antrean.konfirmasi', $pesanan) }}" class="space-y-4">
                        @csrf
                        <x-ui.input name="target_selesai" label="Target Selesai" type="date" :value="$pesanan->target_selesai" min="{{ today()->toDateString() }}" />
                        <x-ui.input name="kontak_dihubungi" label="Kontak Dihubungi" :value="$pesanan->kontak_dihubungi" maxlength="20" />
                        <x-ui.button type="submit" variant="primary" size="lg" class="w-full">
                            Konfirmasi &amp; Terima Pesanan
                        </x-ui.button>
                    </form>
                </x-ui.card>
            @else
                <x-ui.card padding="lg">
                    <x-slot:header>
                        <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Konfirmasi Tidak Tersedia</h2>
                        <p class="mt-1 text-[13px] text-muted-gray">
                            Tombol konfirmasi dinonaktifkan sementara karena stok/bahan belum mencukupi untuk memenuhi jumlah pesanan ini.
                        </p>
                    </x-slot:header>

                    <div class="space-y-2.5">
                        @if ($pesanan->status === 'menunggu_konfirmasi')
                            <form method="POST"
                                  action="{{ route('pesanan.antrean.tolak', $pesanan) }}"
                                  data-confirm-title="Tolak Pengajuan {{ $pesanan->no_nota }}?"
                                  data-confirm="Pengajuan pesanan daring ini akan ditolak dan dibatalkan karena stok/bahan tidak mencukupi."
                                  data-confirm-label="Tolak Pengajuan">
                                @csrf
                                <x-ui.button type="submit" variant="danger" class="w-full">Tolak Pengajuan</x-ui.button>
                            </form>
                        @elseif (in_array($pesanan->status, \App\Services\PesananService::STATUS_BISA_DIBATALKAN, true))
                            <form method="POST"
                                  action="{{ route('pesanan.batalkan', $pesanan) }}"
                                  data-confirm-title="Batalkan Pesanan {{ $pesanan->no_nota }}?"
                                  data-confirm="Pesanan ini akan dibatalkan karena stok/bahan belum mencukupi."
                                  data-confirm-label="Batalkan Pesanan">
                                @csrf
                                @method('PATCH')
                                <x-ui.button type="submit" variant="danger" class="w-full">Tolak / Batalkan Pesanan</x-ui.button>
                            </form>
                        @endif

                        @if (\Illuminate\Support\Facades\Route::has('stok.pigura-standar.index'))
                            <x-ui.button href="{{ route('stok.pigura-standar.index') }}" variant="secondary" size="sm" class="w-full">
                                Cek Stok Pigura Standar
                            </x-ui.button>
                        @endif
                    </div>
                </x-ui.card>
            @endif

            @if ($stokKurang->isEmpty() && $pesanan->status === 'menunggu_konfirmasi')
                <x-ui.card padding="md">
                    <p class="text-[14px] font-medium text-ink-black">Tolak Pengajuan</p>
                    <p class="mt-1 text-[12px] text-muted-gray">Gunakan hanya bila pengajuan tidak dapat diproses (stok belum terpotong).</p>
                    <form method="POST"
                          action="{{ route('pesanan.antrean.tolak', $pesanan) }}"
                          data-confirm-title="Tolak Pengajuan {{ $pesanan->no_nota }}?"
                          data-confirm="Pengajuan pesanan daring ini akan ditolak dan dibatalkan. Stok belum terpotong."
                          data-confirm-label="Tolak Pengajuan"
                          class="mt-4">
                        @csrf
                        <x-ui.button type="submit" variant="danger" class="w-full">Tolak Pengajuan</x-ui.button>
                    </form>
                </x-ui.card>
            @endif
        </aside>
    </div>
@endsection
