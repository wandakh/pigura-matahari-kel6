@extends('layouts.app')

@section('title', 'Detail ' . $po->no_po . ' — Pigura Matahari')

@section('content')
@php
    $waLink = in_array($po->status, ['draft', 'terkirim'], true)
        ? app(\App\Services\RestokService::class)->buatUrlWaDariPo($po)
        : null;
    $labelTombolWa = $po->status === 'draft' ? 'Kirim PO via WhatsApp' : 'Buka Ulang Chat WhatsApp';
@endphp

    <x-ui.page-header
        eyebrow="Purchase Order · {{ $po->distributor?->nama ?? '-' }}"
        title="{{ $po->no_po }}"
        subtitle="Tanggal PO {{ \Carbon\Carbon::parse($po->tanggal)->locale('id')->translatedFormat('d M Y') }}{{ $po->jadwal_kirim ? ' · Jadwal kirim ' . \Carbon\Carbon::parse($po->jadwal_kirim)->locale('id')->translatedFormat('d M Y') : '' }}"
        :back-url="route('stok.purchase-order.index')"
        back-label="Kembali ke Purchase Order">
        <x-slot:actions>
            <x-ui.badge variant="accent">{{ \App\Models\PurchaseOrder::labelStatus($po->status) }}</x-ui.badge>
            @if ($waLink)
                <x-ui.button href="{{ $waLink }}" target="_blank" rel="noopener noreferrer" variant="secondary" size="sm">
                    {{ $labelTombolWa }}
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
                    <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Konfirmasi Pengiriman WhatsApp</h2>
                    <p class="mt-1.5 text-[13px] text-muted-gray leading-[1.5]">
                        Apakah pesan Purchase Order untuk <strong>{{ $po->distributor?->nama ?? 'distributor' }}</strong> sudah Anda kirim di WhatsApp?
                    </p>
                    <div class="mt-5 space-y-3">
                        <form method="POST" action="{{ route('stok.purchase-order.kirim', $po) }}">
                            @csrf
                            @method('PATCH')
                            <x-ui.button type="submit" variant="primary" size="lg" class="w-full">
                                Ya, Pesan WA Sudah Dikirim
                            </x-ui.button>
                        </form>
                        <form method="POST"
                              action="{{ route('stok.purchase-order.destroy', $po) }}"
                              data-confirm-title="Batalkan & Hapus Draft {{ $po->no_po }}?"
                              data-confirm="Draft Purchase Order ini akan dihapus permanen karena belum dikirim ke distributor."
                              data-confirm-label="Ya, Hapus Draft">
                            @csrf
                            @method('DELETE')
                            <x-ui.button type="submit" variant="danger" size="sm" class="w-full">
                                Batal &amp; Hapus Draft
                            </x-ui.button>
                        </form>
                    </div>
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
                            <option value="dikonfirmasi" @selected(old('hasil', 'dikonfirmasi') === 'dikonfirmasi')>Tersedia &amp; Dikonfirmasi (Semua / Sebagian)</option>
                            <option value="tidak_tersedia" @selected(old('hasil') === 'tidak_tersedia')>Semua Barang Tidak Tersedia</option>
                        </x-ui.select>
                        <div id="wrap-jadwal" class="space-y-4">
                            <input type="hidden" name="konfirmasi_per_item" value="1">
                            <x-ui.input name="jadwal_kirim" label="Jadwal Pengiriman" type="date" required />
                            @if ($po->detail->isNotEmpty())
                                <div class="space-y-3 pt-1">
                                    <div>
                                        <p class="text-[12px] font-medium text-ink-black pl-1">Ketersediaan &amp; Harga per Item</p>
                                        <p class="mt-0.5 text-[11px] text-muted-gray pl-1">
                                            Hilangkan centang pada barang yang kosong di distributor. Hanya barang yang dicentang yang lanjut diproses.
                                        </p>
                                    </div>
                                    @error('item_tersedia')
                                        <p class="text-[12px] text-signal-danger pl-1">{{ $message }}</p>
                                    @enderror
                                    @foreach ($po->detail as $d)
                                        @php
                                            $namaItem = $d->bahanBaku
                                                ? $d->bahanBaku->nama . ' (' . $d->jumlah . ' ' . $d->bahanBaku->satuan . ')'
                                                : 'Pigura Standar ' . ($d->piguraStandar?->ukuran ?? '-') . ' (' . $d->jumlah . ' pcs)';
                                            $oldTersedia = old('item_tersedia');
                                            $centang = is_array($oldTersedia)
                                                ? in_array((string) $d->id, array_map('strval', $oldTersedia), true)
                                                : true;
                                        @endphp
                                        <div data-balasan-item class="rounded-[18px] bg-canvas-mist p-3.5 space-y-2.5 transition-opacity">
                                            <label class="flex items-center justify-between gap-2 cursor-pointer">
                                                <span class="flex items-center gap-2.5 text-[13px] font-medium text-ink-black">
                                                    <input type="checkbox"
                                                           name="item_tersedia[]"
                                                           value="{{ $d->id }}"
                                                           data-balasan-check
                                                           @checked($centang)
                                                           class="w-4 h-4 rounded border-ink-black/25 accent-shop-violet cursor-pointer">
                                                    <span>{{ $namaItem }}</span>
                                                </span>
                                                <span data-balasan-status class="text-[11px] font-medium text-signal-success">Tersedia</span>
                                            </label>
                                            <input type="number"
                                                   name="harga_kesepakatan[{{ $d->id }}]"
                                                   min="0"
                                                   step="1"
                                                   data-balasan-harga
                                                   value="{{ old("harga_kesepakatan.{$d->id}", $d->harga_kesepakatan !== null ? (int) round((float) $d->harga_kesepakatan) : '') }}"
                                                   placeholder="Harga kesepakatan per satuan (opsional, Rp)"
                                                   class="w-full rounded-full bg-pure-white border border-ink-black/12 px-4 py-2 text-[13px] text-ink-black placeholder:text-muted-gray focus:border-ink-black focus:outline-none">
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                            <x-ui.textarea name="catatan_parsial" label="Catatan Tambahan" rows="2" placeholder="Opsional, misal catatan pengganti barang yang kosong" />
                        </div>
                        <div id="wrap-catatan" class="hidden">
                            <x-ui.textarea name="catatan_distributor" label="Alasan / Catatan Distributor" rows="2" placeholder="Contoh: Semua stok kosong sampai pekan depan" />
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
        const jadwalInput = document.getElementById('jadwal_kirim');
        const catatanInput = document.getElementById('catatan_distributor');
        const balasanItems = Array.from(document.querySelectorAll('[data-balasan-item]'));

        const syncItemRows = () => {
            balasanItems.forEach((box) => {
                const check = box.querySelector('[data-balasan-check]');
                const harga = box.querySelector('[data-balasan-harga]');
                const status = box.querySelector('[data-balasan-status]');
                const ok = Boolean(check?.checked);

                box.classList.toggle('opacity-55', !ok);
                if (harga) harga.disabled = !ok;
                if (status) {
                    status.textContent = ok ? 'Tersedia' : 'Tidak tersedia';
                    status.classList.toggle('text-signal-success', ok);
                    status.classList.toggle('text-signal-danger', !ok);
                }
            });
        };

        balasanItems.forEach((box) => {
            box.querySelector('[data-balasan-check]')?.addEventListener('change', syncItemRows);
        });
        syncItemRows();

        if (!hasil) return;
        const sync = () => {
            const ok = hasil.value === 'dikonfirmasi';
            wrapJadwal?.classList.toggle('hidden', !ok);
            wrapCatatan?.classList.toggle('hidden', ok);
            if (jadwalInput) jadwalInput.required = ok;
            if (catatanInput) catatanInput.required = !ok;
        };
        hasil.addEventListener('change', sync);
        sync();
    });
</script>
@endpush
