@extends('layouts.app')

@section('title', 'Ubah Jadwal Perawatan — Pigura Matahari')

@section('content')
@php
    $tglNilai = $jadwal->tanggal_berikutnya instanceof \Carbon\CarbonInterface
        ? $jadwal->tanggal_berikutnya->toDateString()
        : (string) $jadwal->tanggal_berikutnya;
@endphp

    <x-ui.page-header
        eyebrow="Keuangan & Perawatan"
        title="ubah jadwal perawatan"
        subtitle="Perbarui nama tugas, interval pengulangan, atau tanggal jadwal berikutnya."
        :back-url="route('keuangan.jadwal-perawatan.index')"
        back-label="Kembali ke Jadwal Perawatan" />

    <x-ui.card class="max-w-[720px]" padding="lg">
        <form method="POST" action="{{ route('keuangan.jadwal-perawatan.update', $jadwal) }}" class="space-y-5">
            @csrf
            @method('PUT')

            <x-ui.input
                name="tugas"
                label="Nama Tugas Perawatan"
                maxlength="100"
                :value="$jadwal->tugas"
                required />

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-ui.input
                    name="interval_hari"
                    label="Interval Pengulangan (Hari)"
                    type="number"
                    min="1"
                    :value="$jadwal->interval_hari"
                    hint="Minimal 1 hari."
                    required />

                <x-ui.input
                    name="tanggal_berikutnya"
                    label="Tanggal Berikutnya"
                    type="date"
                    :value="$tglNilai"
                    required />
            </div>

            <div class="pt-4 border-t border-faint-border flex flex-wrap items-center justify-between gap-3">
                <x-ui.button href="{{ route('keuangan.jadwal-perawatan.index') }}" variant="secondary">
                    Batal
                </x-ui.button>
                <x-ui.button type="submit" variant="primary">
                    Simpan Perubahan
                </x-ui.button>
            </div>
        </form>
    </x-ui.card>
@endsection
