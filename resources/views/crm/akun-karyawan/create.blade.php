@extends('layouts.app')

@section('title', 'Tambah Akun Karyawan — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Akun & CRM · Akun Karyawan"
        title="tambah karyawan"
        subtitle="Buat akun login baru dengan peran karyawan untuk operasional harian toko Pigura Matahari."
        :back-url="route('crm.akun-karyawan.index')"
        back-label="Kembali ke Akun Karyawan" />

    <x-ui.card class="max-w-[680px]" padding="lg">
        <form method="POST" action="{{ route('crm.akun-karyawan.store') }}" class="space-y-6">
            @csrf

            <div>
                <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Identitas Akun</h2>
                <p class="mt-1 text-[13px] tracking-body text-muted-gray">
                    Nama akan tampil pada riwayat pencatatan pesanan dan penerimaan barang.
                </p>

                <div class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-ui.input
                        name="nama"
                        label="Nama Lengkap"
                        required
                        maxlength="100"
                        autofocus
                        autocomplete="name"
                        placeholder="Contoh: Raka Pratama" />

                    <x-ui.input
                        name="username"
                        label="Username Login"
                        required
                        maxlength="50"
                        autocomplete="username"
                        placeholder="Contoh: raka_staf"
                        hint="Hanya huruf, angka, tanda hubung (-), atau garis bawah (_)." />
                </div>
            </div>

            <div class="pt-6 border-t border-faint-border">
                <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Kata Sandi Awal</h2>
                <p class="mt-1 text-[13px] tracking-body text-muted-gray">
                    Berikan kata sandi awal kepada karyawan; Anda dapat meresetnya kapan saja melalui halaman ubah akun.
                </p>

                <div class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-ui.input
                        name="password"
                        label="Kata Sandi"
                        type="password"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        placeholder="Minimal 8 karakter" />

                    <x-ui.input
                        name="password_confirmation"
                        label="Ulangi Kata Sandi"
                        type="password"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        placeholder="Ketik ulang kata sandi" />
                </div>
            </div>

            <div class="pt-5 border-t border-faint-border flex flex-wrap items-center justify-between gap-3">
                <x-ui.button href="{{ route('crm.akun-karyawan.index') }}" variant="secondary">
                    Batal
                </x-ui.button>
                <x-ui.button type="submit" variant="primary">
                    <span>Simpan Akun Karyawan</span>
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                </x-ui.button>
            </div>
        </form>
    </x-ui.card>
@endsection
