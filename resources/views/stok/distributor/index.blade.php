@extends('layouts.app')

@section('title', 'Distributor — Pigura Matahari')

@section('content')
@php
    $waLink = function (?string $kontak, string $nama): ?string {
        if (! $kontak) return null;
        $angka = preg_replace('/[^0-9]/', '', $kontak);
        if (strlen($angka) < 9) return null;
        if (str_starts_with($angka, '0')) {
            $angka = '62' . substr($angka, 1);
        }
        $teks = rawurlencode("Halo {$nama}, kami dari Pigura Matahari Purwokerto ingin menanyakan ketersediaan stok bahan/bingkai.");
        return "https://wa.me/{$angka}?text={$teks}";
    };
@endphp

    <x-ui.page-header
        eyebrow="Stok & Pengadaan · Pemasok"
        title="distributor"
        subtitle="Daftar pemasok bahan baku dan pigura standar. Gunakan tombol Hubungi untuk mengirim pesan cepat saat stok menipis.">
        <x-slot:actions>
            <x-ui.button href="{{ route('stok.distributor.create') }}" variant="primary">+ Tambah Distributor</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($daftar->isEmpty())
        <x-ui.empty-state title="Belum ada distributor" description="Tambahkan pemasok pertama untuk membuat Purchase Order.">
            <x-slot:action>
                <x-ui.button href="{{ route('stok.distributor.create') }}" variant="primary">Tambah Distributor</x-ui.button>
            </x-slot:action>
        </x-ui.empty-state>
    @else
        <x-ui.table>
            <x-slot:head>
                <th class="px-6 py-3.5">Nama Distributor</th>
                <th class="px-6 py-3.5">Kontak</th>
                <th class="px-6 py-3.5">Alamat</th>
                <th class="px-6 py-3.5 text-right">Aksi</th>
            </x-slot:head>

            @foreach ($daftar as $item)
                @php $linkWa = $waLink($item->kontak, $item->nama); @endphp
                <tr class="hover:bg-canvas-mist/40 transition-colors">
                    <td class="px-6 py-4 font-medium text-ink-black">{{ $item->nama }}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-slate-ink">{{ $item->kontak ?: '-' }}</td>
                    <td class="px-6 py-4 text-muted-gray max-w-[320px]">{{ $item->alamat ?: '-' }}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-right">
                        <div class="inline-flex items-center justify-end gap-2">
                            @if ($linkWa)
                                <x-ui.button href="{{ $linkWa }}" target="_blank" rel="noopener noreferrer" variant="ghost" size="sm">
                                    Kirim Pesan
                                </x-ui.button>
                            @endif
                            <x-ui.button href="{{ route('stok.distributor.edit', $item) }}" variant="secondary" size="sm">Ubah</x-ui.button>
                            <form method="POST"
                                  action="{{ route('stok.distributor.destroy', $item) }}"
                                  data-confirm-title="Hapus Distributor?"
                                  data-confirm="Hapus distributor {{ $item->nama }}? Distributor yang sudah terhubung ke Purchase Order tidak dapat dihapus."
                                  data-confirm-label="Hapus Distributor"
                                  class="inline">
                                @csrf
                                @method('DELETE')
                                <x-ui.button type="submit" variant="danger" size="sm">Hapus</x-ui.button>
                            </form>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif
@endsection
