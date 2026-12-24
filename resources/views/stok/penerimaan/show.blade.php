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

@php
    $totalBiaya = $penerimaan->detail->sum(function ($d) {
        $harga = (float) ($d->detailPo?->harga_kesepakatan ?? 0);

        return $harga > 0 ? round($harga * (int) $d->jumlah_diterima, 2) : 0;
    });
@endphp

    <x-ui.table>
        <x-slot:toolbar>
            <p class="text-[15px] font-medium text-ink-black">Barang yang Diterima (Stok Bertambah Otomatis)</p>
            <x-ui.badge variant="neutral">{{ $penerimaan->detail->count() }} item</x-ui.badge>
        </x-slot:toolbar>
        <x-slot:head>
            <th class="px-6 py-3.5">Barang</th>
            <th class="px-6 py-3.5">Jenis</th>
            <th class="px-6 py-3.5 text-right">Jumlah Diterima</th>
            <th class="px-6 py-3.5 text-right">Harga Satuan</th>
            <th class="px-6 py-3.5 text-right">Subtotal</th>
        </x-slot:head>
        @foreach ($penerimaan->detail as $d)
            @php
                $dpo = $d->detailPo;
                $harga = $dpo?->harga_kesepakatan !== null ? (float) $dpo->harga_kesepakatan : null;
                $subtotal = $harga !== null && $harga > 0 ? round($harga * (int) $d->jumlah_diterima, 2) : null;
            @endphp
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
                <td class="px-6 py-4 text-right text-muted-gray whitespace-nowrap">
                    {{ $harga !== null ? 'Rp ' . number_format($harga, 0, ',', '.') : '-' }}
                </td>
                <td class="px-6 py-4 text-right font-medium whitespace-nowrap">
                    {{ $subtotal !== null ? 'Rp ' . number_format($subtotal, 0, ',', '.') : '-' }}
                </td>
            </tr>
        @endforeach

        @if ($totalBiaya > 0)
            <x-slot:footer>
                <div class="flex flex-wrap items-center justify-between gap-3 text-[14px]">
                    <span class="text-muted-gray">
                        Total pembelian ini otomatis dicatat ke <strong class="text-ink-black">Pengeluaran (Bahan Baku)</strong>
                    </span>
                    <div class="flex items-center gap-3">
                        <span class="text-[16px] font-semibold text-ink-black">
                            Rp {{ number_format($totalBiaya, 0, ',', '.') }}
                        </span>
                        @if (auth()->user()?->role === 'pemilik' && \Illuminate\Support\Facades\Route::has('keuangan.pengeluaran.index'))
                            <x-ui.button href="{{ route('keuangan.pengeluaran.index') }}" variant="secondary" size="sm">
                                Lihat Pengeluaran
                            </x-ui.button>
                        @endif
                    </div>
                </div>
            </x-slot:footer>
        @endif
    </x-ui.table>
@endsection
