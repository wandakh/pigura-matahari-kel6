@extends('layouts.app')

@section('title', 'Kelola Promosi — Pigura Matahari')

@section('content')
@php
    $hariIni = today()->toDateString();

    $formatPeriode = function ($mulai, $selesai): string {
        if (! $mulai && ! $selesai) {
            return 'Tanpa batas waktu';
        }
        $fmt = fn ($tgl) => \Carbon\Carbon::parse($tgl)->locale('id')->translatedFormat('d M Y');
        if ($mulai && $selesai) {
            return $fmt($mulai) . ' – ' . $fmt($selesai);
        }
        return $mulai ? 'Mulai ' . $fmt($mulai) : 'Hingga ' . $fmt($selesai);
    };

    $statusBerlaku = function ($item) use ($hariIni): array {
        if (! $item->aktif) {
            return ['label' => 'Nonaktif', 'variant' => 'neutral'];
        }
        if ($item->mulai && $item->mulai > $hariIni) {
            return ['label' => 'Terjadwal', 'variant' => 'outline'];
        }
        if ($item->selesai && $item->selesai < $hariIni) {
            return ['label' => 'Berakhir', 'variant' => 'neutral'];
        }
        return ['label' => 'Berlangsung', 'variant' => 'accent'];
    };
@endphp

    <x-ui.page-header
        eyebrow="Akun & CRM · Khusus Pemilik"
        title="kelola promosi"
        subtitle="Buat, jadwalkan periode berlaku, atau nonaktifkan penawaran khusus untuk pelanggan Pigura Matahari.">
        <x-slot:actions>
            <x-ui.button href="{{ route('crm.promosi-aktif') }}" variant="secondary">
                Lihat Halaman Promosi Aktif
            </x-ui.button>
            <x-ui.button href="{{ route('crm.promosi.create') }}" variant="primary">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                <span>Buat Promosi</span>
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($promosi->isEmpty())
        <x-ui.empty-state
            title="Belum ada promosi"
            description="Buat promosi pertama untuk menampilkan penawaran khusus pada halaman Promosi Aktif pelanggan.">
            <x-slot:action>
                <x-ui.button href="{{ route('crm.promosi.create') }}" variant="primary">
                    Buat Promosi Pertama
                </x-ui.button>
            </x-slot:action>
        </x-ui.empty-state>
    @else
        <x-ui.table>
            <x-slot:toolbar>
                <p class="text-[15px] font-medium tracking-body text-ink-black">Daftar Promosi</p>
                <p class="text-[12px] tracking-body-sm text-muted-gray">
                    Menampilkan {{ $promosi->count() }} dari {{ $promosi->total() }} promosi
                </p>
            </x-slot:toolbar>

            <x-slot:head>
                <th class="px-6 py-3.5">Judul &amp; Ringkasan</th>
                <th class="px-6 py-3.5">Potongan &amp; Berlaku</th>
                <th class="px-6 py-3.5">Periode</th>
                <th class="px-6 py-3.5">Status</th>
                <th class="px-6 py-3.5 text-right">Aksi</th>
            </x-slot:head>

            @foreach ($promosi as $item)
                @php $st = $statusBerlaku($item); @endphp
                <tr class="hover:bg-canvas-mist/40 transition-colors">
                    <td class="px-6 py-4">
                        <p class="text-[15px] font-medium tracking-body text-ink-black">{{ $item->judul }}</p>
                        @if ($item->isi)
                            <p class="mt-0.5 text-[12px] tracking-body-sm text-muted-gray line-clamp-1 max-w-[380px]">
                                {{ $item->isi }}
                            </p>
                        @endif
                        @if ($item->pembuat)
                            <p class="mt-1 text-[11px] tracking-body-sm text-muted-gray/80">
                                Dibuat oleh {{ $item->pembuat->nama }}
                            </p>
                        @endif
                    </td>

                    <td class="px-6 py-4 whitespace-nowrap">
                        <x-ui.badge :variant="$item->nilai_potongan > 0 ? 'accent' : 'neutral'">{{ $item->labelPotongan() }}</x-ui.badge>
                        <p class="mt-1 text-[12px] text-muted-gray">{{ $item->labelCakupan() }}</p>
                    </td>

                    <td class="px-6 py-4 whitespace-nowrap text-[14px] tracking-body text-slate-ink">
                        {{ $formatPeriode($item->mulai, $item->selesai) }}
                    </td>

                    <td class="px-6 py-4 whitespace-nowrap">
                        <x-ui.badge :variant="$st['variant']">{{ $st['label'] }}</x-ui.badge>
                    </td>

                    <td class="px-6 py-4 whitespace-nowrap text-right">
                        <div class="inline-flex items-center justify-end gap-2">
                            <x-ui.button href="{{ route('crm.promosi.edit', $item) }}" variant="secondary" size="sm">
                                Ubah
                            </x-ui.button>

                            <form method="POST" action="{{ route('crm.promosi.toggle', $item) }}" class="inline">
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

            @if ($promosi->hasPages())
                <x-slot:footer>
                    {{ $promosi->links('components.ui.pagination') }}
                </x-slot:footer>
            @endif
        </x-ui.table>
    @endif
@endsection
