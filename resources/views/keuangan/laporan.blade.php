@extends('layouts.app')

@section('title', 'Laporan Keuangan — Pigura Matahari')

@section('content')
@php
    $rp = fn (float|int $n): string => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $labelMetode = ['tunai' => 'Tunai', 'transfer' => 'Transfer Bank', 'qris' => 'QRIS'];
    $labelKategori = ['bahan' => 'Bahan Baku', 'operasional' => 'Operasional', 'perawatan' => 'Perawatan Mesin', 'gaji' => 'Gaji Karyawan'];
    $labelPer = ['hari' => 'Per Hari', 'minggu' => 'Per Minggu', 'bulan' => 'Per Bulan'];
@endphp

    <x-ui.page-header
        eyebrow="Keuangan & Eksekutif"
        title="laporan keuangan"
        subtitle="Rekap pemasukan terverifikasi, pengeluaran, dan selisih bersih berdasarkan rentang tanggal.">
        <x-slot:actions>
            <x-ui.button href="{{ route('keuangan.dashboard') }}" variant="secondary">
                Dashboard
            </x-ui.button>
            <x-ui.button type="button" onclick="window.print()" variant="dark">
                Cetak Laporan
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    {{-- Filter Periode --}}
    <x-ui.card padding="md" class="mb-6">
        <form method="GET" action="{{ route('keuangan.laporan') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4 items-end">
            <div class="lg:col-span-3">
                <x-ui.input name="dari" label="Dari Tanggal" type="date" :value="$dari" required />
            </div>
            <div class="lg:col-span-3">
                <x-ui.input name="sampai" label="Sampai Tanggal" type="date" :value="$sampai" required />
            </div>
            <div class="lg:col-span-3">
                <x-ui.select name="per" label="Kelompokkan" required>
                    @foreach ($labelPer as $kode => $nama)
                        <option value="{{ $kode }}" @selected($per === $kode)>{{ $nama }}</option>
                    @endforeach
                </x-ui.select>
            </div>
            <div class="lg:col-span-3 flex flex-wrap items-center gap-2">
                <x-ui.button type="submit" variant="primary" class="flex-1">
                    Terapkan
                </x-ui.button>
                <x-ui.button href="{{ route('keuangan.laporan') }}" variant="secondary">
                    Reset
                </x-ui.button>
            </div>
        </form>
    </x-ui.card>

    {{-- Ringkasan Total --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-6">
        <x-ui.stat-card
            variant="dark"
            label="Total Omzet Terverifikasi"
            :value="$rp($totalOmzet)"
            :meta="$dari . ' s/d ' . $sampai"
            highlight />

        <x-ui.stat-card
            label="Total Pengeluaran"
            :value="$rp($totalPengeluaran)"
            meta="Seluruh kategori pengeluaran" />

        <x-ui.stat-card
            label="Selisih Bersih"
            :value="($selisih < 0 ? '-' : '') . $rp(abs($selisih))"
            :meta="$selisih >= 0 ? 'Surplus pada periode terpilih' : 'Defisit pada periode terpilih'" />
    </div>

    {{-- Rincian Metode & Kategori --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <x-ui.card padding="md">
            <x-slot:header>
                <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Pemasukan per Metode</h2>
                <p class="mt-1 text-[13px] text-muted-gray">Rekonsiliasi pembayaran terverifikasi sesuai rentang.</p>
            </x-slot:header>

            <div class="space-y-3.5">
                @foreach ($labelMetode as $kode => $nama)
                    @php
                        $val = (float) ($pemasukanPerMetode[$kode] ?? 0);
                        $p = $totalOmzet > 0 ? round(($val / $totalOmzet) * 100) : 0;
                    @endphp
                    <div>
                        <div class="flex items-center justify-between text-[14px] mb-1">
                            <span class="text-slate-ink">{{ $nama }}</span>
                            <span class="font-medium text-ink-black">{{ $rp($val) }} <span class="text-[12px] text-muted-gray">({{ $p }}%)</span></span>
                        </div>
                        <div class="h-2 rounded-full bg-canvas-mist overflow-hidden">
                            <div class="h-full rounded-full bg-shop-violet" style="width: {{ $p }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-ui.card>

        <x-ui.card padding="md">
            <x-slot:header>
                <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Pengeluaran per Kategori</h2>
                <p class="mt-1 text-[13px] text-muted-gray">Distribusi biaya pada periode terpilih.</p>
            </x-slot:header>

            <div class="space-y-3.5">
                @foreach ($labelKategori as $kode => $nama)
                    @php
                        $val = (float) ($perKategori[$kode] ?? 0);
                        $p = $totalPengeluaran > 0 ? round(($val / $totalPengeluaran) * 100) : 0;
                    @endphp
                    <div>
                        <div class="flex items-center justify-between text-[14px] mb-1">
                            <span class="text-slate-ink">{{ $nama }}</span>
                            <span class="font-medium text-ink-black">{{ $rp($val) }} <span class="text-[12px] text-muted-gray">({{ $p }}%)</span></span>
                        </div>
                        <div class="h-2 rounded-full bg-canvas-mist overflow-hidden">
                            <div class="h-full rounded-full bg-ink-black" style="width: {{ $p }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    </div>

    {{-- Tabel Rekap Periode --}}
    @if ($rekap->isEmpty())
        <x-ui.empty-state
            title="Belum ada transaksi pada rentang ini"
            description="Ubah rentang tanggal di atas untuk melihat rekap pemasukan dan pengeluaran." />
    @else
        <x-ui.table>
            <x-slot:toolbar>
                <div>
                    <h2 class="text-[16px] font-semibold tracking-display text-ink-black">Rekap {{ $labelPer[$per] ?? ucfirst($per) }}</h2>
                    <p class="text-[12px] text-muted-gray">{{ $rekap->count() }} periode tercatat.</p>
                </div>
                <x-ui.badge variant="neutral">{{ $dari }} s/d {{ $sampai }}</x-ui.badge>
            </x-slot:toolbar>

            <x-slot:head>
                <th class="px-6 py-3.5">Periode</th>
                <th class="px-6 py-3.5 text-right">Omzet Terverifikasi</th>
                <th class="px-6 py-3.5 text-right">Pengeluaran</th>
                <th class="px-6 py-3.5 text-right">Selisih</th>
            </x-slot:head>

            @foreach ($rekap as $row)
                <tr class="hover:bg-canvas-mist/40 transition-colors">
                    <td class="px-6 py-4 font-medium whitespace-nowrap">{{ $row['periode'] }}</td>
                    <td class="px-6 py-4 text-right whitespace-nowrap">{{ $rp($row['omzet']) }}</td>
                    <td class="px-6 py-4 text-right whitespace-nowrap text-slate-ink">{{ $rp($row['pengeluaran']) }}</td>
                    <td class="px-6 py-4 text-right whitespace-nowrap font-semibold text-ink-black">
                        {{ ($row['selisih'] < 0 ? '-' : '') . $rp(abs($row['selisih'])) }}
                    </td>
                </tr>
            @endforeach

            <x-slot:footer>
                <div class="flex flex-wrap items-center justify-between gap-4 text-[14px]">
                    <span class="font-semibold text-ink-black">Total Periode</span>
                    <div class="flex flex-wrap items-center gap-6">
                        <span>Omzet: <strong class="font-semibold text-ink-black">{{ $rp($totalOmzet) }}</strong></span>
                        <span>Pengeluaran: <strong class="font-semibold text-ink-black">{{ $rp($totalPengeluaran) }}</strong></span>
                        <span>Selisih: <strong class="font-semibold text-shop-violet">{{ ($selisih < 0 ? '-' : '') . $rp(abs($selisih)) }}</strong></span>
                    </div>
                </div>
            </x-slot:footer>
        </x-ui.table>
    @endif
@endsection
