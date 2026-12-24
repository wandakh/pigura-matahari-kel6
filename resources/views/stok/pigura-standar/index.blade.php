@extends('layouts.app')

@section('title', 'Stok Pigura Standar — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Stok & Pengadaan · Master"
        title="pigura standar"
        subtitle="Pantau stok bingkai ukuran standar (4R–12R) serta atur tambahan biaya ukuran dan batas minimum peringatan stok.">
        <x-slot:actions>
            @if (\Illuminate\Support\Facades\Route::has('stok.menipis'))
                <x-ui.button href="{{ route('stok.menipis') }}" variant="secondary">Cek Stok Menipis</x-ui.button>
            @endif
            @if (\Illuminate\Support\Facades\Route::has('stok.penyesuaian.create'))
                <x-ui.button href="{{ route('stok.penyesuaian.create') }}" variant="primary">Sesuaikan Stok</x-ui.button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.table>
        <x-slot:head>
            <th class="px-6 py-3.5">Ukuran</th>
            <th class="px-6 py-3.5">Biaya Ukuran</th>
            <th class="px-6 py-3.5">Stok Tersedia</th>
            <th class="px-6 py-3.5">Batas Minimum</th>
            <th class="px-6 py-3.5">Status</th>
            <th class="px-6 py-3.5 text-right">Aksi</th>
        </x-slot:head>

        @foreach ($daftar as $item)
            <tr class="hover:bg-canvas-mist/40 transition-colors">
                <td class="px-6 py-4 font-medium text-ink-black whitespace-nowrap">Ukuran {{ $item->ukuran }}</td>
                <td class="px-6 py-4 whitespace-nowrap">Rp {{ number_format((float) $item->harga, 0, ',', '.') }}</td>
                <td class="px-6 py-4 whitespace-nowrap font-medium">{{ $item->stok }} pcs</td>
                <td class="px-6 py-4 whitespace-nowrap text-muted-gray">{{ $item->batas_minimum }} pcs</td>
                <td class="px-6 py-4 whitespace-nowrap">
                    @if ($item->stok <= $item->batas_minimum)
                        <x-ui.badge variant="dark">Menipis</x-ui.badge>
                    @else
                        <x-ui.badge variant="accent">Aman</x-ui.badge>
                    @endif
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-right">
                    <x-ui.button href="{{ route('stok.pigura-standar.edit', $item) }}" variant="secondary" size="sm">
                        Ubah Harga / Batas
                    </x-ui.button>
                </td>
            </tr>
        @endforeach
    </x-ui.table>
@endsection
