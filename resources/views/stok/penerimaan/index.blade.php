@extends('layouts.app')

@section('title', 'Penerimaan Barang — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Stok & Pengadaan · Gudang"
        title="penerimaan barang"
        subtitle="Catatan barang masuk dari Purchase Order. Stok otomatis bertambah lewat trigger database begitu penerimaan disimpan.">
        <x-slot:actions>
            <x-ui.button href="{{ route('stok.penerimaan.create') }}" variant="primary">+ Catat Penerimaan</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($daftar->isEmpty())
        <x-ui.empty-state title="Belum ada penerimaan barang" description="Catat penerimaan saat barang dari Purchase Order tiba di toko.">
            <x-slot:action>
                <x-ui.button href="{{ route('stok.penerimaan.create') }}" variant="primary">Catat Penerimaan Pertama</x-ui.button>
            </x-slot:action>
        </x-ui.empty-state>
    @else
        <x-ui.table>
            <x-slot:head>
                <th class="px-6 py-3.5">No. PO</th>
                <th class="px-6 py-3.5">Distributor</th>
                <th class="px-6 py-3.5">Tanggal Terima</th>
                <th class="px-6 py-3.5">Diterima Oleh</th>
                <th class="px-6 py-3.5 text-right">Aksi</th>
            </x-slot:head>

            @foreach ($daftar as $item)
                <tr class="hover:bg-canvas-mist/40 transition-colors">
                    <td class="px-6 py-4 font-medium whitespace-nowrap">{{ $item->purchaseOrder?->no_po ?? '-' }}</td>
                    <td class="px-6 py-4">{{ $item->purchaseOrder?->distributor?->nama ?? '-' }}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-muted-gray">
                        {{ \Carbon\Carbon::parse($item->tanggal_terima)->locale('id')->translatedFormat('d M Y') }}
                    </td>
                    <td class="px-6 py-4 text-slate-ink">{{ $item->penerima?->nama ?? '-' }}</td>
                    <td class="px-6 py-4 text-right whitespace-nowrap">
                        <x-ui.button href="{{ route('stok.penerimaan.show', $item) }}" variant="secondary" size="sm">Detail</x-ui.button>
                    </td>
                </tr>
            @endforeach

            @if ($daftar->hasPages())
                <x-slot:footer>{{ $daftar->links('components.ui.pagination') }}</x-slot:footer>
            @endif
        </x-ui.table>
    @endif
@endsection
