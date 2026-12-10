@extends('layouts.app')

@section('title', 'Detail Penerimaan #' . $penerimaan->id . ' — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Penerimaan Barang · Permanen"
        title="penerimaan #{{ $penerimaan->id }}"
        subtitle="PO {{ $penerimaan->purchaseOrder?->no_po ?? '-' }} · Distributor {{ $penerimaan->purchaseOrder?->distributor?->nama ?? '-' }} · Diterima oleh {{ $penerimaan->penerima?->nama ?? '-' }}"
        :back-url="route('stok.penerimaan.index')"
        back-label="Kembali ke Penerimaan">
        <x-slot:actions>
            <x-ui.badge variant="accent">
                {{ \Carbon\Carbon::parse($penerimaan->tanggal_terima)->locale('id')->translatedFormat('d M Y') }}
            </x-ui.badge>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.table>
        <x-slot:toolbar>
            <p class="text-[15px] font-medium text-ink-black">Barang yang Diterima (Stok Bertambah Otomatis)</p>
            <x-ui.badge variant="neutral">{{ $penerimaan->detail->count() }} item</x-ui.badge>
        </x-slot:toolbar>
        <x-slot:head>
            <th class="px-6 py-3.5">Barang</th>
            <th class="px-6 py-3.5">Jenis</th>
            <th class="px-6 py-3.5 text-right">Jumlah Diterima</th>
        </x-slot:head>
        @foreach ($penerimaan->detail as $d)
            @php $dpo = $d->detailPo; @endphp
            <tr>
                <td class="px-6 py-4 font-medium">
                    {{ $dpo?->bahanBaku ? $dpo->bahanBaku->nama : 'Pigura Standar ' . ($dpo?->piguraStandar?->ukuran ?? '-') }}
                </td>
                <td class="px-6 py-4 text-muted-gray">
                    {{ $dpo?->bahanBaku ? 'Bahan Baku' : 'Pigura Standar' }}
                </td>
                <td class="px-6 py-4 text-right font-medium whitespace-nowrap">
                    +{{ $d->jumlah_diterima }} {{ $dpo?->bahanBaku?->satuan ?? 'pcs' }}
                </td>
            </tr>
        @endforeach
    </x-ui.table>
@endsection
