@extends('layouts.app')

@section('title', 'Tambah Bahan Baku — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Stok & Pengadaan · Bahan Baku"
        title="tambah bahan baku"
        subtitle="Stok awal bahan baku selalu dimulai dari 0 dan bertambah lewat penerimaan PO atau penyesuaian stok."
        :back-url="route('stok.bahan-baku.index')"
        back-label="Kembali ke Bahan Baku" />

    <x-ui.card class="max-w-[600px]" padding="lg">
        <form method="POST" action="{{ route('stok.bahan-baku.store') }}" class="space-y-5">
            @csrf
            <x-ui.input name="nama" label="Nama Bahan Baku" required maxlength="100" autofocus placeholder="Contoh: Lem Kayu, Paku Tembak" />
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-ui.input name="satuan" label="Satuan" required maxlength="20" placeholder="Contoh: boks, lembar, dus" />
                <x-ui.input name="batas_minimum" label="Batas Minimum" type="number" min="0" :value="0" required />
            </div>

            <div class="pt-4 border-t border-faint-border flex flex-wrap items-center justify-between gap-3">
                <x-ui.button href="{{ route('stok.bahan-baku.index') }}" variant="secondary">Batal</x-ui.button>
                <x-ui.button type="submit" variant="primary">Simpan Bahan Baku</x-ui.button>
            </div>
        </form>
    </x-ui.card>
@endsection
