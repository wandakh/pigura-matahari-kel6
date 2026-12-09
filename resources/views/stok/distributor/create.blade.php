@extends('layouts.app')

@section('title', 'Tambah Distributor — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Stok & Pengadaan · Distributor"
        title="tambah distributor"
        subtitle="Catat informasi pemasok bahan baku atau bingkai standar."
        :back-url="route('stok.distributor.index')"
        back-label="Kembali ke Distributor" />

    <x-ui.card class="max-w-[600px]" padding="lg">
        <form method="POST" action="{{ route('stok.distributor.store') }}" class="space-y-5">
            @csrf
            <x-ui.input name="nama" label="Nama Distributor" required maxlength="100" autofocus placeholder="Contoh: Sumber Karya Frame" />
            <x-ui.input name="kontak" label="Nomor HP / WhatsApp" maxlength="50" placeholder="Contoh: 081234567890" />
            <x-ui.textarea name="alamat" label="Alamat" rows="3" placeholder="Alamat lengkap distributor" />

            <div class="pt-4 border-t border-faint-border flex flex-wrap items-center justify-between gap-3">
                <x-ui.button href="{{ route('stok.distributor.index') }}" variant="secondary">Batal</x-ui.button>
                <x-ui.button type="submit" variant="primary">Simpan Distributor</x-ui.button>
            </div>
        </form>
    </x-ui.card>
@endsection
