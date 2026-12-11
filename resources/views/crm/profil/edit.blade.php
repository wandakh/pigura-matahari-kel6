@extends('layouts.app')

@section('title', 'Profil Saya — Pigura Matahari')

@section('content')
@php
    $user = auth()->user();
    $inisial = collect(explode(' ', trim($pelanggan->nama ?: ($user?->nama ?? 'P'))))
        ->filter()
        ->take(2)
        ->map(fn ($b) => mb_strtoupper(mb_substr($b, 0, 1)))
        ->implode('') ?: 'P';

    $labelJenis = match ($pelanggan->jenis) {
        'institusi' => 'Institusi',
        'reseller' => 'Reseller',
        default => 'Individu',
    };
@endphp

    <x-ui.page-header
        eyebrow="Pengaturan Akun Pelanggan"
        title="profil saya"
        subtitle="Perbarui nama, nomor kontak, alamat pengantaran, serta kata sandi akun Anda." />

    <!-- 2-Column Profile Layout -->
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left Identity Card (Surface Level 3 Dark Card) -->
        <aside class="lg:col-span-4 space-y-5">
            <x-ui.card variant="dark" padding="md">
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 rounded-full bg-pure-white/12 border border-pure-white/15 flex items-center justify-center text-[18px] font-medium tracking-display text-pure-white shrink-0">
                        {{ $inisial }}
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-[18px] font-medium tracking-display text-pure-white truncate">
                            {{ $pelanggan->nama }}
                        </h2>
                        <p class="text-[13px] tracking-body text-pure-white/60 truncate">
                            {{ '@' . $user->username }}
                        </p>
                    </div>
                </div>

                <div class="mt-6 pt-5 border-t border-pure-white/12 space-y-3 text-[13px] tracking-body">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-pure-white/55">Jenis Pelanggan</span>
                        <span class="rounded-full bg-pure-white/12 px-3 py-1 text-[12px] text-pure-white">{{ $labelJenis }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-pure-white/55 shrink-0">Email</span>
                        <span class="text-pure-white truncate">{{ $user->email ?: 'Belum diisi' }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-pure-white/55">Nomor HP</span>
                        <span class="text-pure-white">{{ $pelanggan->no_hp ?: 'Belum diisi' }}</span>
                    </div>
                    @if ($user->created_at)
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-pure-white/55">Terdaftar Sejak</span>
                            <span class="text-pure-white">{{ $user->created_at->locale('id')->translatedFormat('d M Y') }}</span>
                        </div>
                    @endif
                </div>

                <div class="mt-7 flex flex-col gap-2">
                    @if (\Illuminate\Support\Facades\Route::has('pesanan.saya.index'))
                        <a href="{{ route('pesanan.saya.index') }}" class="w-full text-center rounded-full bg-pure-white/12 hover:bg-pure-white/20 px-4 py-2.5 text-[13px] font-medium tracking-body text-pure-white transition">
                            Lihat Pesanan Saya
                        </a>
                    @endif
                    @if (\Illuminate\Support\Facades\Route::has('crm.katalog'))
                        <a href="{{ route('crm.katalog') }}" class="w-full text-center rounded-full border border-pure-white/15 hover:bg-pure-white/10 px-4 py-2.5 text-[13px] tracking-body text-pure-white/85 transition">
                            Jelajahi Katalog
                        </a>
                    @endif
                </div>
            </x-ui.card>
        </aside>

        <!-- Right Editable Form Card -->
        <x-ui.card class="lg:col-span-8" padding="lg">
            <form method="POST" action="{{ route('crm.profil.update') }}" class="space-y-8">
                @csrf
                @method('PUT')

                <!-- Data Diri -->
                <div>
                    <h2 class="text-[18px] font-semibold tracking-display text-ink-black">
                        Informasi Pribadi
                    </h2>
                    <p class="mt-1 text-[13px] tracking-body text-muted-gray">
                        Data ini digunakan saat Anda mengajukan pesanan bingkai di Pigura Matahari.
                    </p>

                    <div class="mt-6 space-y-5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <x-ui.input
                                name="nama"
                                label="Nama Lengkap"
                                :value="$pelanggan->nama"
                                required
                                maxlength="100"
                                autocomplete="name" />

                            <x-ui.input
                                id="username_readonly"
                                name="username_readonly"
                                label="Username (tetap)"
                                :value="$user->username"
                                disabled />
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <x-ui.input
                                name="email"
                                label="Alamat Email"
                                type="email"
                                :value="$user->email"
                                :required="$user->email !== null"
                                maxlength="150"
                                autocomplete="email"
                                placeholder="Contoh: budi@email.com"
                                hint="Isi kata sandi saat ini di bawah apabila mengubah alamat email." />

                            <x-ui.input
                                name="no_hp"
                                label="Nomor HP / WhatsApp"
                                type="tel"
                                maxlength="20"
                                autocomplete="tel"
                                :value="$pelanggan->no_hp"
                                placeholder="Contoh: 081234567890" />
                        </div>

                        <x-ui.textarea
                            name="alamat"
                            label="Alamat"
                            rows="3"
                            :value="$pelanggan->alamat"
                            placeholder="Alamat lengkap untuk pengiriman atau catatan pesanan" />
                    </div>
                </div>

                <!-- Ubah Kata Sandi (Opsional) -->
                <div class="pt-7 border-t border-faint-border">
                    <h2 class="text-[18px] font-semibold tracking-display text-ink-black">
                        Keamanan Kata Sandi
                    </h2>
                    <p class="mt-1 text-[13px] tracking-body text-muted-gray">
                        Isi kata sandi saat ini apabila Anda mengubah email atau ingin mengganti kata sandi.
                    </p>

                    <div class="mt-6 space-y-4">
                        <x-ui.input
                            name="password_lama"
                            label="Kata Sandi Saat Ini"
                            type="password"
                            autocomplete="current-password"
                            placeholder="Wajib diisi saat mengubah email atau kata sandi" />

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <x-ui.input
                                name="password"
                                label="Kata Sandi Baru"
                                type="password"
                                minlength="8"
                                autocomplete="new-password"
                                placeholder="Minimal 8 karakter (huruf & angka)" />

                            <x-ui.input
                                name="password_confirmation"
                                label="Konfirmasi Kata Sandi Baru"
                                type="password"
                                minlength="8"
                                autocomplete="new-password"
                                placeholder="Ketik ulang kata sandi baru" />
                        </div>
                    </div>
                </div>

                <!-- Submit Row -->
                <div class="pt-4 border-t border-faint-border flex flex-wrap items-center justify-between gap-3">
                    <x-ui.button href="{{ route('beranda') }}" variant="secondary">
                        Kembali ke Beranda
                    </x-ui.button>
                    <x-ui.button type="submit" variant="primary">
                        <span>Simpan Perubahan</span>
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </section>
@endsection
