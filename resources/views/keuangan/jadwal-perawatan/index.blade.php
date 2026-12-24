@extends('layouts.app')

@section('title', 'Jadwal Perawatan Mesin — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Keuangan & Perawatan"
        title="jadwal perawatan"
        subtitle="Kelola jadwal perawatan berkala mesin bengkel. Jadwal yang tidak dipakai cukup dinonaktifkan agar riwayat tetap terjaga.">
        <x-slot:actions>
            <x-ui.button href="{{ route('keuangan.perawatan.index') }}" variant="secondary">
                Jatuh Tempo
            </x-ui.button>
            <x-ui.button href="{{ route('keuangan.jadwal-perawatan.create') }}" variant="primary">
                + Tambah Jadwal
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($jadwal->isEmpty())
        <x-ui.empty-state
            title="Belum ada jadwal perawatan"
            description="Tambahkan jadwal perawatan berkala agar staf mendapat pengingat otomatis saat jatuh tempo.">
            <x-slot:action>
                <x-ui.button href="{{ route('keuangan.jadwal-perawatan.create') }}" variant="primary">
                    Tambah Jadwal Pertama
                </x-ui.button>
            </x-slot:action>
        </x-ui.empty-state>
    @else
        <x-ui.table>
            <x-slot:head>
                <th class="px-6 py-3.5">Tugas Perawatan</th>
                <th class="px-6 py-3.5">Interval</th>
                <th class="px-6 py-3.5">Jadwal Berikutnya</th>
                <th class="px-6 py-3.5">Status</th>
                <th class="px-6 py-3.5 text-right">Aksi</th>
            </x-slot:head>

            @foreach ($jadwal as $item)
                @php
                    $tgl = \Illuminate\Support\Carbon::parse($item->tanggal_berikutnya);
                    $jatuhTempo = $item->aktif && $tgl->lte(today());
                @endphp
                <tr class="hover:bg-canvas-mist/40 transition-colors">
                    <td class="px-6 py-4 font-medium text-ink-black">{{ $item->tugas }}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-slate-ink">Setiap {{ $item->interval_hari }} hari</td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="font-medium text-ink-black">{{ $tgl->locale('id')->translatedFormat('d M Y') }}</span>
                        @if ($jatuhTempo)
                            <span class="ml-2"><x-ui.badge variant="accent">Jatuh Tempo</x-ui.badge></span>
                        @endif
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <x-ui.badge :variant="$item->aktif ? 'dark' : 'neutral'">
                            {{ $item->aktif ? 'Aktif' : 'Nonaktif' }}
                        </x-ui.badge>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-right">
                        <div class="inline-flex items-center justify-end gap-2">
                            @if ($item->aktif)
                                <x-ui.button href="{{ route('keuangan.perawatan.create', $item) }}" variant="primary" size="sm">
                                    Konfirmasi
                                </x-ui.button>
                            @endif
                            <x-ui.button href="{{ route('keuangan.perawatan.riwayat', $item) }}" variant="ghost" size="sm">
                                Riwayat
                            </x-ui.button>
                            <x-ui.button href="{{ route('keuangan.jadwal-perawatan.edit', $item) }}" variant="secondary" size="sm">
                                Ubah
                            </x-ui.button>
                            <form method="POST" action="{{ route('keuangan.jadwal-perawatan.aktif', $item) }}" class="inline">
                                @csrf
                                @method('PATCH')
                                <x-ui.button type="submit" variant="ghost" size="sm">
                                    {{ $item->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                </x-ui.button>
                            </form>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif
@endsection
