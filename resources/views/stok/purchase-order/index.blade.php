@extends('layouts.app')

@section('title', 'Purchase Order — Pigura Matahari')

@section('content')
@php
    $daftarStatus = [
        ''               => 'Semua',
        'draft'          => \App\Models\PurchaseOrder::labelStatus('draft'),
        'terkirim'       => \App\Models\PurchaseOrder::labelStatus('terkirim'),
        'dikonfirmasi'   => \App\Models\PurchaseOrder::labelStatus('dikonfirmasi'),
        'dikirim'        => \App\Models\PurchaseOrder::labelStatus('dikirim'),
        'diterima'       => \App\Models\PurchaseOrder::labelStatus('diterima'),
        'tidak_tersedia' => \App\Models\PurchaseOrder::labelStatus('tidak_tersedia'),
    ];
@endphp

    <x-ui.page-header
        eyebrow="Stok & Pengadaan · Khusus Pemilik"
        title="purchase order"
        subtitle="Buat dan pantau pemesanan bahan baku atau pigura standar ke distributor.">
        <x-slot:actions>
            @if (\Illuminate\Support\Facades\Route::has('stok.riwayat-harga'))
                <x-ui.button href="{{ route('stok.riwayat-harga') }}" variant="secondary">Riwayat Harga Beli</x-ui.button>
            @endif
            <x-ui.button href="{{ route('stok.purchase-order.create') }}" variant="primary">+ Buat Purchase Order</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 flex flex-wrap items-center gap-2">
        @foreach ($daftarStatus as $val => $lbl)
            <a href="{{ $val === '' ? route('stok.purchase-order.index') : route('stok.purchase-order.index', ['status' => $val]) }}"
               class="rounded-full px-4 py-2 text-[14px] tracking-body transition {{ ($status ?? '') === $val ? 'bg-ink-black text-pure-white font-medium shadow-pill' : 'surface-pill text-ink-black hover:bg-canvas-mist' }}">
                {{ $lbl }}
            </a>
        @endforeach
    </div>

    @if ($daftar->isEmpty())
        <x-ui.empty-state title="Belum ada Purchase Order" description="Buat draft PO baru untuk memesan bahan baku atau pigura standar ke distributor.">
            <x-slot:action>
                <x-ui.button href="{{ route('stok.purchase-order.create') }}" variant="primary">Buat PO Pertama</x-ui.button>
            </x-slot:action>
        </x-ui.empty-state>
    @else
        <x-ui.table>
            <x-slot:head>
                <th class="px-6 py-3.5">No. PO</th>
                <th class="px-6 py-3.5">Distributor</th>
                <th class="px-6 py-3.5">Tanggal</th>
                <th class="px-6 py-3.5">Jadwal Kirim</th>
                <th class="px-6 py-3.5">Status</th>
                <th class="px-6 py-3.5 text-right">Aksi</th>
            </x-slot:head>

            @foreach ($daftar as $po)
                <tr class="hover:bg-canvas-mist/40 transition-colors">
                    <td class="px-6 py-4 font-medium whitespace-nowrap">{{ $po->no_po }}</td>
                    <td class="px-6 py-4">{{ $po->distributor?->nama ?? '-' }}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-muted-gray">
                        {{ \Carbon\Carbon::parse($po->tanggal)->locale('id')->translatedFormat('d M Y') }}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-muted-gray">
                        {{ $po->jadwal_kirim ? \Carbon\Carbon::parse($po->jadwal_kirim)->locale('id')->translatedFormat('d M Y') : '-' }}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <x-ui.badge :variant="in_array($po->status, ['dikonfirmasi', 'dikirim', 'diterima'], true) ? 'accent' : ($po->status === 'tidak_tersedia' ? 'dark' : 'outline')">
                            {{ \App\Models\PurchaseOrder::labelStatus($po->status) }}
                        </x-ui.badge>
                    </td>
                    <td class="px-6 py-4 text-right whitespace-nowrap">
                        <x-ui.button href="{{ route('stok.purchase-order.show', $po) }}" variant="secondary" size="sm">Detail</x-ui.button>
                    </td>
                </tr>
            @endforeach

            @if ($daftar->hasPages())
                <x-slot:footer>{{ $daftar->links('components.ui.pagination') }}</x-slot:footer>
            @endif
        </x-ui.table>
    @endif
@endsection
