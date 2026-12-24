@extends('layouts.app')

@section('title', 'Data Pelanggan — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Akun & CRM · Staf & Pemilik"
        title="data pelanggan"
        subtitle="Kelola data pelanggan individu, institusi, dan reseller (baik yang mendaftar akun daring maupun pelanggan walk-in di toko).">
        <x-slot:actions>
            <x-ui.button href="{{ route('crm.pelanggan.create') }}" variant="primary">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                <span>Tambah Pelanggan Walk-in</span>
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Signature 9999px Search Bar (DESIGN.md) -->
    <form method="GET" action="{{ route('crm.pelanggan.index') }}" role="search" aria-label="Cari data pelanggan" class="mb-6 flex flex-col sm:flex-row sm:items-center gap-3">
        <div class="flex-1 max-w-[560px] rounded-full bg-pure-white border border-ink-black/10 p-1 pl-5 flex items-center gap-2 shadow-pill focus-within:border-ink-black/30 transition-colors">
            <label for="q" class="sr-only">Cari nama pelanggan atau nomor HP</label>
            <input id="q"
                   name="q"
                   type="search"
                   value="{{ $q }}"
                   placeholder="Cari nama pelanggan atau nomor HP..."
                   class="w-full bg-transparent text-[15px] tracking-body text-ink-black placeholder:text-muted-gray focus:outline-none py-2">
            <button type="submit"
                    aria-label="Cari pelanggan"
                    class="w-11 h-11 rounded-full bg-ink-black hover:bg-slate-ink text-pure-white flex items-center justify-center shrink-0 transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-shop-violet">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
            </button>
        </div>

        @if ($q !== '')
            <x-ui.button href="{{ route('crm.pelanggan.index') }}" variant="secondary" size="sm">
                Reset Pencarian
            </x-ui.button>
        @endif
    </form>

    @if ($pelanggan->isEmpty())
        @php
            $pesanKosong = $q !== ''
                ? "Tidak ada pelanggan yang cocok dengan kata kunci '{$q}'."
                : 'Tambahkan data pelanggan walk-in pertama untuk memudahkan pencatatan pesanan.';
        @endphp
        <x-ui.empty-state
            title="Data pelanggan tidak ditemukan"
            :description="$pesanKosong">
            <x-slot:action>
                @if ($q !== '')
                    <x-ui.button href="{{ route('crm.pelanggan.index') }}" variant="secondary">Reset Pencarian</x-ui.button>
                @endif
                <x-ui.button href="{{ route('crm.pelanggan.create') }}" variant="primary">Tambah Pelanggan</x-ui.button>
            </x-slot:action>
        </x-ui.empty-state>
    @else
        <x-ui.table>
            <x-slot:toolbar>
                <p class="text-[15px] font-medium tracking-body text-ink-black">Daftar Pelanggan</p>
                <p class="text-[12px] tracking-body-sm text-muted-gray">
                    Menampilkan {{ $pelanggan->count() }} dari {{ $pelanggan->total() }} pelanggan
                </p>
            </x-slot:toolbar>

            <x-slot:head>
                <th class="px-6 py-3.5">Pelanggan</th>
                <th class="px-6 py-3.5">Jenis &amp; Akun</th>
                <th class="px-6 py-3.5">Kontak</th>
                <th class="px-6 py-3.5">Sumber Info</th>
                <th class="px-6 py-3.5 text-right">Aksi</th>
            </x-slot:head>

            @foreach ($pelanggan as $item)
                <tr class="hover:bg-canvas-mist/40 transition-colors">
                    <td class="px-6 py-4">
                        <p class="text-[15px] font-medium tracking-body text-ink-black">{{ $item->nama }}</p>
                        @if ($item->alamat)
                            <p class="text-[12px] tracking-body-sm text-muted-gray truncate max-w-[260px]">
                                {{ $item->alamat }}
                            </p>
                        @endif
                    </td>

                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <x-ui.badge :variant="$item->jenis === 'reseller' ? 'dark' : 'neutral'">
                                {{ ucfirst($item->jenis) }}
                            </x-ui.badge>
                            @if ($item->user_id)
                                <x-ui.badge variant="accent">Akun Daring</x-ui.badge>
                            @else
                                <x-ui.badge variant="outline">Walk-in</x-ui.badge>
                            @endif
                        </div>
                    </td>

                    <td class="px-6 py-4 whitespace-nowrap text-slate-ink">
                        {{ $item->no_hp ?: '-' }}
                    </td>

                    <td class="px-6 py-4 whitespace-nowrap text-muted-gray">
                        {{ $item->sumberInfo?->nama ?? 'Belum dicatat' }}
                    </td>

                    <td class="px-6 py-4 whitespace-nowrap text-right">
                        <x-ui.button href="{{ route('crm.pelanggan.edit', $item) }}" variant="secondary" size="sm">
                            Ubah
                        </x-ui.button>
                    </td>
                </tr>
            @endforeach

            @if ($pelanggan->hasPages())
                <x-slot:footer>
                    {{ $pelanggan->links('components.ui.pagination') }}
                </x-slot:footer>
            @endif
        </x-ui.table>
    @endif
@endsection
