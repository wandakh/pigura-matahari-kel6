@extends('layouts.app')

@section('title', 'Buat Promosi — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Akun & CRM · Promosi"
        title="buat promosi"
        subtitle="Tambahkan penawaran khusus baru. Promosi yang aktif dalam periode tanggal hari ini akan tampil otomatis ke pelanggan."
        :back-url="route('crm.promosi.index')"
        back-label="Kembali ke Kelola Promosi" />

    <x-ui.card padding="lg">
        <form method="POST" action="{{ route('crm.promosi.store') }}" class="space-y-6">
            @csrf

            <x-ui.input
                name="judul"
                label="Judul Promosi"
                required
                maxlength="150"
                autofocus
                placeholder="Contoh: Diskon 15% Bingkai Custom Akhir Bulan" />

            <x-ui.textarea
                name="isi"
                label="Detail & Ketentuan Promosi"
                rows="3"
                placeholder="Jelaskan syarat atau keterangan tambahan untuk pelanggan." />

            <div class="rounded-[20px] bg-canvas-mist p-5 space-y-4">
                <div>
                    <p class="text-[14px] font-semibold text-ink-black">Aturan Potongan Harga Otomatis</p>
                    <p class="mt-0.5 text-[12px] text-muted-gray">Saat pelanggan memilih promosi ini di halaman pemesanan, potongan otomatis dihitung oleh sistem.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-ui.select name="jenis_potongan" label="Jenis Potongan" required>
                        <option value="persen" @selected(old('jenis_potongan', 'persen') === 'persen')>Persentase (%)</option>
                        <option value="nominal" @selected(old('jenis_potongan') === 'nominal')>Nominal Tetap (Rp / bingkai)</option>
                    </x-ui.select>

                    <x-ui.input
                        name="nilai_potongan"
                        label="Nilai Potongan"
                        type="number"
                        min="0"
                        step="any"
                        :value="old('nilai_potongan', 10)"
                        required
                        hint="Isi 1–100 untuk persen (%), atau nominal rupiah per bingkai." />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-ui.select name="berlaku_untuk" label="Berlaku Untuk Jenis Bingkai" required>
                        <option value="semua" @selected(old('berlaku_untuk', 'semua') === 'semua')>Semua Jenis (Standar & Custom)</option>
                        <option value="standar" @selected(old('berlaku_untuk') === 'standar')>Khusus Bingkai Standar (4R – 12R)</option>
                        <option value="custom" @selected(old('berlaku_untuk') === 'custom')>Khusus Bingkai Ukuran Custom</option>
                    </x-ui.select>

                    <x-ui.select name="model_id" label="Khusus Model Pigura (Opsional)" hint="Kosongkan bila berlaku untuk semua model.">
                        <option value="">Semua Model Pigura</option>
                        @foreach ($models as $m)
                            <option value="{{ $m->id }}" @selected((string) old('model_id') === (string) $m->id)>{{ $m->nama }}</option>
                        @endforeach
                    </x-ui.select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-ui.input
                    name="mulai"
                    label="Tanggal Mulai"
                    type="date"
                    hint="Kosongkan bila langsung berlaku." />

                <x-ui.input
                    name="selesai"
                    label="Tanggal Selesai"
                    type="date"
                    hint="Tidak boleh lebih awal dari tanggal mulai." />
            </div>

            <div class="pt-5 border-t border-faint-border flex flex-wrap items-center justify-between gap-3">
                <x-ui.button href="{{ route('crm.promosi.index') }}" variant="secondary">
                    Batal
                </x-ui.button>
                <x-ui.button type="submit" variant="primary">
                    <span>Simpan Promosi</span>
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                </x-ui.button>
            </div>
        </form>
    </x-ui.card>
@endsection
