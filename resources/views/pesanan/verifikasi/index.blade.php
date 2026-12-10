@extends('layouts.app')

@section('title', 'Verifikasi Pembayaran — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Pesanan & Pembayaran · Verifikasi Daring"
        title="verifikasi pembayaran"
        subtitle="Cocokkan bukti transfer atau QRIS pelanggan dengan mutasi asli toko sebelum memasukkannya ke omzet.">
        <x-slot:actions>
            <x-ui.button href="{{ route('pesanan.pesanan.index') }}" variant="secondary">Daftar Pesanan</x-ui.button>
            @if (auth()->user()?->role === 'pemilik' && \Illuminate\Support\Facades\Route::has('pesanan.akun-pembayaran.index'))
                <x-ui.button href="{{ route('pesanan.akun-pembayaran.index') }}" variant="secondary">Akun Pembayaran</x-ui.button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 flex flex-wrap items-center gap-2">
        @foreach (['menunggu_verifikasi' => 'Menunggu Verifikasi', 'terverifikasi' => 'Terverifikasi', 'ditolak' => 'Ditolak'] as $val => $lbl)
            <a href="{{ route('pesanan.verifikasi.index', ['status' => $val]) }}"
               class="rounded-full px-4 py-2 text-[14px] tracking-body transition {{ $status === $val ? 'bg-ink-black text-pure-white font-medium shadow-pill' : 'surface-pill text-ink-black hover:bg-canvas-mist' }}">
                {{ $lbl }}
            </a>
        @endforeach
    </div>

    @if ($daftar->isEmpty())
        <x-ui.empty-state
            title="Tidak ada pembayaran pada kategori ini"
            description="Bukti pembayaran daring pelanggan yang masuk akan tampil di tab Menunggu Verifikasi." />
    @else
        <x-ui.table>
            <x-slot:head>
                <th class="px-6 py-3.5">Pesanan &amp; Pelanggan</th>
                <th class="px-6 py-3.5">Metode &amp; Jenis</th>
                <th class="px-6 py-3.5">Nominal</th>
                <th class="px-6 py-3.5">Waktu</th>
                <th class="px-6 py-3.5 text-right">Aksi</th>
            </x-slot:head>

            @foreach ($daftar as $item)
                <tr class="hover:bg-canvas-mist/40 transition-colors">
                    <td class="px-6 py-4">
                        <p class="font-medium text-ink-black">{{ $item->pesanan?->no_nota ?? '-' }}</p>
                        <p class="text-[12px] text-muted-gray">{{ $item->pesanan?->pelanggan?->nama ?? '-' }}</p>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <x-ui.badge variant="neutral">{{ strtoupper($item->metode) }} &middot; {{ strtoupper($item->jenis) }}</x-ui.badge>
                    </td>
                    <td class="px-6 py-4 font-medium whitespace-nowrap">
                        Rp {{ number_format((float) $item->nominal, 0, ',', '.') }}
                    </td>
                    <td class="px-6 py-4 text-muted-gray whitespace-nowrap">
                        {{ $item->tanggal?->locale('id')->translatedFormat('d M Y, H:i') }}
                    </td>
                    <td class="px-6 py-4 text-right whitespace-nowrap">
                        <x-ui.button href="{{ route('pesanan.verifikasi.show', $item) }}" :variant="$item->status === 'menunggu_verifikasi' ? 'primary' : 'secondary'" size="sm">
                            {{ $item->status === 'menunggu_verifikasi' ? 'Periksa Bukti' : 'Lihat Detail' }}
                        </x-ui.button>
                    </td>
                </tr>
            @endforeach

            @if ($daftar->hasPages())
                <x-slot:footer>{{ $daftar->links('components.ui.pagination') }}</x-slot:footer>
            @endif
        </x-ui.table>
    @endif
@endsection
