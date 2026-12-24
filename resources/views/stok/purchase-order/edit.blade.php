@extends('layouts.app')

@section('title', 'Ubah Draft ' . $po->no_po . ' — Pigura Matahari')

@section('content')
@php
    $bahanJson = $bahan->map(fn ($b) => ['id' => $b->id, 'label' => "{$b->nama} ({$b->satuan}, stok: {$b->stok})"])->values();
    $standarJson = $standar->map(fn ($s) => ['id' => $s->id, 'label' => "Pigura Standar {$s->ukuran} (stok: {$s->stok})"])->values();
    $detailJson = $po->detail->map(fn ($d) => [
        'jenis'             => $d->bahan_baku_id ? 'bahan' : 'standar',
        'bahan_baku_id'     => $d->bahan_baku_id,
        'pigura_standar_id' => $d->pigura_standar_id,
        'jumlah'            => (int) $d->jumlah,
        'harga_kesepakatan' => $d->harga_kesepakatan !== null ? (int) $d->harga_kesepakatan : '',
    ])->values();
@endphp

    <x-ui.page-header
        eyebrow="Purchase Order · Ubah Draft"
        title="ubah {{ $po->no_po }}"
        subtitle="Draft PO masih dapat diubah sebelum dikirim ke distributor."
        :back-url="route('stok.purchase-order.show', $po)"
        back-label="Kembali ke Detail PO" />

    <form id="form-po-edit"
          method="POST"
          action="{{ route('stok.purchase-order.update', $po) }}"
          data-bahan="{{ json_encode($bahanJson) }}"
          data-standar="{{ json_encode($standarJson) }}"
          data-detail="{{ json_encode($detailJson) }}"
          class="space-y-6">
        @csrf
        @method('PUT')

        <x-ui.card padding="lg">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-ui.select name="distributor_id" label="Distributor Tujuan" required>
                    @foreach ($distributor as $d)
                        <option value="{{ $d->id }}" @selected((string) old('distributor_id', $po->distributor_id) === (string) $d->id)>{{ $d->nama }}</option>
                    @endforeach
                </x-ui.select>

                <x-ui.input name="tanggal" label="Tanggal PO" type="date" :value="$po->tanggal" required />
            </div>
        </x-ui.card>

        <x-ui.card padding="lg">
            <x-slot:header>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Daftar Item PO</h2>
                    <x-ui.button type="button" id="btn-tambah-po-item" variant="secondary" size="sm">+ Tambah Item</x-ui.button>
                </div>
            </x-slot:header>

            <div id="daftar-po-item" class="space-y-4"></div>

            <x-slot:footer>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <x-ui.button href="{{ route('stok.purchase-order.show', $po) }}" variant="secondary">Batal</x-ui.button>
                    <x-ui.button type="submit" variant="primary">Simpan Perubahan Draft</x-ui.button>
                </div>
            </x-slot:footer>
        </x-ui.card>
    </form>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('form-po-edit');
        const bahan = JSON.parse(form?.dataset.bahan || '[]');
        const standar = JSON.parse(form?.dataset.standar || '[]');
        const existing = JSON.parse(form?.dataset.detail || '[]');
        const container = document.getElementById('daftar-po-item');
        const btnTambah = document.getElementById('btn-tambah-po-item');

        let idx = 0;

        const tambahBaris = (preset = null) => {
            const i = idx++;
            const jenisAwal = preset?.jenis || 'bahan';
            const row = document.createElement('div');
            row.dataset.poRow = i;
            row.className = 'rounded-[20px] bg-canvas-mist p-5 space-y-4';

            row.innerHTML = `
                <div class="flex items-center justify-between">
                    <p class="text-[13px] font-medium text-ink-black">Item #${i + 1}</p>
                    <button type="button" data-hapus class="text-[12px] text-muted-gray hover:text-ink-black cursor-pointer">Hapus</button>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3.5">
                    <div class="sm:col-span-3">
                        <label class="block text-[12px] font-medium text-ink-black mb-1.5 pl-2">Jenis Item</label>
                        <select data-jenis class="w-full rounded-full bg-pure-white border border-ink-black/12 px-4 py-2.5 text-[14px] text-ink-black">
                            <option value="bahan">Bahan Baku</option>
                            <option value="standar">Pigura Standar</option>
                        </select>
                    </div>
                    <div data-wrap="bahan" class="${jenisAwal === 'bahan' ? '' : 'hidden '}sm:col-span-4">
                        <label class="block text-[12px] font-medium text-ink-black mb-1.5 pl-2">Pilih Bahan Baku</label>
                        <select name="items[${i}][bahan_baku_id]" data-bahan-select ${jenisAwal === 'bahan' ? '' : 'disabled'} class="w-full rounded-full bg-pure-white border border-ink-black/12 px-4 py-2.5 text-[14px] text-ink-black"></select>
                    </div>
                    <div data-wrap="standar" class="${jenisAwal === 'standar' ? '' : 'hidden '}sm:col-span-4">
                        <label class="block text-[12px] font-medium text-ink-black mb-1.5 pl-2">Pilih Pigura Standar</label>
                        <select name="items[${i}][pigura_standar_id]" data-standar-select ${jenisAwal === 'standar' ? '' : 'disabled'} class="w-full rounded-full bg-pure-white border border-ink-black/12 px-4 py-2.5 text-[14px] text-ink-black"></select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[12px] font-medium text-ink-black mb-1.5 pl-2">Jumlah</label>
                        <input type="number" min="1" data-jumlah name="items[${i}][jumlah]" required class="w-full rounded-full bg-pure-white border border-ink-black/12 px-4 py-2.5 text-[14px] text-ink-black">
                    </div>
                    <div class="sm:col-span-3">
                        <label class="block text-[12px] font-medium text-ink-black mb-1.5 pl-2">Harga Kesepakatan</label>
                        <input type="number" min="0" step="100" data-harga name="items[${i}][harga_kesepakatan]" class="w-full rounded-full bg-pure-white border border-ink-black/12 px-4 py-2.5 text-[14px] text-ink-black">
                    </div>
                </div>
            `;

            const jenisSel = row.querySelector('[data-jenis]');
            if (jenisSel) jenisSel.value = jenisAwal === 'standar' ? 'standar' : 'bahan';

            const selBahan = row.querySelector('[data-bahan-select]');
            bahan.forEach((b) => {
                const opt = document.createElement('option');
                opt.value = b.id;
                opt.textContent = b.label;
                if (Number(preset?.bahan_baku_id) === Number(b.id)) opt.selected = true;
                selBahan?.appendChild(opt);
            });

            const selStandar = row.querySelector('[data-standar-select]');
            standar.forEach((s) => {
                const opt = document.createElement('option');
                opt.value = s.id;
                opt.textContent = s.label;
                if (Number(preset?.pigura_standar_id) === Number(s.id)) opt.selected = true;
                selStandar?.appendChild(opt);
            });

            const jumlahInput = row.querySelector('[data-jumlah]');
            if (jumlahInput) jumlahInput.value = String(preset?.jumlah || 1);

            const hargaInput = row.querySelector('[data-harga]');
            if (hargaInput) hargaInput.value = preset?.harga_kesepakatan ?? '';

            container.appendChild(row);
            const wrapBahan = row.querySelector('[data-wrap="bahan"]');
            const wrapStandar = row.querySelector('[data-wrap="standar"]');

            jenisSel?.addEventListener('change', () => {
                const isBahan = jenisSel.value === 'bahan';
                wrapBahan?.classList.toggle('hidden', !isBahan);
                wrapStandar?.classList.toggle('hidden', isBahan);
                if (selBahan) selBahan.disabled = !isBahan;
                if (selStandar) selStandar.disabled = isBahan;
            });

            row.querySelector('[data-hapus]')?.addEventListener('click', () => {
                if (container.querySelectorAll('[data-po-row]').length <= 1) return;
                row.remove();
            });
        };

        btnTambah?.addEventListener('click', () => tambahBaris());
        if (existing.length) {
            existing.forEach((d) => tambahBaris(d));
        } else {
            tambahBaris();
        }
    });
</script>
@endpush
