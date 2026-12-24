@extends('layouts.app')

@section('title', 'Riwayat Harga Beli — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Stok & Pengadaan · Khusus Pemilik"
        title="riwayat harga beli"
        subtitle="Referensi harga kesepakatan dari distributor pada Purchase Order sebelumnya (view v_riwayat_harga_beli)."
        :back-url="route('stok.purchase-order.index')"
        back-label="Kembali ke Purchase Order" />

    <x-ui.card class="mb-6" padding="sm">
        <form method="GET" action="{{ route('stok.riwayat-harga') }}" class="flex flex-col sm:flex-row gap-3">
            <div class="flex-1">
                <x-ui.input name="q" :value="$q" placeholder="Cari nama barang atau distributor..." />
            </div>
            <x-ui.button type="submit" variant="dark">Cari</x-ui.button>
        </form>
    </x-ui.card>

    @if ($daftar->isEmpty())
        <x-ui.empty-state
            title="Belum ada riwayat harga beli"
            description="Riwayat harga akan muncul otomatis dari item Purchase Order yang memiliki harga kesepakatan." />
    @else
        <x-ui.table>
            <x-slot:head>
                <th class="px-6 py-3.5">Tanggal</th>
                <th class="px-6 py-3.5">Distributor</th>
                <th class="px-6 py-3.5">Barang</th>
                <th class="px-6 py-3.5">Jumlah</th>
                <th class="px-6 py-3.5 text-right">Harga Kesepakatan</th>
            </x-slot:head>

            @foreach ($daftar as $row)
                <tr>
                    <td class="px-6 py-4 whitespace-nowrap text-muted-gray">
                        {{ \Carbon\Carbon::parse($row->tanggal)->locale('id')->translatedFormat('d M Y') }}
                    </td>
                    <td class="px-6 py-4 font-medium">{{ $row->distributor }}</td>
                    <td class="px-6 py-4">{{ $row->barang }}</td>
                    <td class="px-6 py-4 whitespace-nowrap">{{ $row->jumlah }}</td>
                    <td class="px-6 py-4 text-right font-medium whitespace-nowrap">
                        Rp {{ number_format((float) $row->harga_kesepakatan, 0, ',', '.') }}
                    </td>
                </tr>
            @endforeach

            @if ($daftar->hasPages())
                <x-slot:footer>{{ $daftar->links('components.ui.pagination') }}</x-slot:footer>
            @endif
        </x-ui.table>
    @endif
@endsection
