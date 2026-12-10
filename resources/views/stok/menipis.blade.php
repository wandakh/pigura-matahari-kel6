@extends('layouts.app')

@section('title', 'Stok Menipis — Pigura Matahari')

@section('content')
@php
    $ringkasanBarang = $daftar->map(function ($it) {
        $label = $it->jenis === 'pigura_standar' ? 'Pigura Standar ' . $it->barang : $it->barang;
        return "- {$label} (sisa stok: {$it->stok}, batas min: {$it->batas_minimum})";
    })->implode("\n");

    $waStokMenipis = function (?string $kontak, string $namaDist) use ($ringkasanBarang): ?string {
        if (! $kontak) return null;
        $angka = preg_replace('/[^0-9]/', '', $kontak);
        if (strlen($angka) < 9) return null;
        if (str_starts_with($angka, '0')) {
            $angka = '62' . substr($angka, 1);
        }
        $teks = rawurlencode("Halo {$namaDist}, kami dari Pigura Matahari Purwokerto ingin memesan restok barang yang sedang menipis:\n{$ringkasanBarang}\nMohon info ketersediaan & estimasi pengiriman. Terima kasih.");
        return "https://wa.me/{$angka}?text={$teks}";
    };
@endphp

    <x-ui.page-header
        eyebrow="Stok & Pengadaan · Peringatan Stok"
        title="stok menipis"
        subtitle="Daftar bahan baku dan pigura standar yang stoknya berada di atau bawah batas minimum (view v_stok_menipis).">
        <x-slot:actions>
            <x-ui.button href="{{ route('stok.penyesuaian.create') }}" variant="secondary">Sesuaikan Stok</x-ui.button>
            @if (auth()->user()?->role === 'pemilik' && \Illuminate\Support\Facades\Route::has('stok.purchase-order.create'))
                <x-ui.button href="{{ route('stok.purchase-order.create') }}" variant="primary">Buat Purchase Order</x-ui.button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @if ($daftar->isEmpty())
        <x-ui.empty-state
            title="Semua stok dalam kondisi aman"
            description="Tidak ada bahan baku maupun pigura standar yang berada di bawah batas minimum saat ini." />
    @else
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-7">
                <x-ui.table>
                    <x-slot:toolbar>
                        <p class="text-[15px] font-medium text-ink-black">Barang Perlu Restok</p>
                        <x-ui.badge variant="dark">{{ $daftar->count() }} item menipis</x-ui.badge>
                    </x-slot:toolbar>
                    <x-slot:head>
                        <th class="px-6 py-3.5">Barang</th>
                        <th class="px-6 py-3.5">Kategori</th>
                        <th class="px-6 py-3.5">Stok</th>
                        <th class="px-6 py-3.5">Batas Min.</th>
                    </x-slot:head>
                    @foreach ($daftar as $item)
                        <tr>
                            <td class="px-6 py-4 font-medium text-ink-black">
                                {{ $item->jenis === 'pigura_standar' ? 'Pigura Standar ' . $item->barang : $item->barang }}
                            </td>
                            <td class="px-6 py-4 text-muted-gray">
                                {{ $item->jenis === 'pigura_standar' ? 'Pigura Standar' : 'Bahan Baku' }}
                            </td>
                            <td class="px-6 py-4 font-medium">
                                <x-ui.badge variant="dark">{{ $item->stok }}</x-ui.badge>
                            </td>
                            <td class="px-6 py-4 text-muted-gray">{{ $item->batas_minimum }}</td>
                        </tr>
                    @endforeach
                </x-ui.table>
            </div>

            <!-- Panel Kirim Pesan Cepat ke Distributor -->
            <aside class="lg:col-span-5">
                <x-ui.card variant="dark" padding="lg">
                    <x-ui.badge variant="accent">Hubungi Pemasok</x-ui.badge>
                    <h2 class="mt-3 text-[20px] font-medium tracking-display text-pure-white">
                        Kirim Pesan Restok ke Distributor
                    </h2>
                    <p class="mt-2 text-[13px] text-pure-white/70 leading-[1.5]">
                        Karyawan dan pemilik dapat langsung menghubungi distributor via WhatsApp dengan daftar barang menipis yang sudah terisi otomatis.
                    </p>

                    <div class="mt-5 space-y-2.5">
                        @forelse ($distributor as $d)
                            @php $link = $waStokMenipis($d->kontak, $d->nama); @endphp
                            <div class="rounded-[20px] bg-pure-white/10 p-4 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-[14px] font-medium text-pure-white truncate">{{ $d->nama }}</p>
                                    <p class="text-[12px] text-pure-white/60 truncate">{{ $d->kontak ?: 'Kontak belum diisi' }}</p>
                                </div>
                                @if ($link)
                                    <a href="{{ $link }}" target="_blank" rel="noopener noreferrer" class="btn-violet px-4 py-2 text-[12px] font-medium shrink-0">
                                        Kirim WA
                                    </a>
                                @else
                                    <span class="text-[11px] text-pure-white/45 shrink-0">Lengkapi kontak</span>
                                @endif
                            </div>
                        @empty
                            <p class="text-[13px] text-pure-white/60">Belum ada distributor terdaftar.</p>
                        @endforelse
                    </div>
                </x-ui.card>
            </aside>
        </div>
    @endif
@endsection
