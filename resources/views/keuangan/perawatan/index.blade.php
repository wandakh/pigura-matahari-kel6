@extends('layouts.app')

@section('title', 'Perawatan Jatuh Tempo — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Perawatan Mesin"
        title="perawatan jatuh tempo"
        subtitle="Daftar perawatan mesin berkala yang sudah mencapai atau melewati tanggal jadwal dan perlu segera dikonfirmasi.">
        @if (auth()->user()?->role === 'pemilik')
            <x-slot:actions>
                <x-ui.button href="{{ route('keuangan.jadwal-perawatan.index') }}" variant="secondary">
                    Kelola Master Jadwal
                </x-ui.button>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    @if ($jatuhTempo->isEmpty())
        <x-ui.empty-state
            title="Semua perawatan mesin terkelola"
            description="Tidak ada jadwal perawatan aktif yang jatuh tempo hingga hari ini." />
    @else
        <x-ui.table>
            <x-slot:toolbar>
                <div>
                    <h2 class="text-[16px] font-semibold tracking-display text-ink-black">Perlu Dikerjakan</h2>
                    <p class="text-[12px] text-muted-gray">{{ $jatuhTempo->count() }} jadwal perawatan menunggu konfirmasi.</p>
                </div>
                <x-ui.badge variant="accent">{{ $jatuhTempo->count() }} Jatuh Tempo</x-ui.badge>
            </x-slot:toolbar>

            <x-slot:head>
                <th class="px-6 py-3.5">Tugas Perawatan</th>
                <th class="px-6 py-3.5">Tanggal Jadwal</th>
                <th class="px-6 py-3.5">Status</th>
                <th class="px-6 py-3.5 text-right">Aksi</th>
            </x-slot:head>

            @foreach ($jatuhTempo as $item)
                @php
                    $tgl = \Illuminate\Support\Carbon::parse($item->tanggal_berikutnya);
                    $lewatHari = (int) $tgl->diffInDays(today(), false);
                @endphp
                <tr class="hover:bg-canvas-mist/40 transition-colors">
                    <td class="px-6 py-4 font-medium text-ink-black">{{ $item->tugas }}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-slate-ink">
                        {{ $tgl->locale('id')->translatedFormat('d M Y') }}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        @if ($lewatHari > 0)
                            <x-ui.badge variant="dark">Terlambat {{ $lewatHari }} hari</x-ui.badge>
                        @else
                            <x-ui.badge variant="accent">Jatuh Tempo Hari Ini</x-ui.badge>
                        @endif
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-right">
                        <div class="inline-flex items-center justify-end gap-2">
                            <x-ui.button href="{{ route('keuangan.perawatan.riwayat', $item->id) }}" variant="ghost" size="sm">
                                Riwayat
                            </x-ui.button>
                            <x-ui.button href="{{ route('keuangan.perawatan.create', $item->id) }}" variant="primary" size="sm">
                                Konfirmasi Selesai
                            </x-ui.button>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif
@endsection
