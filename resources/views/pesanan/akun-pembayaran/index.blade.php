@extends('layouts.app')

@section('title', 'Akun Pembayaran — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Pesanan & Pembayaran · Khusus Pemilik"
        title="akun pembayaran"
        subtitle="Kelola rekening bank transfer dan gambar QRIS statis toko yang ditampilkan ke pelanggan saat membayar daring.">
        <x-slot:actions>
            <x-ui.button href="{{ route('pesanan.akun-pembayaran.create') }}" variant="primary">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                <span>Tambah Rekening / QRIS</span>
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($daftar->isEmpty())
        <x-ui.empty-state
            title="Belum ada akun pembayaran"
            description="Tambahkan minimal satu rekening bank atau gambar QRIS statis agar pelanggan dapat melakukan pembayaran daring.">
            <x-slot:action>
                <x-ui.button href="{{ route('pesanan.akun-pembayaran.create') }}" variant="primary">
                    Tambah Akun Pembayaran
                </x-ui.button>
            </x-slot:action>
        </x-ui.empty-state>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach ($daftar as $akun)
                <x-ui.card padding="sm" class="flex flex-col">
                    <div class="rounded-[20px] bg-canvas-mist p-5 flex items-center justify-center min-h-[180px]">
                        @if ($akun->metode === 'qris' && $akun->gambar_qris)
                            <img src="{{ asset('storage/' . $akun->gambar_qris) }}"
                                 alt="QRIS {{ $akun->atas_nama }}"
                                 class="max-h-[160px] w-auto rounded-[12px] shadow-pill bg-pure-white p-1.5">
                        @else
                            <div class="text-center">
                                <x-ui.badge variant="outline">{{ strtoupper($akun->metode) }}</x-ui.badge>
                                <p class="mt-3 text-[20px] font-medium tracking-display text-ink-black">
                                    {{ $akun->nama_bank }}
                                </p>
                                <p class="mt-1 text-[16px] tracking-body-lg text-slate-ink">
                                    {{ $akun->no_rekening }}
                                </p>
                            </div>
                        @endif
                    </div>

                    <div class="px-3 pt-4 pb-3 flex-1 flex flex-col">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[15px] font-medium text-ink-black truncate">{{ $akun->atas_nama }}</p>
                            <x-ui.badge :variant="$akun->aktif ? 'accent' : 'neutral'">
                                {{ $akun->aktif ? 'Aktif' : 'Nonaktif' }}
                            </x-ui.badge>
                        </div>
                        <p class="mt-1 text-[12px] text-muted-gray">
                            Metode: {{ $akun->metode === 'qris' ? 'QRIS Statis' : 'Transfer Bank' }}
                        </p>

                        <div class="mt-auto pt-4 flex items-center gap-2">
                            <x-ui.button href="{{ route('pesanan.akun-pembayaran.edit', $akun) }}" variant="secondary" size="sm" class="flex-1">
                                Ubah
                            </x-ui.button>
                            <form method="POST" action="{{ route('pesanan.akun-pembayaran.aktif', $akun) }}" class="flex-1">
                                @csrf
                                @method('PATCH')
                                <x-ui.button type="submit" variant="ghost" size="sm" class="w-full">
                                    {{ $akun->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                </x-ui.button>
                            </form>
                        </div>
                    </div>
                </x-ui.card>
            @endforeach
        </div>
    @endif
@endsection
