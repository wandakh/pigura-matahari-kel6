@extends('layouts.app')

@section('title', 'Pengeluaran — Pigura Matahari')

@section('content')
@php
    $rp = fn (float|int $n): string => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $labelKategori = [
        'bahan'       => 'Bahan Baku',
        'operasional' => 'Operasional',
        'perawatan'   => 'Perawatan Mesin',
        'gaji'        => 'Gaji Karyawan',
    ];
@endphp

    <x-ui.page-header
        eyebrow="Keuangan & Operasional"
        title="pengeluaran"
        subtitle="Catat dan pantau seluruh biaya operasional, bahan, perawatan mesin, serta gaji karyawan.">
        <x-slot:actions>
            <x-ui.button href="{{ route('keuangan.pengeluaran.create') }}" variant="primary">
                + Catat Pengeluaran
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    {{-- Filter & Ringkasan --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 mb-6 items-stretch">
        <x-ui.card class="lg:col-span-8" padding="md">
            <form method="GET" action="{{ route('keuangan.pengeluaran.index') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
                <x-ui.input name="bulan" label="Bulan" type="month" :value="$bulan" required />

                <x-ui.select name="kategori" label="Kategori">
                    <option value="">Semua Kategori</option>
                    @foreach ($kategoriList as $kat)
                        <option value="{{ $kat }}" @selected($kategori === $kat)>
                            {{ $labelKategori[$kat] ?? ucfirst($kat) }}
                        </option>
                    @endforeach
                </x-ui.select>

                <div class="flex items-center gap-2">
                    <x-ui.button type="submit" variant="primary" class="flex-1">Filter</x-ui.button>
                    <x-ui.button href="{{ route('keuangan.pengeluaran.index') }}" variant="secondary">Reset</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        <x-ui.stat-card
            class="lg:col-span-4"
            variant="dark"
            label="Total Pengeluaran Terfilter"
            :value="$rp($total)"
            :meta="'Bulan ' . $bulan . ($kategori ? ' · ' . ($labelKategori[$kategori] ?? ucfirst($kategori)) : ' · Semua kategori')"
            highlight />
    </div>

    @if ($pengeluaran->isEmpty())
        <x-ui.empty-state
            title="Belum ada catatan pengeluaran"
            description="Tidak ditemukan transaksi pengeluaran untuk bulan dan kategori yang dipilih.">
            <x-slot:action>
                <x-ui.button href="{{ route('keuangan.pengeluaran.create') }}" variant="primary">
                    Catat Pengeluaran Pertama
                </x-ui.button>
            </x-slot:action>
        </x-ui.empty-state>
    @else
        <x-ui.table>
            <x-slot:head>
                <th class="px-6 py-3.5">Tanggal</th>
                <th class="px-6 py-3.5">Kategori</th>
                <th class="px-6 py-3.5">Keterangan / Penerima</th>
                <th class="px-6 py-3.5 text-right">Nominal</th>
                <th class="px-6 py-3.5 text-right">Aksi</th>
            </x-slot:head>

            @foreach ($pengeluaran as $item)
                <tr class="hover:bg-canvas-mist/40 transition-colors">
                    <td class="px-6 py-4 whitespace-nowrap font-medium">
                        {{ \Illuminate\Support\Carbon::parse($item->tanggal)->locale('id')->translatedFormat('d M Y') }}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <x-ui.badge :variant="$item->kategori === 'gaji' ? 'accent' : 'neutral'">
                            {{ $labelKategori[$item->kategori] ?? ucfirst($item->kategori) }}
                        </x-ui.badge>
                    </td>
                    <td class="px-6 py-4">
                        <p class="text-[14px] text-ink-black">{{ $item->keterangan ?: '—' }}</p>
                        @if ($item->karyawan)
                            <p class="mt-0.5 text-[12px] text-muted-gray">Karyawan: {{ $item->karyawan->nama }}</p>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-right whitespace-nowrap font-semibold text-ink-black">
                        {{ $rp((float) $item->nominal) }}
                    </td>
                    <td class="px-6 py-4 text-right whitespace-nowrap">
                        <div class="inline-flex items-center justify-end gap-2">
                            <x-ui.button href="{{ route('keuangan.pengeluaran.edit', $item) }}" variant="secondary" size="sm">
                                Ubah
                            </x-ui.button>
                            <form method="POST"
                                  action="{{ route('keuangan.pengeluaran.destroy', $item) }}"
                                  data-confirm-title="Hapus Pengeluaran?"
                                  data-confirm="Hapus catatan pengeluaran sebesar {{ $rp((float) $item->nominal) }}?"
                                  data-confirm-label="Hapus Pengeluaran"
                                  class="inline">
                                @csrf
                                @method('DELETE')
                                <x-ui.button type="submit" variant="ghost" size="sm">Hapus</x-ui.button>
                            </form>
                        </div>
                    </td>
                </tr>
            @endforeach

            @if ($pengeluaran->hasPages())
                <x-slot:footer>
                    {{ $pengeluaran->links('components.ui.pagination') }}
                </x-slot:footer>
            @endif
        </x-ui.table>
    @endif
@endsection
