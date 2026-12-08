@extends('layouts.app')

@section('title', 'Buat Promosi — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Akun & CRM · Promosi"
        title="buat promosi"
        subtitle="Tambahkan penawaran khusus baru. Promosi yang aktif dalam periode tanggal hari ini akan tampil otomatis ke pelanggan."
        :back-url="route('crm.promosi.index')"
        back-label="Kembali ke Kelola Promosi" />

    <x-ui.card class="max-w-[720px]" padding="lg">
        <form method="POST" action="{{ route('crm.promosi.store') }}" class="space-y-6">
            @csrf

            <x-ui.input
                name="judul"
                label="Judul Promosi"
                required
                maxlength="150"
                autofocus
                placeholder="Contoh: Diskon 15% Bingkai Custom Akhir Bulan" />

            <x-ui.textarea
                name="isi"
                label="Detail &amp; Ketentuan Promosi"
                rows="4"
                placeholder="Jelaskan potongan harga, syarat minimal pemesanan, atau jenis bingkai yang termasuk dalam promo." />

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-ui.input
                    name="mulai"
                    label="Tanggal Mulai"
                    type="date"
                    hint="Kosongkan bila langsung berlaku." />

                <x-ui.input
                    name="selesai"
                    label="Tanggal Selesai"
                    type="date"
                    hint="Tidak boleh lebih awal dari tanggal mulai." />
            </div>

            <div class="pt-5 border-t border-faint-border flex flex-wrap items-center justify-between gap-3">
                <x-ui.button href="{{ route('crm.promosi.index') }}" variant="secondary">
                    Batal
                </x-ui.button>
                <x-ui.button type="submit" variant="primary">
                    <span>Simpan Promosi</span>
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                </x-ui.button>
            </div>
        </form>
    </x-ui.card>
@endsection
