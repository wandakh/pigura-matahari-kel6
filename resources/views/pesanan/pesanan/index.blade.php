@extends('layouts.app')

@section('title', 'Daftar Pesanan — Pigura Matahari')

@section('content')
@php
    $daftarStatus = [
        ''                    => 'Semua Status',
        'menunggu_konfirmasi' => 'Menunggu Konfirmasi',
        'diterima'            => 'Diterima',
        'menunggu_bahan'      => 'Menunggu Bahan',
        'dikerjakan'          => 'Dikerjakan',
        'selesai'             => 'Selesai',
        'diambil_diantar'     => 'Diserahkan',
        'dibatalkan'          => 'Dibatalkan',
    ];

    $statusBadge = function (string $s): array {
        return match ($s) {
            'menunggu_konfirmasi' => ['Menunggu Konfirmasi', 'outline'],
            'menunggu_bahan'      => ['Menunggu Bahan', 'outline'],
            'diterima'            => ['Diterima', 'accent'],
            'dikerjakan'          => ['Dikerjakan', 'accent'],
            'selesai'             => ['Selesai', 'dark'],
            'diambil_diantar'     => ['Diserahkan', 'neutral'],
            'dibatalkan'          => ['Dibatalkan', 'neutral'],
            default               => [ucfirst($s), 'neutral'],
        };
    };
@endphp

    <x-ui.page-header
        eyebrow="Pesanan & Pembayaran · Staf"
        title="daftar pesanan"
        subtitle="Pantau seluruh pesanan toko dan daring, ubah status produksi, dan catat pembayaran.">
        <x-slot:actions>
            <x-ui.button href="{{ route('pesanan.antrean.index') }}" variant="secondary">
                Antrean Konfirmasi
            </x-ui.button>
            <x-ui.button href="{{ route('pesanan.verifikasi.index') }}" variant="secondary">
                Verifikasi Pembayaran
            </x-ui.button>
            <x-ui.button href="{{ route('pesanan.pesanan.create') }}" variant="primary">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                <span>Catat Pesanan Toko</span>
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Filter Form Card -->
    <x-ui.card class="mb-6" padding="sm">
        <form method="GET" action="{{ route('pesanan.pesanan.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
            <div class="lg:col-span-4">
                <x-ui.input name="q" label="Cari Nota / Pelanggan" :value="$filter['q'] ?? ''" placeholder="No. nota atau nama pelanggan..." />
            </div>
            <div class="lg:col-span-3">
                <x-ui.select name="status" label="Status">
                    @foreach ($daftarStatus as $val => $lbl)
                        <option value="{{ $val }}" @selected(($filter['status'] ?? '') === $val)>{{ $lbl }}</option>
                    @endforeach
                </x-ui.select>
            </div>
            <div class="lg:col-span-2">
                <x-ui.input name="dari" label="Dari Tanggal" type="date" :value="$filter['dari'] ?? ''" />
            </div>
            <div class="lg:col-span-2">
                <x-ui.input name="sampai" label="Sampai" type="date" :value="$filter['sampai'] ?? ''" />
            </div>
            <div class="lg:col-span-1 flex gap-2">
                <x-ui.button type="submit" variant="dark" class="w-full">Cari</x-ui.button>
            </div>
        </form>
    </x-ui.card>

    @if ($pesanan->isEmpty())
        <x-ui.empty-state
            title="Tidak ada pesanan ditemukan"
            description="Ubah filter pencarian atau catat pesanan baru dari pelanggan di toko.">
            <x-slot:action>
                <x-ui.button href="{{ route('pesanan.pesanan.index') }}" variant="secondary">Reset Filter</x-ui.button>
                <x-ui.button href="{{ route('pesanan.pesanan.create') }}" variant="primary">Catat Pesanan Toko</x-ui.button>
            </x-slot:action>
        </x-ui.empty-state>
    @else
        <x-ui.table>
            <x-slot:toolbar>
                <p class="text-[15px] font-medium tracking-body text-ink-black">Daftar Pesanan</p>
                <p class="text-[12px] tracking-body-sm text-muted-gray">
                    Menampilkan {{ $pesanan->count() }} dari {{ $pesanan->total() }} pesanan
                </p>
            </x-slot:toolbar>

            <x-slot:head>
                <th class="px-6 py-3.5">No. Nota</th>
                <th class="px-6 py-3.5">Pelanggan</th>
                <th class="px-6 py-3.5">Jenis &amp; Asal</th>
                <th class="px-6 py-3.5">Tanggal</th>
                <th class="px-6 py-3.5">Status</th>
                <th class="px-6 py-3.5 text-right">Aksi</th>
            </x-slot:head>

            @foreach ($pesanan as $item)
                @php
                    [$tStatus, $vStatus] = $statusBadge($item->status);
                    $perluKonfirmasi = $item->status === 'menunggu_konfirmasi'
                        || ($item->status === 'menunggu_bahan' && $item->jenis === 'standar');
                    $stokKurangItem = $perluKonfirmasi && $item->jenis === 'standar' && $item->detail
                        ->filter(fn ($d) => $d->piguraStandar !== null)
                        ->groupBy('pigura_standar_id')
                        ->contains(fn ($grp) => $grp->sum('jumlah') > $grp->first()->piguraStandar->stok);
                @endphp
                <tr class="hover:bg-canvas-mist/40 transition-colors">
                    <td class="px-6 py-4 font-medium whitespace-nowrap">{{ $item->no_nota }}</td>
                    <td class="px-6 py-4">
                        <p class="font-medium text-ink-black">{{ $item->pelanggan?->nama ?? '-' }}</p>
                        @if ($item->pelanggan?->no_hp)
                            <p class="text-[12px] text-muted-gray">{{ $item->pelanggan->no_hp }}</p>
                        @endif
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="capitalize text-slate-ink">{{ $item->jenis }}</span>
                        <span class="text-muted-gray text-[12px]">&middot; {{ $item->asal }}</span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-muted-gray">
                        {{ \Carbon\Carbon::parse($item->tanggal_pesan)->locale('id')->translatedFormat('d M Y') }}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <x-ui.badge :variant="$vStatus">{{ $tStatus }}</x-ui.badge>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-right">
                        <div class="inline-flex items-center justify-end gap-2">
                            @if ($perluKonfirmasi && $stokKurangItem)
                                <x-ui.badge variant="warning">Stok Kurang</x-ui.badge>
                            @elseif ($perluKonfirmasi)
                                <x-ui.button href="{{ route('pesanan.antrean.show', $item) }}" variant="primary" size="sm">
                                    Konfirmasi
                                </x-ui.button>
                            @endif
                            <x-ui.button href="{{ route('pesanan.pesanan.show', $item) }}" variant="secondary" size="sm">
                                Kelola
                            </x-ui.button>
                        </div>
                    </td>
                </tr>
            @endforeach

            @if ($pesanan->hasPages())
                <x-slot:footer>{{ $pesanan->links('components.ui.pagination') }}</x-slot:footer>
            @endif
        </x-ui.table>
    @endif
@endsection
