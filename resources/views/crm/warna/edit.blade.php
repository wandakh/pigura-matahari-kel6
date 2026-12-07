@extends('layouts.app')

@section('title', 'Ubah Warna — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Model Pigura · {{ $modelPigura->nama }}"
        title="ubah warna"
        subtitle="Perbarui nama varian warna untuk model {{ $modelPigura->nama }}."
        :back-url="route('crm.model-pigura.warna.index', $modelPigura)"
        back-label="Kembali ke Daftar Warna" />

    <x-ui.card class="max-w-[560px]" padding="lg">
        <form method="POST" action="{{ route('crm.model-pigura.warna.update', [$modelPigura, $warna]) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <x-ui.input
                name="nama_warna"
                label="Nama Warna"
                :value="$warna->nama_warna"
                required
                maxlength="50"
                autofocus />

            <div class="pt-4 border-t border-faint-border flex flex-wrap items-center justify-between gap-3">
                <x-ui.button href="{{ route('crm.model-pigura.warna.index', $modelPigura) }}" variant="secondary">
                    Batal
                </x-ui.button>
                <x-ui.button type="submit" variant="primary">
                    Simpan Perubahan
                </x-ui.button>
            </div>
        </form>
    </x-ui.card>
@endsection
