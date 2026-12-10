@extends('layouts.app')

@section('title', 'Penyesuaian Stok — Pigura Matahari')

@section('content')
@php
    $standarJson = $standar->map(fn ($s) => ['id' => $s->id, 'label' => "Pigura Standar {$s->ukuran} (stok: {$s->stok})"])->values();
    $bahanJson = $bahan->map(fn ($b) => ['id' => $b->id, 'label' => "{$b->nama} ({$b->satuan}, stok: {$b->stok})"])->values();
@endphp

    <x-ui.page-header
        eyebrow="Stok & Pengadaan · Koreksi Opname"
        title="penyesuaian stok"
        subtitle="Tambah, kurangi, atau set ulang jumlah stok fisik bahan baku maupun pigura standar (misal saat stok opname atau koreksi penerimaan)."
        :back-url="route('stok.pigura-standar.index')"
        back-label="Kembali ke Stok Pigura" />

    <x-ui.card padding="lg">
        <form id="form-penyesuaian"
              method="POST"
              action="{{ route('stok.penyesuaian.store') }}"
              data-standar="{{ json_encode($standarJson) }}"
              data-bahan="{{ json_encode($bahanJson) }}"
              class="space-y-5">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-ui.select name="jenis" label="Kategori Barang" required>
                    <option value="bahan_baku" @selected(old('jenis', 'bahan_baku') === 'bahan_baku')>Bahan Baku</option>
                    <option value="pigura_standar" @selected(old('jenis') === 'pigura_standar')>Pigura Standar</option>
                </x-ui.select>

                <x-ui.select name="aksi" label="Jenis Penyesuaian" required>
                    <option value="tambah" @selected(old('aksi', 'tambah') === 'tambah')>Tambah Stok (+)</option>
                    <option value="kurang" @selected(old('aksi') === 'kurang')>Kurangi Stok (-)</option>
                    <option value="atur" @selected(old('aksi') === 'atur')>Atur Langsung ke Angka (=)</option>
                </x-ui.select>
            </div>

            <x-ui.select name="item_id" label="Pilih Barang" data-old="{{ old('item_id') }}" required></x-ui.select>

            <x-ui.input name="jumlah" label="Jumlah" type="number" min="0" :value="1" required hint="Stok akhir tidak boleh kurang dari 0." />

            <div class="pt-4 border-t border-faint-border flex flex-wrap items-center justify-between gap-3">
                <x-ui.button href="{{ route('stok.menipis') }}" variant="secondary">Cek Stok Menipis</x-ui.button>
                <x-ui.button type="submit" variant="primary">Simpan Penyesuaian Stok</x-ui.button>
            </div>
        </form>
    </x-ui.card>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('form-penyesuaian');
        const standar = JSON.parse(form?.dataset.standar || '[]');
        const bahan = JSON.parse(form?.dataset.bahan || '[]');
        const jenisEl = document.getElementById('jenis');
        const itemEl = document.getElementById('item_id');

        const sync = () => {
            const list = (jenisEl?.value || 'bahan_baku') === 'pigura_standar' ? standar : bahan;
            const prev = itemEl.dataset.old || itemEl.value;
            itemEl.innerHTML = '';
            list.forEach((it) => {
                const opt = document.createElement('option');
                opt.value = it.id;
                opt.textContent = it.label;
                if (String(it.id) === String(prev)) opt.selected = true;
                itemEl.appendChild(opt);
            });
            itemEl.dataset.old = '';
        };

        jenisEl?.addEventListener('change', sync);
        sync();
    });
</script>
@endpush
