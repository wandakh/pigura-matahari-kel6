@extends('layouts.app')

@section('title', 'Ubah Akun ' . $akun->nama . ' — Pigura Matahari')

@section('content')
@php
    $inisial = collect(explode(' ', trim($akun->nama)))
        ->filter()
        ->take(2)
        ->map(fn ($b) => mb_strtoupper(mb_substr($b, 0, 1)))
        ->implode('') ?: 'K';
@endphp

    <x-ui.page-header
        eyebrow="Akun & CRM · Akun Karyawan"
        title="ubah akun karyawan"
        subtitle="Perbarui identitas login, atur status aktif, atau reset kata sandi untuk {{ $akun->nama }}."
        :back-url="route('crm.akun-karyawan.index')"
        back-label="Kembali ke Akun Karyawan">
        <x-slot:actions>
            @if ($akun->aktif)
                <x-ui.badge variant="accent">Akun Aktif</x-ui.badge>
            @else
                <x-ui.badge variant="neutral">Akun Nonaktif</x-ui.badge>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left Identity & Access Status Card (Surface Level 3 Dark Card) -->
        <aside class="lg:col-span-4 space-y-5">
            <x-ui.card variant="dark" padding="md">
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 rounded-full bg-pure-white/12 border border-pure-white/15 flex items-center justify-center text-[18px] font-medium tracking-display text-pure-white shrink-0">
                        {{ $inisial }}
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-[18px] font-medium tracking-display text-pure-white truncate">
                            {{ $akun->nama }}
                        </h2>
                        <p class="text-[13px] tracking-body text-pure-white/60 truncate">
                            {{ '@' . $akun->username }}
                        </p>
                    </div>
                </div>

                <div class="mt-6 pt-5 border-t border-pure-white/12 space-y-3 text-[13px] tracking-body">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-pure-white/55">Peran</span>
                        <span class="rounded-full bg-pure-white/12 px-3 py-1 text-[12px] text-pure-white">Karyawan</span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-pure-white/55">Status Login</span>
                        <span class="inline-flex items-center gap-1.5 text-pure-white">
                            @if ($akun->aktif)
                                <span class="w-1.5 h-1.5 rounded-full bg-shop-violet"></span>
                                <span>Aktif</span>
                            @else
                                <span class="w-1.5 h-1.5 rounded-full bg-pure-white/40"></span>
                                <span class="text-pure-white/70">Nonaktif</span>
                            @endif
                        </span>
                    </div>
                    @if ($akun->created_at)
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-pure-white/55">Terdaftar Sejak</span>
                            <span class="text-pure-white">{{ $akun->created_at->locale('id')->translatedFormat('d M Y') }}</span>
                        </div>
                    @endif
                </div>

                <div class="mt-7 pt-5 border-t border-pure-white/12">
                    <p class="text-[12px] tracking-body-sm text-pure-white/60 leading-[1.5]">
                        {{ $akun->aktif
                            ? 'Menonaktifkan akun akan mencegah karyawan ini login tanpa menghapus catatan transaksi sebelumnya.'
                            : 'Akun ini sedang nonaktif dan tidak bisa login. Aktifkan kembali bila karyawan bertugas lagi.' }}
                    </p>
                    <form method="POST" action="{{ route('crm.akun-karyawan.aktif', $akun) }}" class="mt-4">
                        @csrf
                        @method('PATCH')
                        <button type="submit"
                                class="w-full rounded-full {{ $akun->aktif ? 'bg-pure-white/12 hover:bg-pure-white/20 text-pure-white' : 'btn-violet' }} px-4 py-2.5 text-[13px] font-medium tracking-body transition cursor-pointer">
                            {{ $akun->aktif ? 'Nonaktifkan Akses Login' : 'Aktifkan Kembali Akun' }}
                        </button>
                    </form>
                </div>
            </x-ui.card>
        </aside>

        <!-- Right Management Forms Stack -->
        <div class="lg:col-span-8 space-y-6">
            <!-- Form 1: Identitas Akun -->
            <x-ui.card padding="lg">
                <x-slot:header>
                    <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Informasi Akun</h2>
                    <p class="mt-1 text-[13px] tracking-body text-muted-gray">
                        Perbarui nama lengkap atau username login karyawan.
                    </p>
                </x-slot:header>

                <form method="POST" action="{{ route('crm.akun-karyawan.update', $akun) }}" class="space-y-5">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-ui.input
                            name="nama"
                            label="Nama Lengkap"
                            :value="$akun->nama"
                            required
                            maxlength="100" />

                        <x-ui.input
                            name="username"
                            label="Username Login"
                            :value="$akun->username"
                            required
                            maxlength="50"
                            hint="Hanya huruf, angka, tanda hubung (-), atau garis bawah (_)." />
                    </div>

                    <div class="pt-4 border-t border-faint-border flex flex-wrap items-center justify-between gap-3">
                        <x-ui.button href="{{ route('crm.akun-karyawan.index') }}" variant="secondary">
                            Batal
                        </x-ui.button>
                        <x-ui.button type="submit" variant="primary">
                            <span>Simpan Perubahan</span>
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                        </x-ui.button>
                    </div>
                </form>
            </x-ui.card>

            <!-- Form 2: Reset Kata Sandi -->
            <x-ui.card padding="lg">
                <x-slot:header>
                    <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Reset Kata Sandi</h2>
                    <p class="mt-1 text-[13px] tracking-body text-muted-gray">
                        Tetapkan kata sandi baru apabila karyawan lupa kata sandi atau memerlukan pembaruan keamanan.
                    </p>
                </x-slot:header>

                <form method="POST" action="{{ route('crm.akun-karyawan.password', $akun) }}" class="space-y-5">
                    @csrf
                    @method('PATCH')

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-ui.input
                            id="reset_password"
                            name="password"
                            label="Kata Sandi Baru"
                            type="password"
                            required
                            minlength="8"
                            autocomplete="new-password"
                            placeholder="Minimal 8 karakter" />

                        <x-ui.input
                            id="reset_password_confirmation"
                            name="password_confirmation"
                            label="Ulangi Kata Sandi Baru"
                            type="password"
                            required
                            minlength="8"
                            autocomplete="new-password"
                            placeholder="Ketik ulang kata sandi baru" />
                    </div>

                    <div class="pt-4 border-t border-faint-border flex justify-end">
                        <x-ui.button type="submit" variant="dark">
                            Reset Kata Sandi
                        </x-ui.button>
                    </div>
                </form>
            </x-ui.card>

            <!-- Form 3: Hapus Akun -->
            <x-ui.card padding="md">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div class="min-w-0">
                        <h2 class="text-[16px] font-semibold tracking-display text-ink-black">Hapus Akun Permanen</h2>
                        <p class="mt-1 text-[13px] tracking-body text-muted-gray leading-[1.5]">
                            Hanya berlaku untuk akun baru yang belum pernah mencatat transaksi. Bila sudah dipakai, gunakan tombol nonaktifkan di samping kiri.
                        </p>
                    </div>

                    <form method="POST"
                          action="{{ route('crm.akun-karyawan.destroy', $akun) }}"
                          data-confirm-title="Hapus Akun {{ $akun->nama }}?"
                          data-confirm="Tindakan ini menghapus akun {{ '@' . $akun->username }} secara permanen. Jika akun sudah memiliki riwayat transaksi, penghapusan akan ditolak otomatis."
                          data-confirm-label="Hapus Permanen"
                          class="shrink-0">
                        @csrf
                        @method('DELETE')
                        <x-ui.button type="submit" variant="danger">
                            Hapus Akun
                        </x-ui.button>
                    </form>
                </div>
            </x-ui.card>
        </div>
    </div>
@endsection
