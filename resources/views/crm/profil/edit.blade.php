@extends('layouts.app')

@section('title', 'Profil Saya — Pigura Matahari')

@section('content')
@php
    $user = auth()->user();
    $inisial = collect(explode(' ', trim($pelanggan->nama ?: ($user?->nama ?? 'P'))))
        ->filter()
        ->take(2)
        ->map(fn ($b) => mb_strtoupper(mb_substr($b, 0, 1)))
        ->implode('');

    $labelJenis = match ($pelanggan->jenis) {
        'institusi' => 'Institusi',
        'reseller' => 'Reseller',
        default => 'Individu',
    };
@endphp

<!-- Header Band -->
<section class="pt-4 pb-8 md:pt-6 md:pb-10">
    <span class="inline-flex items-center gap-2 surface-pill px-4 py-1.5 text-[12px] tracking-body-sm text-muted-gray">
        <span class="w-1.5 h-1.5 rounded-full bg-shop-violet"></span>
        <span>Pengaturan Akun Pelanggan</span>
    </span>
    <h1 class="mt-4 text-[34px] sm:text-[42px] font-medium tracking-[-0.055em] leading-[1.06] text-ink-black">
        profil saya<span class="text-shop-violet">.</span>
    </h1>
    <p class="mt-3 text-[16px] tracking-body-lg text-muted-gray max-w-[540px] leading-[1.45]">
        Perbarui nama, nomor kontak, alamat pengantaran, serta kata sandi akun Anda.
    </p>
</section>

