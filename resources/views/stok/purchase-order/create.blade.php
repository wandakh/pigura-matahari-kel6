@extends('layouts.app')

@section('title', 'Buat Purchase Order — Pigura Matahari')

@section('content')
@php
    $infoPo = function (string $kunci) use ($poAktifPerItem): ?string {
        $list = $poAktifPerItem[$kunci] ?? [];
        if (empty($list)) {
            return null;
        }

        return collect($list)
            ->map(fn ($p) => "{$p['no_po']} ({$p['status_label']}, {$p['sisa']})")
            ->implode(', ');
    };

    $bahanJson = $bahan->map(function ($b) use ($infoPo) {
        $po = $infoPo("bahan_baku:{$b->id}");

        return [
            'id'      => $b->id,
            'nama'    => $b->nama,
            'label'   => "{$b->nama} ({$b->satuan}, stok: {$b->stok})" . ($po ? " [Sudah di {$po}]" : ''),
            'po_info' => $po,
        ];
    })->values();

    $standarJson = $standar->map(function ($s) use ($infoPo) {
        $po = $infoPo("pigura_standar:{$s->id}");

        return [
            'id'      => $s->id,
            'nama'    => "Pigura Standar {$s->ukuran}",
            'label'   => "Pigura Standar {$s->ukuran} (stok: {$s->stok})" . ($po ? " [Sudah di {$po}]" : ''),
            'po_info' => $po,
        ];
    })->values();
