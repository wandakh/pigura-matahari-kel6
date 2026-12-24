@extends('layouts.app')

@section('title', 'Warna ' . $modelPigura->nama . ' — Pigura Matahari')

@section('content')
@php
    $swatchClass = function (string $namaWarna): string {
        $n = mb_strtolower(trim($namaWarna));

        return match (true) {
            str_contains($n, 'coklat tua') || str_contains($n, 'walnut') => 'bg-[#4a3222]',
            str_contains($n, 'coklat') || str_contains($n, 'kayu') || str_contains($n, 'jati') => 'bg-[#7a5236]',
            str_contains($n, 'natural') || str_contains($n, 'krem') || str_contains($n, 'beige') => 'bg-[#c7a47b]',
            str_contains($n, 'hitam') || str_contains($n, 'gelap') => 'bg-[#181818]',
            str_contains($n, 'putih') || str_contains($n, 'ivory') => 'bg-[#f5f5f2]',
            str_contains($n, 'abu') || str_contains($n, 'slate') => 'bg-[#7e8185]',
            str_contains($n, 'emas') || str_contains($n, 'gold') => 'bg-[#c49f54]',
            str_contains($n, 'perak') || str_contains($n, 'silver') => 'bg-[#b9bec2]',
            str_contains($n, 'merah') || str_contains($n, 'marun') => 'bg-[#7c3333]',
            str_contains($n, 'biru') || str_contains($n, 'navy') => 'bg-[#354f6b]',
            str_contains($n, 'hijau') || str_contains($n, 'sage') => 'bg-[#4c6652]',
            default => 'bg-[#665a54]',
        };
    };
@endphp

    <x-ui.page-header
        eyebrow="Model Pigura · Varian Warna"
        title="warna {{ mb_strtolower($modelPigura->nama) }}"
        subtitle="Kelola pilihan warna yang tersedia khusus untuk model {{ $modelPigura->nama }}. Nama warna harus unik dalam satu model."
        :back-url="route('crm.model-pigura.index')"
        back-label="Kembali ke Model Pigura">
        <x-slot:actions>
            <x-ui.button href="{{ route('crm.model-pigura.edit', $modelPigura) }}" variant="secondary">
                Ubah Info Model
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Form Tambah Warna -->
        <x-ui.card class="lg:col-span-5" padding="lg">
            <x-slot:header>
                <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Tambah Warna Baru</h2>
                <p class="mt-1 text-[13px] tracking-body text-muted-gray">
                    Tambahkan pilihan warna bingkai yang dapat dipilih saat pemesanan.
                </p>
            </x-slot:header>

            <form method="POST" action="{{ route('crm.model-pigura.warna.store', $modelPigura) }}" class="space-y-5">
                @csrf

                <x-ui.input
                    name="nama_warna"
                    label="Nama Warna"
                    required
                    maxlength="50"
                    autofocus
                    placeholder="Contoh: Coklat Tua, Natural, Hitam" />

                <x-ui.button type="submit" variant="primary" class="w-full">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                    <span>Tambah Warna</span>
                </x-ui.button>
            </form>
        </x-ui.card>

        <!-- Daftar Warna -->
        <div class="lg:col-span-7">
            @if ($warna->isEmpty())
                <x-ui.empty-state
                    title="Belum ada varian warna"
                    description="Tambahkan minimal satu warna di formulir sebelah kiri agar pelanggan dapat memilih warna saat memesan." />
            @else
                <x-ui.table>
                    <x-slot:toolbar>
                        <p class="text-[15px] font-medium tracking-body text-ink-black">Daftar Warna Tersedia</p>
                        <x-ui.badge variant="neutral">{{ $warna->count() }} warna</x-ui.badge>
                    </x-slot:toolbar>

                    <x-slot:head>
                        <th class="px-6 py-3.5">Warna</th>
                        <th class="px-6 py-3.5 text-right">Aksi</th>
                    </x-slot:head>

                    @foreach ($warna as $item)
                        <tr class="hover:bg-canvas-mist/40 transition-colors">
                            <td class="px-6 py-4">
                                <div class="inline-flex items-center gap-3">
                                    <span class="w-5 h-5 rounded-full border border-ink-black/15 shrink-0 {{ $swatchClass($item->nama_warna) }}"></span>
                                    <span class="text-[15px] font-medium tracking-body text-ink-black">{{ $item->nama_warna }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                <div class="inline-flex items-center justify-end gap-2">
                                    <x-ui.button href="{{ route('crm.model-pigura.warna.edit', [$modelPigura, $item]) }}" variant="secondary" size="sm">
                                        Ubah
                                    </x-ui.button>
                                    <form method="POST"
                                          action="{{ route('crm.model-pigura.warna.destroy', [$modelPigura, $item]) }}"
                                          data-confirm-title="Hapus Varian Warna?"
                                          data-confirm="Hapus warna {{ $item->nama_warna }} dari model {{ $modelPigura->nama }}? Warna yang sudah pernah dipesan tidak dapat dihapus."
                                          data-confirm-label="Hapus Warna"
                                          class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <x-ui.button type="submit" variant="danger" size="sm">
                                            Hapus
                                        </x-ui.button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @endif
        </div>
    </div>
@endsection
