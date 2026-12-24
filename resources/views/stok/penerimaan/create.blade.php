@extends('layouts.app')

@section('title', 'Catat Penerimaan Barang — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Stok & Pengadaan · Penerimaan PO"
        title="catat penerimaan"
        subtitle="Pilih PO yang sedang dikonfirmasi atau dikirim, lalu masukkan jumlah barang yang tiba hari ini (boleh bertahap)."
        :back-url="route('stok.penerimaan.index')"
        back-label="Kembali ke Penerimaan" />

    @if ($daftarPo->isEmpty())
        <x-ui.empty-state
            title="Tidak ada PO yang menunggu penerimaan"
            description="Penerimaan hanya dapat dicatat untuk Purchase Order berstatus Dikonfirmasi atau Dikirim." />
    @else
        <!-- Pilih PO -->
        <x-ui.card class="mb-6" padding="md">
            <form method="GET" action="{{ route('stok.penerimaan.create') }}" class="flex flex-col sm:flex-row sm:items-end gap-3">
                <div class="flex-1">
                    <x-ui.select name="po_id" label="Pilih Purchase Order">
                        @foreach ($daftarPo as $po)
                            <option value="{{ $po->id }}" @selected($poTerpilih && $poTerpilih->id === $po->id)>
                                {{ $po->no_po }} · {{ $po->distributor?->nama ?? '-' }} ({{ \App\Models\PurchaseOrder::labelStatus($po->status) }})
                            </option>
                        @endforeach
                    </x-ui.select>
                </div>
                <x-ui.button type="submit" variant="secondary">Muat Item PO</x-ui.button>
            </form>
        </x-ui.card>

        @if ($poTerpilih)
            <x-ui.card padding="lg">
                <x-slot:header>
                    <h2 class="text-[18px] font-semibold tracking-display text-ink-black">
                        Item PO {{ $poTerpilih->no_po }}
                    </h2>
                    <p class="mt-1 text-[12px] text-muted-gray">
                        Catatan penerimaan bersifat permanen. Untuk item yang memiliki harga kesepakatan, biaya pembelian otomatis dicatat ke Pengeluaran (Bahan Baku) di Laporan Keuangan.
                    </p>
                </x-slot:header>

                <form method="POST" action="{{ route('stok.penerimaan.store') }}" class="space-y-6">
                    @csrf
                    <input type="hidden" name="po_id" value="{{ $poTerpilih->id }}">

                    <div class="max-w-[280px]">
                        <x-ui.input name="tanggal_terima" label="Tanggal Diterima" type="date" :value="today()->toDateString()" required />
                    </div>

                    <div class="space-y-3">
                        @foreach ($poTerpilih->detail as $idx => $d)
                            @php
                                $sudah = (int) $d->detailPenerimaan->sum('jumlah_diterima');
                                $sisa = max(0, (int) $d->jumlah - $sudah);
                                $namaBarang = $d->bahanBaku
                                    ? $d->bahanBaku->nama . ' (' . $d->bahanBaku->satuan . ')'
                                    : 'Pigura Standar ' . ($d->piguraStandar?->ukuran ?? '-');
                            @endphp
                            <div class="rounded-[20px] bg-canvas-mist p-4 grid grid-cols-1 sm:grid-cols-12 gap-4 items-center">
                                <div class="sm:col-span-7">
                                    <p class="text-[15px] font-medium text-ink-black">{{ $namaBarang }}</p>
                                    <p class="text-[12px] text-muted-gray">
                                        Dipesan: {{ $d->jumlah }} &middot; Sudah diterima: {{ $sudah }} &middot; Sisa: {{ $sisa }}
                                        @if ($d->harga_kesepakatan !== null && (float) $d->harga_kesepakatan > 0)
                                            &middot; Harga: Rp {{ number_format((float) $d->harga_kesepakatan, 0, ',', '.') }}
                                        @endif
                                    </p>
                                </div>
                                <div class="sm:col-span-5">
                                    <input type="hidden" name="items[{{ $idx }}][detail_po_id]" value="{{ $d->id }}">
                                    <x-ui.input
                                        name="items[{{ $idx }}][jumlah_diterima]"
                                        label="Jumlah Diterima Sekarang"
                                        type="number"
                                        min="0"
                                        max="{{ $sisa }}"
                                        :value="$sisa"
                                        required />
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="pt-4 border-t border-faint-border flex flex-wrap items-center justify-between gap-3">
                        <x-ui.button href="{{ route('stok.penerimaan.index') }}" variant="secondary">Batal</x-ui.button>
                        <x-ui.button type="submit" variant="primary">Simpan Penerimaan &amp; Tambah Stok</x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        @endif
    @endif
@endsection
