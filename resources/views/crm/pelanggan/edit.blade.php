@extends('layouts.app')

@section('title', 'Ubah Pelanggan — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Akun & CRM · Data Pelanggan"
        title="ubah pelanggan"
        subtitle="Perbarui kontak, jenis pelanggan, alamat, atau lengkapi asal sumber informasi {{ $pelanggan->nama }}."
        :back-url="route('crm.pelanggan.index')"
        back-label="Kembali ke Data Pelanggan">
        <x-slot:actions>
            @if ($pelanggan->user_id)
                <x-ui.badge variant="accent">Terhubung Akun Daring</x-ui.badge>
            @else
                <x-ui.badge variant="outline">Pelanggan Walk-in</x-ui.badge>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card class="max-w-[680px]" padding="lg">
        <form method="POST" action="{{ route('crm.pelanggan.update', $pelanggan) }}" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-ui.input
                    name="nama"
                    label="Nama Pelanggan"
                    :value="$pelanggan->nama"
                    required
                    maxlength="100" />

                <x-ui.select name="jenis" label="Jenis Pelanggan" required>
                    @foreach (['individu' => 'Individu', 'institusi' => 'Institusi', 'reseller' => 'Reseller'] as $val => $lbl)
                        <option value="{{ $val }}" @selected(old('jenis', $pelanggan->jenis) === $val)>{{ $lbl }}</option>
                    @endforeach
                </x-ui.select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-ui.input
                    name="no_hp"
                    label="Nomor HP / WhatsApp"
                    type="tel"
                    maxlength="20"
                    :value="$pelanggan->no_hp" />

                <x-ui.select name="sumber_info_id" label="Sumber Informasi">
                    <option value="">-- Belum diketahui --</option>
                    @foreach ($sumberInfo as $s)
                        <option value="{{ $s->id }}" @selected((string) old('sumber_info_id', $pelanggan->sumber_info_id) === (string) $s->id)>
                            {{ $s->nama }}
                        </option>
                    @endforeach
                </x-ui.select>
            </div>

            <x-ui.textarea
                name="alamat"
                label="Alamat"
                rows="3"
                :value="$pelanggan->alamat" />

            <div class="pt-5 border-t border-faint-border flex flex-wrap items-center justify-between gap-3">
                <x-ui.button href="{{ route('crm.pelanggan.index') }}" variant="secondary">Batal</x-ui.button>
                <x-ui.button type="submit" variant="primary">Simpan Perubahan</x-ui.button>
            </div>
        </form>
    </x-ui.card>
@endsection