<!-- 2-Column Profile Layout -->
<section class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <!-- Left Identity Card (Surface Level 3 Dark Card) -->
    <aside class="lg:col-span-4 space-y-5">
        <div class="bg-ink-black text-pure-white rounded-[28px] shadow-card p-7">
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
        </div>
    </aside>

    <!-- Right Editable Form Card (28px White Surface, Dual-Layer Soft Shadow, Zero Border) -->
    <div class="lg:col-span-8 surface-card p-7 sm:p-10">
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
                        <div>
                            <label for="nama" class="block text-[13px] font-medium tracking-body text-ink-black mb-2 pl-2">
                                Nama Lengkap
                            </label>
                            <input id="nama"
                                   name="nama"
                                   type="text"
                                   maxlength="100"
                                   required
                                   value="{{ old('nama', $pelanggan->nama) }}"
                                   class="w-full rounded-full bg-pure-white border border-ink-black/12 px-5 py-3 text-[15px] tracking-body text-ink-black placeholder:text-muted-gray focus:border-ink-black focus:outline-none transition-colors">
                            @error('nama')
                                <p class="mt-1.5 pl-2 text-[12px] tracking-body-sm text-slate-ink">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="username_readonly" class="block text-[13px] font-medium tracking-body text-muted-gray mb-2 pl-2">
                                Username (tidak dapat diubah)
                            </label>
                            <input id="username_readonly"
                                   type="text"
                                   value="{{ $user->username }}"
                                   disabled
                                   class="w-full rounded-full bg-canvas-mist border border-faint-border px-5 py-3 text-[15px] tracking-body text-muted-gray cursor-not-allowed">
                        </div>
                    </div>

                    <div>
                        <label for="no_hp" class="block text-[13px] font-medium tracking-body text-ink-black mb-2 pl-2">
                            Nomor HP / WhatsApp
                        </label>
                        <input id="no_hp"
                               name="no_hp"
                               type="tel"
                               maxlength="20"
                               value="{{ old('no_hp', $pelanggan->no_hp) }}"
                               placeholder="Contoh: 081234567890"
                               class="w-full rounded-full bg-pure-white border border-ink-black/12 px-5 py-3 text-[15px] tracking-body text-ink-black placeholder:text-muted-gray focus:border-ink-black focus:outline-none transition-colors">
                        @error('no_hp')
                            <p class="mt-1.5 pl-2 text-[12px] tracking-body-sm text-slate-ink">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="alamat" class="block text-[13px] font-medium tracking-body text-ink-black mb-2 pl-2">
                            Alamat
                        </label>
                        <textarea id="alamat"
                                  name="alamat"
                                  rows="3"
                                  placeholder="Alamat lengkap untuk pengiriman atau catatan pesanan"
                                  class="w-full rounded-[20px] bg-pure-white border border-ink-black/12 px-5 py-3.5 text-[15px] tracking-body text-ink-black placeholder:text-muted-gray focus:border-ink-black focus:outline-none transition-colors resize-none">{{ old('alamat', $pelanggan->alamat) }}</textarea>
                        @error('alamat')
                            <p class="mt-1.5 pl-2 text-[12px] tracking-body-sm text-slate-ink">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Ubah Kata Sandi (Opsional) -->
            <div class="pt-7 border-t border-faint-border">
                <h2 class="text-[18px] font-semibold tracking-display text-ink-black">
                    Keamanan Kata Sandi
                </h2>
                <p class="mt-1 text-[13px] tracking-body text-muted-gray">
                    Biarkan kosong apabila Anda tidak ingin mengganti kata sandi saat ini.
                </p>

                <div class="mt-6 space-y-4">
                    <div>
                        <label for="password_lama" class="block text-[13px] font-medium tracking-body text-ink-black mb-2 pl-2">
                            Kata Sandi Saat Ini
                        </label>
                        <input id="password_lama"
                               name="password_lama"
                               type="password"
                               autocomplete="current-password"
                               placeholder="Isi hanya jika ingin mengubah kata sandi"
                               class="w-full rounded-full bg-pure-white border border-ink-black/12 px-5 py-3 text-[15px] tracking-body text-ink-black placeholder:text-muted-gray focus:border-ink-black focus:outline-none transition-colors">
                        @error('password_lama')
                            <p class="mt-1.5 pl-2 text-[12px] tracking-body-sm text-slate-ink">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="password" class="block text-[13px] font-medium tracking-body text-ink-black mb-2 pl-2">
                                Kata Sandi Baru
                            </label>
                            <input id="password"
                                   name="password"
                                   type="password"
                                   minlength="8"
                                   autocomplete="new-password"
                                   placeholder="Minimal 8 karakter"
                                   class="w-full rounded-full bg-pure-white border border-ink-black/12 px-5 py-3 text-[15px] tracking-body text-ink-black placeholder:text-muted-gray focus:border-ink-black focus:outline-none transition-colors">
                            @error('password')
                                <p class="mt-1.5 pl-2 text-[12px] tracking-body-sm text-slate-ink">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password_confirmation" class="block text-[13px] font-medium tracking-body text-ink-black mb-2 pl-2">
                                Konfirmasi Kata Sandi Baru
                            </label>
                            <input id="password_confirmation"
                                   name="password_confirmation"
                                   type="password"
                                   minlength="8"
                                   autocomplete="new-password"
                                   placeholder="Ketik ulang kata sandi baru"
                                   class="w-full rounded-full bg-pure-white border border-ink-black/12 px-5 py-3 text-[15px] tracking-body text-ink-black placeholder:text-muted-gray focus:border-ink-black focus:outline-none transition-colors">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Submit Row -->
            <div class="pt-4 border-t border-faint-border flex flex-wrap items-center justify-between gap-3">
                <a href="{{ route('beranda') }}" class="surface-pill px-5 py-2.5 text-[14px] tracking-body text-ink-black hover:bg-canvas-mist transition">
                    Kembali ke Beranda
                </a>
                <button type="submit" class="btn-violet px-7 py-3 text-[14px] font-medium tracking-body inline-flex items-center gap-2 transition cursor-pointer">
                    <span>Simpan Perubahan</span>
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                </button>
            </div>
        </form>
    </div>
</section>
@endsection
