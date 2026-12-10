@extends('layouts.app')

@section('title', 'Ubah Bahan Baku — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Stok & Pengadaan · Bahan Baku"
        title="ubah bahan baku"
        subtitle="Perbarui nama, satuan, atau batas minimum untuk {{ $bahanBaku->nama }}."
        :back-url="route('stok.bahan-baku.index')"
        back-label="Kembali ke Bahan Baku" />

    <x-ui.card class="max-w-[600px]" padding="lg">
        <form method="POST" action="{{ route('stok.bahan-baku.update', $bahanBaku) }}" class="space-y-5">
            @csrf
            @method('PUT')
            <x-ui.input name="nama" label="Nama Bahan Baku" :value="$bahanBaku->nama" required maxlength="100" />
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-ui.input name="satuan" label="Satuan" :value="$bahanBaku->satuan" required maxlength="20" />
                <x-ui.input name="batas_minimum" label="Batas Minimum" type="number" min="0" :value="$bahanBaku->batas_minimum" required />
            </div>

            <div class="pt-4 border-t border-faint-border flex flex-wrap items-center justify-between gap-3">
                <x-ui.button href="{{ route('stok.bahan-baku.index') }}" variant="secondary">Batal</x-ui.button>
                <x-ui.button type="submit" variant="primary">Simpan Perubahan</x-ui.button>
            </div>
        </form>
    </x-ui.card>
@endsection
