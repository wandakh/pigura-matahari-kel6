@extends('layouts.app')

@section('title', 'Tambah Pelanggan — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Akun & CRM · Pelanggan Walk-in"
        title="tambah pelanggan"
        subtitle="Catat data pelanggan yang datang langsung ke toko tanpa akun login daring."
        :back-url="route('crm.pelanggan.index')"
        back-label="Kembali ke Data Pelanggan" />

    <x-ui.card class="max-w-[680px]" padding="lg">
        <form method="POST" action="{{ route('crm.pelanggan.store') }}" class="space-y-5">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-ui.input
                    name="nama"
                    label="Nama Pelanggan"
                    required
                    maxlength="100"
                    autofocus
                    placeholder="Contoh: Studio Foto Cahaya" />

                <x-ui.select name="jenis" label="Jenis Pelanggan" required>
                    <option value="individu" @selected(old('jenis', 'individu') === 'individu')>Individu</option>
                    <option value="institusi" @selected(old('jenis') === 'institusi')>Institusi</option>
                    <option value="reseller" @selected(old('jenis') === 'reseller')>Reseller</option>
                </x-ui.select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-ui.input
                    name="no_hp"
                    label="Nomor HP / WhatsApp"
                    type="tel"
                    maxlength="20"
                    placeholder="Contoh: 081234567890" />

                <x-ui.select name="sumber_info_id" label="Sumber Informasi">
                    <option value="">-- Belum diketahui --</option>
                    @foreach ($sumberInfo as $s)
                        <option value="{{ $s->id }}" @selected((string) old('sumber_info_id') === (string) $s->id)>
                            {{ $s->nama }}
                        </option>
                    @endforeach
                </x-ui.select>
            </div>

            <x-ui.textarea
                name="alamat"
                label="Alamat"
                rows="3"
                placeholder="Alamat rumah, instansi, atau toko pelanggan" />

            <div class="pt-5 border-t border-faint-border flex flex-wrap items-center justify-between gap-3">
                <x-ui.button href="{{ route('crm.pelanggan.index') }}" variant="secondary">Batal</x-ui.button>
                <x-ui.button type="submit" variant="primary">Simpan Pelanggan</x-ui.button>
            </div>
        </form>
    </x-ui.card>
@endsection
