@extends('layouts.app')

@section('title', 'Bahan Baku — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Stok & Pengadaan · Master"
        title="bahan baku"
        subtitle="Daftar bahan baku produksi bingkai (batangan fiber, kaca, papan belakang) beserta satuan dan batas minimumnya.">
        <x-slot:actions>
            @if (\Illuminate\Support\Facades\Route::has('stok.menipis'))
                <x-ui.button href="{{ route('stok.menipis') }}" variant="secondary">Stok Menipis</x-ui.button>
            @endif
            <x-ui.button href="{{ route('stok.bahan-baku.create') }}" variant="primary">+ Tambah Bahan Baku</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($daftar->isEmpty())
        <x-ui.empty-state title="Belum ada bahan baku" description="Tambahkan data bahan baku pertama untuk mulai memantau stok.">
            <x-slot:action>
                <x-ui.button href="{{ route('stok.bahan-baku.create') }}" variant="primary">Tambah Bahan Baku</x-ui.button>
            </x-slot:action>
        </x-ui.empty-state>
    @else
        <x-ui.table>
            <x-slot:head>
                <th class="px-6 py-3.5">Nama Bahan</th>
                <th class="px-6 py-3.5">Stok</th>
                <th class="px-6 py-3.5">Batas Minimum</th>
                <th class="px-6 py-3.5">Status</th>
                <th class="px-6 py-3.5 text-right">Aksi</th>
            </x-slot:head>

            @foreach ($daftar as $item)
                <tr class="hover:bg-canvas-mist/40 transition-colors">
                    <td class="px-6 py-4 font-medium text-ink-black">{{ $item->nama }}</td>
                    <td class="px-6 py-4 whitespace-nowrap font-medium">{{ $item->stok }} {{ $item->satuan }}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-muted-gray">{{ $item->batas_minimum }} {{ $item->satuan }}</td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        @if ($item->stok <= $item->batas_minimum)
                            <x-ui.badge variant="dark">Menipis</x-ui.badge>
                        @else
                            <x-ui.badge variant="accent">Aman</x-ui.badge>
                        @endif
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-right">
                        <x-ui.button href="{{ route('stok.bahan-baku.edit', $item) }}" variant="secondary" size="sm">Ubah</x-ui.button>
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif
@endsection
