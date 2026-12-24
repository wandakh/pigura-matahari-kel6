@extends('layouts.app')

@section('title', 'Ubah Pigura ' . $piguraStandar->ukuran . ' — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Stok & Pengadaan · Pigura Standar"
        title="ubah ukuran {{ $piguraStandar->ukuran }}"
        subtitle="Atur tambahan biaya ukuran standar dan batas minimum peringatan stok. Total harga satuan pesanan standar adalah harga model pigura + biaya ukuran ini."
        :back-url="route('stok.pigura-standar.index')"
        back-label="Kembali ke Pigura Standar" />

    <x-ui.card padding="lg">
        <form method="POST" action="{{ route('stok.pigura-standar.update', $piguraStandar) }}" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="rounded-[20px] bg-canvas-mist p-4 flex items-center justify-between">
                <span class="text-[13px] text-muted-gray">Stok Saat Ini (Read-only)</span>
                <span class="text-[16px] font-medium text-ink-black">{{ $piguraStandar->stok }} pcs</span>
            </div>

            <x-ui.input name="harga" label="Tambahan Biaya Ukuran (Rp)" type="number" min="0" step="100" :value="(int) $piguraStandar->harga" required hint="Ditambahkan ke harga model pigura saat pelanggan memesan ukuran ini (boleh 0 bila tidak ada biaya tambahan)." />
            <x-ui.input name="batas_minimum" label="Batas Minimum Stok" type="number" min="0" :value="$piguraStandar->batas_minimum" required hint="Peringatan stok menipis muncul bila stok ≤ batas ini." />

            <div class="pt-4 border-t border-faint-border flex flex-wrap items-center justify-between gap-3">
                <x-ui.button href="{{ route('stok.pigura-standar.index') }}" variant="secondary">Batal</x-ui.button>
                <x-ui.button type="submit" variant="primary">Simpan Perubahan</x-ui.button>
            </div>
        </form>
    </x-ui.card>
@endsection
