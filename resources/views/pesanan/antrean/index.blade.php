@extends('layouts.app')

@section('title', 'Antrean Konfirmasi — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Pesanan & Pembayaran · Konfirmasi Staf"
        title="antrean konfirmasi"
        subtitle="Tinjau pengajuan pesanan daring baru atau terima ulang pesanan standar yang sempat menunggu bahan setelah stok masuk.">
        <x-slot:actions>
            <x-ui.button href="{{ route('pesanan.pesanan.index') }}" variant="secondary">Daftar Pesanan</x-ui.button>
            <x-ui.button href="{{ route('pesanan.verifikasi.index') }}" variant="secondary">Verifikasi Pembayaran</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 flex flex-wrap items-center gap-2">
        <a href="{{ route('pesanan.antrean.index', ['status' => 'menunggu_konfirmasi']) }}"
           class="rounded-full px-4 py-2 text-[14px] tracking-body transition {{ $status === 'menunggu_konfirmasi' ? 'bg-ink-black text-pure-white font-medium shadow-pill' : 'surface-pill text-ink-black hover:bg-canvas-mist' }}">
            Menunggu Konfirmasi
        </a>
        <a href="{{ route('pesanan.antrean.index', ['status' => 'menunggu_bahan']) }}"
           class="rounded-full px-4 py-2 text-[14px] tracking-body transition {{ $status === 'menunggu_bahan' ? 'bg-ink-black text-pure-white font-medium shadow-pill' : 'surface-pill text-ink-black hover:bg-canvas-mist' }}">
            Menunggu Bahan
        </a>
    </div>

    @if ($pesanan->isEmpty())
        <x-ui.empty-state
            title="Antrean bersih"
            description="Tidak ada pesanan pada kategori {{ str_replace('_', ' ', $status) }} saat ini." />
    @else
        <x-ui.table>
            <x-slot:head>
                <th class="px-6 py-3.5">No. Nota</th>
                <th class="px-6 py-3.5">Pelanggan</th>
                <th class="px-6 py-3.5">Jenis</th>
                <th class="px-6 py-3.5">Tanggal Pesan</th>
                <th class="px-6 py-3.5 text-right">Aksi</th>
            </x-slot:head>

            @foreach ($pesanan as $item)
                @php
                    $stokKurangItem = $item->jenis === 'standar' && $item->detail
                        ->filter(fn ($d) => $d->piguraStandar !== null)
                        ->groupBy('pigura_standar_id')
                        ->contains(fn ($grp) => $grp->sum('jumlah') > $grp->first()->piguraStandar->stok);
                @endphp
                <tr class="hover:bg-canvas-mist/40 transition-colors">
                    <td class="px-6 py-4 font-medium whitespace-nowrap">{{ $item->no_nota }}</td>
                    <td class="px-6 py-4">{{ $item->pelanggan?->nama ?? '-' }}</td>
                    <td class="px-6 py-4 capitalize whitespace-nowrap">{{ $item->jenis }}</td>
                    <td class="px-6 py-4 text-muted-gray whitespace-nowrap">
                        {{ \Carbon\Carbon::parse($item->tanggal_pesan)->locale('id')->translatedFormat('d M Y') }}
                    </td>
                    <td class="px-6 py-4 text-right whitespace-nowrap">
                        <div class="inline-flex items-center justify-end gap-2">
                            @if ($stokKurangItem)
                                <x-ui.badge variant="warning">Stok Kurang</x-ui.badge>
                                <x-ui.button href="{{ route('pesanan.antrean.show', $item) }}" variant="secondary" size="sm">
                                    Periksa
                                </x-ui.button>
                            @else
                                <x-ui.button href="{{ route('pesanan.antrean.show', $item) }}" variant="primary" size="sm">
                                    Periksa &amp; Konfirmasi
                                </x-ui.button>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach

            @if ($pesanan->hasPages())
                <x-slot:footer>{{ $pesanan->links('components.ui.pagination') }}</x-slot:footer>
            @endif
        </x-ui.table>
    @endif
@endsection
