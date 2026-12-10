@extends('layouts.app')

@section('title', 'Ubah Pengeluaran — Pigura Matahari')

@section('content')
@php
    $labelKategori = [
        'bahan'       => 'Bahan Baku',
        'operasional' => 'Operasional',
        'perawatan'   => 'Perawatan Mesin',
        'gaji'        => 'Gaji Karyawan',
    ];
    $katTerpilih = old('kategori', $pengeluaran->kategori);
    $tglNilai = $pengeluaran->tanggal instanceof \Carbon\CarbonInterface
        ? $pengeluaran->tanggal->toDateString()
        : (string) $pengeluaran->tanggal;
@endphp

    <x-ui.page-header
        eyebrow="Keuangan & Operasional"
        title="ubah pengeluaran"
        subtitle="Perbarui rincian catatan pengeluaran yang sudah tersimpan."
        :back-url="route('keuangan.pengeluaran.index')"
        back-label="Kembali ke Pengeluaran" />

    <x-ui.card class="max-w-[720px]" padding="lg">
        <form method="POST" action="{{ route('keuangan.pengeluaran.update', $pengeluaran) }}" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-ui.select name="kategori" label="Kategori" required>
                    @foreach ($kategoriList as $kat)
                        <option value="{{ $kat }}" @selected($katTerpilih === $kat)>
                            {{ $labelKategori[$kat] ?? ucfirst($kat) }}
                        </option>
                    @endforeach
                </x-ui.select>

                <x-ui.input name="tanggal" label="Tanggal" type="date" :value="$tglNilai" required />
            </div>

            <div id="wrap-karyawan" class="{{ $katTerpilih === 'gaji' ? '' : 'hidden' }}">
                <x-ui.select name="karyawan_id" label="Karyawan Penerima Gaji" hint="Wajib dipilih khusus kategori Gaji Karyawan.">
                    <option value="">— Pilih Karyawan —</option>
                    @foreach ($karyawan as $k)
                        <option value="{{ $k->id }}" @selected((string) old('karyawan_id', $pengeluaran->karyawan_id) === (string) $k->id)>
                            {{ $k->nama }}
                        </option>
                    @endforeach
                </x-ui.select>
            </div>

            <x-ui.input
                name="nominal"
                label="Nominal (Rp)"
                type="number"
                min="1"
                step="100"
                :value="(int) round((float) $pengeluaran->nominal)"
                required />

            <x-ui.textarea
                name="keterangan"
                label="Keterangan"
                rows="3"
                :value="$pengeluaran->keterangan" />

            <div class="pt-4 border-t border-faint-border flex flex-wrap items-center justify-between gap-3">
                <x-ui.button href="{{ route('keuangan.pengeluaran.index') }}" variant="secondary">
                    Batal
                </x-ui.button>
                <x-ui.button type="submit" variant="primary">
                    Simpan Perubahan
                </x-ui.button>
            </div>
        </form>
    </x-ui.card>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const kategori = document.getElementById('kategori');
        const wrap = document.getElementById('wrap-karyawan');
        const selectKaryawan = document.getElementById('karyawan_id');
        if (!kategori || !wrap) return;

        const sync = () => {
            const isGaji = kategori.value === 'gaji';
            wrap.classList.toggle('hidden', !isGaji);
            if (selectKaryawan) {
                selectKaryawan.required = isGaji;
                if (!isGaji) selectKaryawan.value = '';
            }
        };

        kategori.addEventListener('change', sync);
        sync();
    });
</script>
@endpush
