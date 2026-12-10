@extends('layouts.app')

@section('title', 'Pesanan Saya — Pigura Matahari')

@section('content')
@php
    $statusLabel = function (string $status): array {
        return match ($status) {
            'menunggu_konfirmasi' => ['Menunggu Konfirmasi', 'outline'],
            'menunggu_bahan'      => ['Menunggu Bahan', 'outline'],
            'diterima'            => ['Diterima', 'accent'],
            'dikerjakan'          => ['Sedang Dikerjakan', 'accent'],
            'selesai'             => ['Siap Diambil / Diantar', 'dark'],
            'diambil_diantar'     => ['Barang Sudah Diterima', 'success'],
            'dibatalkan'          => ['Dibatalkan', 'neutral'],
            default               => [ucfirst($status), 'neutral'],
        };
    };
@endphp

    <x-ui.page-header
        eyebrow="Pelanggan · Pesanan Daring"
        title="pesanan saya"
        subtitle="Pantau status pengerjaan, sisa tagihan, dan unggah bukti pembayaran QRIS atau transfer bank Anda.">
        <x-slot:actions>
            @if (\Illuminate\Support\Facades\Route::has('crm.katalog'))
                <x-ui.button href="{{ route('crm.katalog') }}" variant="secondary">
                    Lihat Katalog
                </x-ui.button>
            @endif
            <x-ui.button href="{{ route('pesanan.saya.create') }}" variant="primary">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                <span>Ajukan Pesanan</span>
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($pesanan->isEmpty())
        <x-ui.empty-state
            title="Belum ada pesanan"
            description="Jelajahi katalog model pigura lalu ajukan pesanan bingkai standar maupun ukuran custom secara daring.">
            <x-slot:action>
                <x-ui.button href="{{ route('pesanan.saya.create') }}" variant="primary">
                    Pesan Bingkai Sekarang
                </x-ui.button>
            </x-slot:action>
        </x-ui.empty-state>
    @else
        <x-ui.table>
            <x-slot:toolbar>
                <p class="text-[15px] font-medium tracking-body text-ink-black">Riwayat Pesanan</p>
                <p class="text-[12px] tracking-body-sm text-muted-gray">
                    Total {{ $pesanan->total() }} pesanan
                </p>
            </x-slot:toolbar>

            <x-slot:head>
                <th class="px-6 py-3.5">No. Nota</th>
                <th class="px-6 py-3.5">Jenis</th>
                <th class="px-6 py-3.5">Tanggal Pesan</th>
                <th class="px-6 py-3.5">Status</th>
                <th class="px-6 py-3.5 text-right">Aksi</th>
            </x-slot:head>

            @foreach ($pesanan as $item)
                @php [$teksStatus, $varianStatus] = $statusLabel($item->status); @endphp
                <tr class="hover:bg-canvas-mist/40 transition-colors">
                    <td class="px-6 py-4 font-medium text-ink-black whitespace-nowrap">
                        {{ $item->no_nota }}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap capitalize text-slate-ink">
                        Bingkai {{ $item->jenis }}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-muted-gray">
                        {{ \Carbon\Carbon::parse($item->tanggal_pesan)->locale('id')->translatedFormat('d M Y') }}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <x-ui.badge :variant="$varianStatus">{{ $teksStatus }}</x-ui.badge>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-right">
                        <x-ui.button href="{{ route('pesanan.saya.show', $item) }}" variant="secondary" size="sm">
                            Detail &amp; Bayar
                        </x-ui.button>
                    </td>
                </tr>
            @endforeach

            @if ($pesanan->hasPages())
                <x-slot:footer>
                    {{ $pesanan->links('components.ui.pagination') }}
                </x-slot:footer>
            @endif
        </x-ui.table>
    @endif
@endsection
