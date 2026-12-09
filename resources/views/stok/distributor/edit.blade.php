@extends('layouts.app')

@section('title', 'Ubah Distributor — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Stok & Pengadaan · Distributor"
        title="ubah distributor"
        subtitle="Perbarui data kontak atau alamat {{ $distributor->nama }}."
        :back-url="route('stok.distributor.index')"
        back-label="Kembali ke Distributor" />

    <x-ui.card class="max-w-[600px]" padding="lg">
        <form method="POST" action="{{ route('stok.distributor.update', $distributor) }}" class="space-y-5">
            @csrf
            @method('PUT')
            <x-ui.input name="nama" label="Nama Distributor" :value="$distributor->nama" required maxlength="100" />
            <x-ui.input name="kontak" label="Nomor HP / WhatsApp" :value="$distributor->kontak" maxlength="50" />
            <x-ui.textarea name="alamat" label="Alamat" rows="3" :value="$distributor->alamat" />

            <div class="pt-4 border-t border-faint-border flex flex-wrap items-center justify-between gap-3">
                <x-ui.button href="{{ route('stok.distributor.index') }}" variant="secondary">Batal</x-ui.button>
                <x-ui.button type="submit" variant="primary">Simpan Perubahan</x-ui.button>
            </div>
        </form>
    </x-ui.card>
@endsection