@endphp

    <x-ui.page-header
        eyebrow="Purchase Order · Draft Baru"
        title="buat purchase order"
        subtitle="Pilih distributor dan tambahkan daftar bahan baku atau pigura standar yang ingin dipesan."
        :back-url="route('stok.purchase-order.index')"
        back-label="Kembali ke Purchase Order" />

    @if ($poBerjalan->isNotEmpty())
        <div class="mb-6 max-w-[880px] rounded-[20px] bg-pure-white border border-signal-warning/35 p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="space-y-1">
                <p class="text-[14px] font-semibold text-ink-black">
                    Perhatian: Ada {{ $poBerjalan->count() }} Purchase Order yang sedang berjalan
                </p>
                <p class="text-[13px] text-muted-gray leading-[1.5]">
                    Periksa PO yang masih menunggu balasan atau dalam pengiriman agar tidak memesan barang yang sama dua kali.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @foreach ($poBerjalan->take(3) as $poAktif)
                    <a href="{{ route('stok.purchase-order.show', $poAktif) }}"
                       class="surface-pill px-3.5 py-1.5 text-[12px] font-medium text-ink-black hover:bg-canvas-mist transition">
                        {{ $poAktif->no_po }} &middot; {{ \App\Models\PurchaseOrder::labelStatus($poAktif->status) }}
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <form id="form-po"
          method="POST"
          action="{{ route('stok.purchase-order.store') }}"
          data-bahan="{{ json_encode($bahanJson) }}"
          data-standar="{{ json_encode($standarJson) }}"
          class="space-y-6">
        @csrf

        <x-ui.card padding="lg">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-ui.select name="distributor_id" label="Distributor Tujuan" required>
                    <option value="">-- Pilih Distributor --</option>
                    @foreach ($distributor as $d)
                        <option value="{{ $d->id }}" @selected((string) old('distributor_id') === (string) $d->id)>{{ $d->nama }}</option>
                    @endforeach
                </x-ui.select>

                <x-ui.input name="tanggal" label="Tanggal PO" type="date" :value="today()->toDateString()" required />
            </div>
        </x-ui.card>

        <x-ui.card padding="lg">
            <x-slot:header>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Daftar Item PO</h2>
                        <p class="mt-0.5 text-[12px] text-muted-gray">Setiap baris wajib memilih tepat satu jenis: Bahan Baku atau Pigura Standar.</p>
                    </div>
                    <x-ui.button type="button" id="btn-tambah-po-item" variant="secondary" size="sm">+ Tambah Item</x-ui.button>
                </div>
            </x-slot:header>

            <div id="daftar-po-item" class="space-y-4"></div>

            <x-slot:footer>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <x-ui.button href="{{ route('stok.purchase-order.index') }}" variant="secondary">Batal</x-ui.button>
                    <x-ui.button type="submit" variant="primary">Simpan Sebagai Draft PO</x-ui.button>
                </div>
            </x-slot:footer>
        </x-ui.card>
    </form>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('form-po');
        const bahan = JSON.parse(form?.dataset.bahan || '[]');
        const standar = JSON.parse(form?.dataset.standar || '[]');
        const container = document.getElementById('daftar-po-item');
        const btnTambah = document.getElementById('btn-tambah-po-item');

        let idx = 0;

        const tambahBaris = () => {
            const i = idx++;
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
                    <div data-wrap="bahan" class="sm:col-span-4">
                        <label class="block text-[12px] font-medium text-ink-black mb-1.5 pl-2">Pilih Bahan Baku</label>
                        <select name="items[${i}][bahan_baku_id]" data-bahan-select class="w-full rounded-full bg-pure-white border border-ink-black/12 px-4 py-2.5 text-[14px] text-ink-black"></select>
                    </div>
                    <div data-wrap="standar" class="hidden sm:col-span-4">
                        <label class="block text-[12px] font-medium text-ink-black mb-1.5 pl-2">Pilih Pigura Standar</label>
                        <select name="items[${i}][pigura_standar_id]" data-standar-select disabled class="w-full rounded-full bg-pure-white border border-ink-black/12 px-4 py-2.5 text-[14px] text-ink-black"></select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[12px] font-medium text-ink-black mb-1.5 pl-2">Jumlah</label>
                        <input type="number" min="1" value="1" name="items[${i}][jumlah]" required class="w-full rounded-full bg-pure-white border border-ink-black/12 px-4 py-2.5 text-[14px] text-ink-black">
                    </div>
                    <div class="sm:col-span-3">
                        <label class="block text-[12px] font-medium text-ink-black mb-1.5 pl-2">Harga Kesepakatan</label>
                        <input type="number" min="0" step="100" name="items[${i}][harga_kesepakatan]" placeholder="Opsional" class="w-full rounded-full bg-pure-white border border-ink-black/12 px-4 py-2.5 text-[14px] text-ink-black">
                    </div>
                </div>
                <p data-po-warn class="hidden text-[12px] font-medium text-signal-warning pl-2"></p>
            `;

            const selBahan = row.querySelector('[data-bahan-select]');
            bahan.forEach((b) => {
                const opt = document.createElement('option');
                opt.value = b.id;
                opt.textContent = b.label;
                selBahan?.appendChild(opt);
            });

            const selStandar = row.querySelector('[data-standar-select]');
            standar.forEach((s) => {
                const opt = document.createElement('option');
                opt.value = s.id;
                opt.textContent = s.label;
                selStandar?.appendChild(opt);
            });

            container.appendChild(row);

            const jenisSel = row.querySelector('[data-jenis]');
            const wrapBahan = row.querySelector('[data-wrap="bahan"]');
            const wrapStandar = row.querySelector('[data-wrap="standar"]');
            const warnRow = row.querySelector('[data-po-warn]');

            const syncWarnRow = () => {
                const isBahan = jenisSel.value === 'bahan';
                const list = isBahan ? bahan : standar;
                const val = Number(isBahan ? selBahan?.value : selStandar?.value);
                const found = list.find((x) => Number(x.id) === val);
                if (warnRow) {
                    if (found?.po_info) {
                        warnRow.textContent = `Perhatian: ${found.nama} sudah masuk PO berjalan (${found.po_info}).`;
                        warnRow.classList.remove('hidden');
                    } else {
                        warnRow.textContent = '';
                        warnRow.classList.add('hidden');
                    }
                }
            };

            jenisSel?.addEventListener('change', () => {
                const isBahan = jenisSel.value === 'bahan';
                wrapBahan?.classList.toggle('hidden', !isBahan);
                wrapStandar?.classList.toggle('hidden', isBahan);
                if (selBahan) selBahan.disabled = !isBahan;
                if (selStandar) selStandar.disabled = isBahan;
                syncWarnRow();
            });

            selBahan?.addEventListener('change', syncWarnRow);
            selStandar?.addEventListener('change', syncWarnRow);
            syncWarnRow();

            row.querySelector('[data-hapus]')?.addEventListener('click', () => {
                if (container.querySelectorAll('[data-po-row]').length <= 1) return;
                row.remove();
            });
        };

        form?.addEventListener('submit', (e) => {
            const duplikat = [];
            container.querySelectorAll('[data-po-row]').forEach((row) => {
                const isBahan = row.querySelector('[data-jenis]')?.value === 'bahan';
                const list = isBahan ? bahan : standar;
                const val = Number(isBahan
                    ? row.querySelector('[data-bahan-select]')?.value
                    : row.querySelector('[data-standar-select]')?.value);
                const found = list.find((x) => Number(x.id) === val);
                if (found?.po_info) {
                    duplikat.push(`${found.nama} (${found.po_info})`);
                }
            });

            if (duplikat.length > 0) {
                const ok = window.confirm(
                    `Perhatian: Barang berikut sudah masuk Purchase Order berjalan:\n- ${duplikat.join('\n- ')}\n\nYakin tetap ingin membuat Draft PO manual tambahan?`
                );
                if (!ok) e.preventDefault();
            }
        });

        btnTambah?.addEventListener('click', tambahBaris);
        tambahBaris();
    });
</script>
@endpush
