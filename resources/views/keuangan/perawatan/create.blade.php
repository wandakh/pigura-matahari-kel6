@extends('layouts.app')

@section('title', 'Konfirmasi Perawatan — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Perawatan Mesin"
        title="konfirmasi perawatan"
        subtitle="Catat pelaksanaan tugas perawatan mesin. Tanggal jadwal berikutnya akan dimajukan otomatis."
        :back-url="route('keuangan.perawatan.index')"
        back-label="Kembali ke Perawatan Jatuh Tempo" />

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <x-ui.card class="lg:col-span-7" padding="lg">
            <form method="POST" action="{{ route('keuangan.perawatan.store', $jadwal) }}" class="space-y-5">
                @csrf

                <x-ui.input
                    name="tanggal_dilaksanakan"
                    label="Tanggal Dilaksanakan"
                    type="date"
                    :value="today()->toDateString()"
                    max="{{ today()->toDateString() }}"
                    hint="Tidak boleh lebih dari hari ini."
                    required />

                <x-ui.textarea
                    name="catatan"
                    label="Catatan Pelaksanaan"
                    rows="4"
                    placeholder="Contoh: Mata pisau sudah diganti, mesin sudah dibersihkan dan dicek presisi." />

                <div class="pt-4 border-t border-faint-border flex flex-wrap items-center justify-between gap-3">
                    <x-ui.button href="{{ route('keuangan.perawatan.index') }}" variant="secondary">
                        Batal
                    </x-ui.button>
                    <x-ui.button type="submit" variant="primary">
                        Konfirmasi Perawatan Selesai
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>

        <x-ui.card variant="dark" class="lg:col-span-5" padding="lg">
            <x-slot:header>
                <p class="text-[12px] tracking-body-sm text-pure-white/60">Detail Jadwal</p>
                <h2 class="mt-1 text-[20px] font-medium tracking-display text-pure-white">{{ $jadwal->tugas }}</h2>
            </x-slot:header>

            <dl class="space-y-3 text-[14px]">
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-pure-white/60">Interval Pengulangan</dt>
                    <dd class="font-medium text-pure-white">Setiap {{ $jadwal->interval_hari }} hari</dd>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-pure-white/60">Jadwal Saat Ini</dt>
                    <dd class="font-medium text-pure-white">
                        {{ \Illuminate\Support\Carbon::parse($jadwal->tanggal_berikutnya)->locale('id')->translatedFormat('d M Y') }}
                    </dd>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-pure-white/60">Dikonfirmasi Oleh</dt>
                    <dd class="font-medium text-pure-white">{{ auth()->user()?->nama }}</dd>
                </div>
            </dl>

            <p class="mt-6 pt-5 border-t border-pure-white/12 text-[12px] leading-[1.55] text-pure-white/65">
                Saat disimpan, sistem akan mencatat riwayat pelaksanaan dan otomatis memajukan tanggal jadwal berikutnya sebesar {{ $jadwal->interval_hari }} hari dari tanggal pelaksanaan.
            </p>
        </x-ui.card>
    </div>
@endsection
