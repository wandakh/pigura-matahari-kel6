@extends('layouts.app')

@section('title', 'Ubah Sumber Info — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Akun & CRM · Sumber Info"
        title="ubah sumber info"
        subtitle="Perbarui nama saluran asal informasi pelanggan."
        :back-url="route('crm.sumber-info.index')"
        back-label="Kembali ke Sumber Info" />

    <x-ui.card class="max-w-[560px]" padding="lg">
        <form method="POST" action="{{ route('crm.sumber-info.update', $sumberInfo) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <x-ui.input
                name="nama"
                label="Nama Sumber Info"
                :value="$sumberInfo->nama"
                required
                maxlength="50"
                autofocus />

            <div class="pt-4 border-t border-faint-border flex flex-wrap items-center justify-between gap-3">
                <x-ui.button href="{{ route('crm.sumber-info.index') }}" variant="secondary">
                    Batal
                </x-ui.button>
                <x-ui.button type="submit" variant="primary">
                    Simpan Perubahan
                </x-ui.button>
            </div>
        </form>
    </x-ui.card>
@endsection
