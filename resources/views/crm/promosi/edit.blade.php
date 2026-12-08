@extends('layouts.app')

@section('title', 'Ubah Promosi — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Akun & CRM · Promosi"
        title="ubah promosi"
        subtitle="Perbarui judul, rincian penawaran, atau periode berlaku promosi."
        :back-url="route('crm.promosi.index')"
        back-label="Kembali ke Kelola Promosi" />

    <x-ui.card class="max-w-[720px]" padding="lg">
        <form method="POST" action="{{ route('crm.promosi.update', $promosi) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <x-ui.input
                name="judul"
                label="Judul Promosi"
                :value="$promosi->judul"
                required
                maxlength="150" />

            <x-ui.textarea
                name="isi"
                label="Detail &amp; Ketentuan Promosi"
                rows="4"
                :value="$promosi->isi" />

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-ui.input
                    name="mulai"
                    label="Tanggal Mulai"
                    type="date"
                    :value="$promosi->mulai"
                    hint="Kosongkan bila tanpa batas awal." />

                <x-ui.input
                    name="selesai"
                    label="Tanggal Selesai"
                    type="date"
                    :value="$promosi->selesai"
                    hint="Tidak boleh lebih awal dari tanggal mulai." />
            </div>

            <div class="pt-5 border-t border-faint-border flex flex-wrap items-center justify-between gap-3">
                <x-ui.button href="{{ route('crm.promosi.index') }}" variant="secondary">
                    Batal
                </x-ui.button>
                <x-ui.button type="submit" variant="primary">
                    Simpan Perubahan
                </x-ui.button>
            </div>
        </form>
    </x-ui.card>
@endsection
