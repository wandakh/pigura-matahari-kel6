@extends('layouts.app')

@section('title', 'Detail ' . $po->no_po . ' — Pigura Matahari')

@section('content')
@php
    $kontakDist = $po->distributor?->kontak;
    $waLink = null;
    if ($kontakDist) {
        $angka = preg_replace('/[^0-9]/', '', $kontakDist);
        if (strlen($angka) >= 9) {
            if (str_starts_with($angka, '0')) {
                $angka = '62' . substr($angka, 1);
            }
            $rincian = $po->detail->map(function ($d) {
                $nama = $d->bahanBaku ? $d->bahanBaku->nama . ' (' . $d->bahanBaku->satuan . ')' : 'Pigura Standar ' . ($d->piguraStandar?->ukuran ?? '-');
                return "- {$nama}: {$d->jumlah}";
            })->implode("\n");
            $pesan = rawurlencode("Halo {$po->distributor->nama}, berikut Purchase Order {$po->no_po} dari Pigura Matahari Purwokerto:\n{$rincian}\nMohon konfirmasi ketersediaan dan jadwal pengirimannya. Terima kasih.");
            $waLink = "https://wa.me/{$angka}?text={$pesan}";
        }
    }
@endphp

    <x-ui.page-header
        eyebrow="Purchase Order · {{ $po->distributor?->nama ?? '-' }}"
        title="{{ $po->no_po }}"
        subtitle="Tanggal PO {{ \Carbon\Carbon::parse($po->tanggal)->locale('id')->translatedFormat('d M Y') }}{{ $po->jadwal_kirim ? ' · Jadwal kirim ' . \Carbon\Carbon::parse($po->jadwal_kirim)->locale('id')->translatedFormat('d M Y') : '' }}"
        :back-url="route('stok.purchase-order.index')"
        back-label="Kembali ke Purchase Order">
        <x-slot:actions>
            <x-ui.badge variant="accent">{{ str_replace('_', ' ', ucfirst($po->status)) }}</x-ui.badge>
            @if ($waLink)
                <x-ui.button href="{{ $waLink }}" target="_blank" rel="noopener noreferrer" variant="secondary" size="sm">
                    Kirim Pesan WA ke Distributor
                </x-ui.button>
            @endif
            @if ($po->status === 'draft')
                <x-ui.button href="{{ route('stok.purchase-order.edit', $po) }}" variant="secondary" size="sm">
                    Ubah Draft
                </x-ui.button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-7 space-y-6">
            <x-ui.table>
                <x-slot:toolbar>
                    <p class="text-[15px] font-medium text-ink-black">Item yang Dipesan</p>
                    <x-ui.badge variant="neutral">{{ $po->detail->count() }} item</x-ui.badge>
                </x-slot:toolbar>
                <x-slot:head>
                    <th class="px-6 py-3.5">Barang</th>
                    <th class="px-6 py-3.5">Jenis</th>
                    <th class="px-6 py-3.5">Jumlah</th>
                    <th class="px-6 py-3.5 text-right">Harga Kesepakatan</th>
                </x-slot:head>
                @foreach ($po->detail as $d)
                    <tr>
                        <td class="px-6 py-4 font-medium">
                            {{ $d->bahanBaku ? $d->bahanBaku->nama : 'Pigura Standar ' . ($d->piguraStandar?->ukuran ?? '-') }}
                        </td>
                        <td class="px-6 py-4 text-muted-gray">
                            {{ $d->bahanBaku ? 'Bahan Baku' : 'Pigura Standar' }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            {{ $d->jumlah }} {{ $d->bahanBaku?->satuan ?? 'pcs' }}
                        </td>
                        <td class="px-6 py-4 text-right whitespace-nowrap">
                            {{ $d->harga_kesepakatan !== null ? 'Rp ' . number_format((float) $d->harga_kesepakatan, 0, ',', '.') : '-' }}
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>

            @if ($po->catatan_distributor)
                <x-ui.card padding="md">
                    <p class="text-[12px] text-muted-gray">Catatan Distributor</p>
                    <p class="mt-1 text-[14px] text-ink-black">{{ $po->catatan_distributor }}</p>
                </x-ui.card>
            @endif

            @if ($po->penerimaan->isNotEmpty())
                <x-ui.card padding="lg">
                    <x-slot:header>
                        <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Riwayat Penerimaan PO Ini</h2>
                    </x-slot:header>
                    <div class="space-y-2.5">
                        @foreach ($po->penerimaan as $pb)
                            <div class="rounded-[20px] bg-canvas-mist px-4 py-3 flex items-center justify-between gap-3">
                                <span class="text-[14px] text-ink-black">
                                    Penerimaan #{{ $pb->id }} &middot; {{ \Carbon\Carbon::parse($pb->tanggal_terima)->locale('id')->translatedFormat('d M Y') }}
                                </span>
                                @if (\Illuminate\Support\Facades\Route::has('stok.penerimaan.show'))
                                    <x-ui.button href="{{ route('stok.penerimaan.show', $pb) }}" variant="secondary" size="sm">Detail</x-ui.button>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </x-ui.card>
            @endif
        </div>

        <aside class="lg:col-span-5 space-y-5">
            @if ($po->status === 'draft')
                <x-ui.card padding="lg">
                    <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Kirim ke Distributor</h2>
                    <p class="mt-1.5 text-[13px] text-muted-gray">Setelah dikirim, item PO dikunci dan menunggu balasan ketersediaan dari distributor.</p>
                    <form method="POST" action="{{ route('stok.purchase-order.kirim', $po) }}" class="mt-5">
                        @csrf
                        @method('PATCH')
                        <x-ui.button type="submit" variant="primary" size="lg" class="w-full">Tandai Terkirim ke Distributor</x-ui.button>
                    </form>
                </x-ui.card>
            @elseif ($po->status === 'terkirim')
                <x-ui.card padding="lg">
                    <x-slot:header>
                        <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Catat Balasan Distributor</h2>
                    </x-slot:header>
                    <form method="POST" action="{{ route('stok.purchase-order.balasan', $po) }}" class="space-y-4">
                        @csrf
                        @method('PATCH')
                        <x-ui.select name="hasil" label="Hasil Konfirmasi" required>
                            <option value="dikonfirmasi">Tersedia &amp; Dikonfirmasi</option>
                            <option value="tidak_tersedia">Barang Tidak Tersedia</option>
                        </x-ui.select>
                        <div id="wrap-jadwal" class="space-y-4">
                            <x-ui.input name="jadwal_kirim" label="Jadwal Pengiriman" type="date" />
                            @if ($po->detail->isNotEmpty())
                                <div class="space-y-3 pt-1">
                                    <p class="text-[12px] font-medium text-ink-black pl-2">Harga Kesepakatan per Item (Opsional)</p>
                                    @foreach ($po->detail as $d)
                                        @php
                                            $namaItem = $d->bahanBaku
                                                ? $d->bahanBaku->nama . ' (' . $d->jumlah . ' ' . $d->bahanBaku->satuan . ')'
                                                : 'Pigura Standar ' . ($d->piguraStandar?->ukuran ?? '-') . ' (' . $d->jumlah . ' pcs)';
                                        @endphp
                                        <x-ui.input
                                            name="harga_kesepakatan[{{ $d->id }}]"
                                            :label="$namaItem"
                                            type="number"
                                            min="0"
                                            step="1"
                                            :value="$d->harga_kesepakatan !== null ? (int) round((float) $d->harga_kesepakatan) : ''"
                                            placeholder="Masukkan harga kesepakatan (Rp)" />
                                    @endforeach
                                </div>
                            @endif
                        </div>
                        <div id="wrap-catatan" class="hidden">
                            <x-ui.textarea name="catatan_distributor" label="Alasan / Catatan Distributor" rows="2" placeholder="Contoh: Stok batangan fiber kosong sampai pekan depan" />
                        </div>
                        <x-ui.button type="submit" variant="primary" class="w-full">Simpan Balasan</x-ui.button>
                    </form>
                </x-ui.card>
            @elseif ($po->status === 'dikonfirmasi')
                <x-ui.card padding="lg">
                    <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Status Pengiriman</h2>
                    <p class="mt-1.5 text-[13px] text-muted-gray">Tandai saat barang sudah dikirim distributor atau langsung catat penerimaan saat barang tiba.</p>
                    <div class="mt-5 space-y-3">
                        <form method="POST" action="{{ route('stok.purchase-order.dikirim', $po) }}">
                            @csrf
                            @method('PATCH')
                            <x-ui.button type="submit" variant="dark" class="w-full">Tandai Sedang Dikirim</x-ui.button>
                        </form>
                        @if (\Illuminate\Support\Facades\Route::has('stok.penerimaan.create'))
                            <x-ui.button href="{{ route('stok.penerimaan.create', ['po_id' => $po->id]) }}" variant="primary" class="w-full">Catat Penerimaan Barang</x-ui.button>
                        @endif
                    </div>
                </x-ui.card>
            @elseif ($po->status === 'dikirim')
                <x-ui.card variant="dark" padding="lg">
                    <h2 class="text-[18px] font-medium tracking-display text-pure-white">Barang Dalam Pengiriman</h2>
                    <p class="mt-2 text-[13px] text-pure-white/70">Saat barang tiba di toko, catat penerimaan (bertahap atau penuh) agar stok bertambah otomatis.</p>
                    @if (\Illuminate\Support\Facades\Route::has('stok.penerimaan.create'))
                        <div class="mt-5">
                            <x-ui.button href="{{ route('stok.penerimaan.create', ['po_id' => $po->id]) }}" variant="primary" class="w-full">Catat Penerimaan Barang</x-ui.button>
                        </div>
                    @endif
                </x-ui.card>
            @endif
        </aside>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const hasil = document.getElementById('hasil');
        const wrapJadwal = document.getElementById('wrap-jadwal');
        const wrapCatatan = document.getElementById('wrap-catatan');
        if (!hasil) return;
        const sync = () => {
            const ok = hasil.value === 'dikonfirmasi';
            wrapJadwal?.classList.toggle('hidden', !ok);
            wrapCatatan?.classList.toggle('hidden', ok);
        };
        hasil.addEventListener('change', sync);
        sync();
    });
</script>
@endpush
