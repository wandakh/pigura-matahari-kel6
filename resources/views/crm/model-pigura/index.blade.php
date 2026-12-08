@extends('layouts.app')

@section('title', 'Kelola Model Pigura — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Akun & CRM · Khusus Pemilik"
        title="model pigura"
        subtitle="Atur daftar model bingkai, foto katalog, harga dasar, status aktif, dan varian warna.">
        <x-slot:actions>
            <x-ui.button href="{{ route('crm.katalog') }}" variant="secondary">
                Lihat Katalog Pelanggan
            </x-ui.button>
            <x-ui.button href="{{ route('crm.model-pigura.create') }}" variant="primary">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                <span>Tambah Model</span>
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Filter Status Pills -->
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <nav class="flex flex-wrap items-center gap-2" aria-label="Filter status model pigura">
            @php $semuaAktif = $filter === null || ! in_array($filter, ['0', '1'], true); @endphp
            <a href="{{ route('crm.model-pigura.index') }}"
               @if($semuaAktif) aria-current="page" @endif
               class="rounded-full px-4 py-2 text-[14px] tracking-body transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-shop-violet {{ $semuaAktif ? 'bg-ink-black text-pure-white font-medium shadow-pill' : 'surface-pill text-ink-black hover:bg-canvas-mist' }}">
                Semua Model
            </a>
            <a href="{{ route('crm.model-pigura.index', ['aktif' => '1']) }}"
               @if($filter === '1') aria-current="page" @endif
               class="rounded-full px-4 py-2 text-[14px] tracking-body transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-shop-violet {{ $filter === '1' ? 'bg-ink-black text-pure-white font-medium shadow-pill' : 'surface-pill text-ink-black hover:bg-canvas-mist' }}">
                Aktif
            </a>
            <a href="{{ route('crm.model-pigura.index', ['aktif' => '0']) }}"
               @if($filter === '0') aria-current="page" @endif
               class="rounded-full px-4 py-2 text-[14px] tracking-body transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-shop-violet {{ $filter === '0' ? 'bg-ink-black text-pure-white font-medium shadow-pill' : 'surface-pill text-ink-black hover:bg-canvas-mist' }}">
                Nonaktif
            </a>
        </nav>

        <p class="text-[12px] tracking-body-sm text-muted-gray">
            Menampilkan {{ $models->count() }} dari {{ $models->total() }} model
        </p>
    </div>

    @if ($models->isEmpty())
        @php
            [$judulKosong, $deskripsiKosong] = match ($filter) {
                '0' => [
                    'Tidak ada model nonaktif',
                    'Semua model pigura Anda saat ini berstatus aktif dan tampil di katalog pelanggan.',
                ],
                '1' => [
                    'Tidak ada model aktif',
                    'Aktifkan kembali model dari daftar semua model, atau tambahkan model bingkai baru.',
                ],
                default => [
                    'Belum ada model pigura',
                    'Tambahkan model bingkai pertama agar tampil di katalog pelanggan.',
                ],
            };
        @endphp
        <x-ui.empty-state
            :title="$judulKosong"
            :description="$deskripsiKosong">
            <x-slot:action>
                @if (in_array($filter, ['0', '1'], true))
                    <x-ui.button href="{{ route('crm.model-pigura.index') }}" variant="secondary">
                        Lihat Semua Model
                    </x-ui.button>
                @endif
                @if ($filter !== '0')
                    <x-ui.button href="{{ route('crm.model-pigura.create') }}" variant="primary">
                        Tambah Model Pigura
                    </x-ui.button>
                @endif
            </x-slot:action>
        </x-ui.empty-state>
    @else
        <x-ui.table>
            <x-slot:head>
                <th class="px-6 py-3.5">Model Pigura</th>
                <th class="px-6 py-3.5">Harga Dasar</th>
                <th class="px-6 py-3.5">Varian Warna</th>
                <th class="px-6 py-3.5">Status</th>
                <th class="px-6 py-3.5 text-right">Aksi</th>
            </x-slot:head>

            @foreach ($models as $model)
                <tr class="hover:bg-canvas-mist/40 transition-colors">
                    <td class="px-6 py-4">
                        <div class="flex items-center gap-3.5">
                            <div class="w-12 h-12 rounded-[14px] bg-canvas-mist overflow-hidden flex items-center justify-center shrink-0">
                                @if ($model->foto)
                                    <img src="{{ asset('storage/' . $model->foto) }}"
                                         alt="{{ $model->nama }}"
                                         class="w-full h-full object-cover">
                                @else
                                    <svg class="w-5 h-5 text-muted-gray" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="4" width="16" height="16" rx="3"/><rect x="8" y="8" width="8" height="8" rx="1.5"/></svg>
                                @endif
                            </div>
                            <div class="min-w-0">
                                <p class="text-[15px] font-medium tracking-body text-ink-black">{{ $model->nama }}</p>
                                @if ($model->deskripsi)
                                    <p class="text-[12px] tracking-body-sm text-muted-gray truncate max-w-[300px]">
                                        {{ $model->deskripsi }}
                                    </p>
                                @endif
                            </div>
                        </div>
                    </td>

                    <td class="px-6 py-4 whitespace-nowrap text-[15px] tracking-body text-ink-black">
                        Rp {{ number_format($model->harga, 0, ',', '.') }}
                    </td>

                    <td class="px-6 py-4 whitespace-nowrap">
                        <a href="{{ route('crm.model-pigura.warna.index', $model) }}"
                           class="inline-flex items-center gap-1.5 surface-pill px-3.5 py-1.5 text-[12px] font-medium tracking-body-sm text-ink-black hover:bg-canvas-mist transition">
                            <span>{{ $model->warna_count }} warna</span>
                            <svg class="w-3.5 h-3.5 text-muted-gray" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m9 6 6 6-6 6"/></svg>
                        </a>
                    </td>

                    <td class="px-6 py-4 whitespace-nowrap">
                        @if ($model->aktif)
                            <x-ui.badge variant="accent">Aktif</x-ui.badge>
                        @else
                            <x-ui.badge variant="neutral">Nonaktif</x-ui.badge>
                        @endif
                    </td>

                    <td class="px-6 py-4 whitespace-nowrap text-right">
                        <div class="inline-flex items-center justify-end gap-2">
                            <x-ui.button href="{{ route('crm.model-pigura.edit', $model) }}" variant="secondary" size="sm">
                                Ubah
                            </x-ui.button>

                            <form method="POST" action="{{ route('crm.model-pigura.aktif', $model) }}" class="inline">
                                @csrf
                                @method('PATCH')
                                <x-ui.button type="submit" variant="ghost" size="sm">
                                    {{ $model->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                </x-ui.button>
                            </form>
                        </div>
                    </td>
                </tr>
            @endforeach

            @if ($models->hasPages())
                <x-slot:footer>
                    {{ $models->links('components.ui.pagination') }}
                </x-slot:footer>
            @endif
        </x-ui.table>
    @endif
@endsection
