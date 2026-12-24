@extends('layouts.app')

@section('title', 'Riwayat Perawatan — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Riwayat Perawatan Mesin"
        :title="$jadwal->tugas"
        :subtitle="'Interval setiap ' . $jadwal->interval_hari . ' hari · Jadwal berikutnya: ' . \Illuminate\Support\Carbon::parse($jadwal->tanggal_berikutnya)->locale('id')->translatedFormat('d M Y')"
        :back-url="route('keuangan.perawatan.index')"
        back-label="Kembali ke Perawatan">
        @if ($jadwal->aktif)
            <x-slot:actions>
                <x-ui.button href="{{ route('keuangan.perawatan.create', $jadwal) }}" variant="primary">
                    Konfirmasi Pelaksanaan
                </x-ui.button>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    @if ($riwayat->isEmpty())
        <x-ui.empty-state
            title="Belum ada riwayat perawatan"
            description="Catatan pelaksanaan perawatan untuk jadwal ini akan muncul setelah staf melakukan konfirmasi." />
    @else
        <x-ui.table>
            <x-slot:head>
                <th class="px-6 py-3.5">Tanggal Dilaksanakan</th>
                <th class="px-6 py-3.5">Dikonfirmasi Oleh</th>
                <th class="px-6 py-3.5">Catatan</th>
            </x-slot:head>

            @foreach ($riwayat as $row)
                <tr class="hover:bg-canvas-mist/40 transition-colors">
                    <td class="px-6 py-4 whitespace-nowrap font-medium text-ink-black">
                        {{ \Illuminate\Support\Carbon::parse($row->tanggal_dilaksanakan)->locale('id')->translatedFormat('d M Y') }}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-slate-ink">
                        {{ $row->pengonfirmasi?->nama ?? '—' }}
                    </td>
                    <td class="px-6 py-4 text-ink-black">
                        {{ $row->catatan ?: '—' }}
                    </td>
                </tr>
            @endforeach

            @if ($riwayat->hasPages())
                <x-slot:footer>
                    {{ $riwayat->links('components.ui.pagination') }}
                </x-slot:footer>
            @endif
        </x-ui.table>
    @endif
@endsection
