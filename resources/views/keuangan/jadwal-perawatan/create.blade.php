@extends('layouts.app')

@section('title', 'Tambah Jadwal Perawatan — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Keuangan & Perawatan"
        title="tambah jadwal perawatan"
        subtitle="Tentukan tugas perawatan mesin, interval hari, dan tanggal pelaksanaan berikutnya."
        :back-url="route('keuangan.jadwal-perawatan.index')"
        back-label="Kembali ke Jadwal Perawatan" />

    <x-ui.card class="max-w-[720px]" padding="lg">
        <form method="POST" action="{{ route('keuangan.jadwal-perawatan.store') }}" class="space-y-5">
            @csrf

            <x-ui.input
                name="tugas"
                label="Nama Tugas Perawatan"
                maxlength="100"
                placeholder="Contoh: Ganti mata pisau mesin potong miter"
                required />

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-ui.input
                    name="interval_hari"
                    label="Interval Pengulangan (Hari)"
                    type="number"
                    min="1"
                    :value="30"
                    hint="Minimal 1 hari."
                    required />

                <x-ui.input
                    name="tanggal_berikutnya"
                    label="Tanggal Berikutnya"
                    type="date"
                    :value="today()->toDateString()"
                    required />
            </div>

            <div class="pt-4 border-t border-faint-border flex flex-wrap items-center justify-between gap-3">
                <x-ui.button href="{{ route('keuangan.jadwal-perawatan.index') }}" variant="secondary">
                    Batal
                </x-ui.button>
                <x-ui.button type="submit" variant="primary">
                    Simpan Jadwal
                </x-ui.button>
            </div>
        </form>
    </x-ui.card>
@endsection
