@extends('layouts.app')

@section('title', 'Laporan Keuangan — Pigura Matahari')

@push('head')
<style>
    @media print {
        @page {
            size: A4 portrait;
            margin: 18mm;
        }
        html, body {
            background: #ffffff !important;
            color: #000000 !important;
            font-size: 11pt !important;
            line-height: 1.45 !important;
            letter-spacing: 0 !important;
        }
    }
</style>
@endpush

@section('content')
@php
    $rp = fn (float|int $n): string => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $rpSigned = fn (float|int $n): string => ($n < 0 ? '-' : '') . $rp(abs($n));
    $labelMetode = ['tunai' => 'Tunai', 'transfer' => 'Transfer Bank', 'qris' => 'QRIS'];
    $labelKategori = ['bahan' => 'Bahan Baku', 'operasional' => 'Operasional', 'perawatan' => 'Perawatan Mesin', 'gaji' => 'Gaji Karyawan'];
    $labelPer = ['hari' => 'Per Hari', 'minggu' => 'Per Minggu', 'bulan' => 'Per Bulan'];
    $dariTampil = \Illuminate\Support\Carbon::parse($dari)->locale('id')->translatedFormat('d F Y');
    $sampaiTampil = \Illuminate\Support\Carbon::parse($sampai)->locale('id')->translatedFormat('d F Y');
    $tanggalCetak = now()->locale('id')->translatedFormat('d F Y, H:i');
    $tanggalTtd = now()->locale('id')->translatedFormat('d F Y');
@endphp

    {{-- ==================== TAMPILAN WEB (Disembunyikan Saat Cetak) ==================== --}}
    <div class="print:hidden">
        <x-ui.page-header
            eyebrow="Keuangan & Eksekutif"
            title="laporan keuangan"
            subtitle="Rekap pemasukan terverifikasi, pengeluaran, dan selisih bersih berdasarkan rentang tanggal.">
            <x-slot:actions>
                <x-ui.button href="{{ route('keuangan.dashboard') }}" variant="secondary">
                    Dashboard
                </x-ui.button>
                <x-ui.button type="button" onclick="window.print()" variant="dark">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V3h12v6"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="7" rx="1"/></svg>
                    <span>Cetak Laporan</span>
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
                :value="$rpSigned($selisih)"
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
                                <span class="font-medium text-ink-black tabular-nums">{{ $rp($val) }} <span class="text-[12px] text-muted-gray">({{ $p }}%)</span></span>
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
                                <span class="font-medium text-ink-black tabular-nums">{{ $rp($val) }} <span class="text-[12px] text-muted-gray">({{ $p }}%)</span></span>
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
                        <td class="px-6 py-4 text-right whitespace-nowrap tabular-nums">{{ $rp($row['omzet']) }}</td>
                        <td class="px-6 py-4 text-right whitespace-nowrap text-slate-ink tabular-nums">{{ $rp($row['pengeluaran']) }}</td>
                        <td class="px-6 py-4 text-right whitespace-nowrap font-semibold text-ink-black tabular-nums">
                            {{ $rpSigned($row['selisih']) }}
                        </td>
                    </tr>
                @endforeach

                <x-slot:footer>
                    <div class="flex flex-wrap items-center justify-between gap-4 text-[14px]">
                        <span class="font-semibold text-ink-black">Total Periode</span>
                        <div class="flex flex-wrap items-center gap-6 tabular-nums">
                            <span>Omzet: <strong class="font-semibold text-ink-black">{{ $rp($totalOmzet) }}</strong></span>
                            <span>Pengeluaran: <strong class="font-semibold text-ink-black">{{ $rp($totalPengeluaran) }}</strong></span>
                            <span>Selisih: <strong class="font-semibold text-shop-violet">{{ $rpSigned($selisih) }}</strong></span>
                        </div>
                    </div>
                </x-slot:footer>
            </x-ui.table>
        @endif
    </div>

    {{-- ==================== FORMAT CETAK DOKUMEN TULISAN RESMI (Print Only) ==================== --}}
    <article class="hidden print:block text-black bg-white">
        {{-- Kop Laporan --}}
        <header class="pb-4 border-b-2 border-black">
            <p class="text-[11pt] font-semibold tracking-wide uppercase">Pigura Matahari Purwokerto</p>
            <h1 class="mt-1 text-[16pt] font-semibold uppercase tracking-normal">Laporan Keuangan</h1>
            <div class="mt-2 text-[9.5pt] space-y-0.5">
                <p>Periode Laporan : {{ $dariTampil }} s/d {{ $sampaiTampil }} ({{ $labelPer[$per] ?? ucfirst($per) }})</p>
                <p>Tanggal Cetak   : {{ $tanggalCetak }} WIB &nbsp;|&nbsp; Dicetak oleh: {{ auth()->user()?->nama ?? 'Pemilik' }}</p>
            </div>
        </header>

        {{-- I. Ringkasan Keuangan --}}
        <section class="mt-5">
            <h2 class="text-[11pt] font-semibold uppercase border-b border-black pb-1">I. Ringkasan Keuangan</h2>
            <table class="w-full mt-2 text-[10.5pt] border-collapse">
                <tbody>
                    <tr>
                        <td class="py-1">Total Pemasukan / Omzet Terverifikasi</td>
                        <td class="py-1 text-right tabular-nums">{{ $rp($totalOmzet) }}</td>
                    </tr>
                    <tr>
                        <td class="py-1">Total Pengeluaran</td>
                        <td class="py-1 text-right tabular-nums">{{ $rp($totalPengeluaran) }}</td>
                    </tr>
                    <tr class="border-t border-black font-semibold">
                        <td class="py-1.5">Selisih Bersih ({{ $selisih >= 0 ? 'Surplus' : 'Defisit' }})</td>
                        <td class="py-1.5 text-right tabular-nums">{{ $rpSigned($selisih) }}</td>
                    </tr>
                </tbody>
            </table>
        </section>

        {{-- II. Rincian Pemasukan per Metode --}}
        <section class="mt-5">
            <h2 class="text-[11pt] font-semibold uppercase border-b border-black pb-1">II. Rincian Pemasukan Berdasarkan Metode Pembayaran</h2>
            <table class="w-full mt-2 text-[10pt] border-collapse">
                <tbody>
                    @foreach ($labelMetode as $kode => $nama)
                        @php
                            $val = (float) ($pemasukanPerMetode[$kode] ?? 0);
                            $p = $totalOmzet > 0 ? round(($val / $totalOmzet) * 100) : 0;
                        @endphp
                        <tr class="border-b border-gray-300">
                            <td class="py-1">{{ $nama }}</td>
                            <td class="py-1 text-right tabular-nums">{{ $rp($val) }} ({{ $p }}%)</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        {{-- III. Rincian Pengeluaran per Kategori --}}
        <section class="mt-5">
            <h2 class="text-[11pt] font-semibold uppercase border-b border-black pb-1">III. Rincian Pengeluaran Berdasarkan Kategori</h2>
            <table class="w-full mt-2 text-[10pt] border-collapse">
                <tbody>
                    @foreach ($labelKategori as $kode => $nama)
                        @php
                            $val = (float) ($perKategori[$kode] ?? 0);
                            $p = $totalPengeluaran > 0 ? round(($val / $totalPengeluaran) * 100) : 0;
                        @endphp
                        <tr class="border-b border-gray-300">
                            <td class="py-1">{{ $nama }}</td>
                            <td class="py-1 text-right tabular-nums">{{ $rp($val) }} ({{ $p }}%)</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        {{-- IV. Rekapitulasi Per Periode --}}
        <section class="mt-5">
            <h2 class="text-[11pt] font-semibold uppercase border-b border-black pb-1">IV. Rekapitulasi {{ $labelPer[$per] ?? ucfirst($per) }}</h2>
            @if ($rekap->isEmpty())
                <p class="mt-2 text-[10pt] italic">Tidak terdapat transaksi pemasukan maupun pengeluaran pada rentang tanggal ini.</p>
            @else
                <table class="w-full mt-2 text-[10pt] border-collapse">
                    <thead>
                        <tr class="border-b border-black">
                            <th class="py-1.5 text-left w-10">No.</th>
                            <th class="py-1.5 text-left">Periode</th>
                            <th class="py-1.5 text-right">Omzet Terverifikasi</th>
                            <th class="py-1.5 text-right">Pengeluaran</th>
                            <th class="py-1.5 text-right">Selisih</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rekap as $idx => $row)
                            <tr class="border-b border-gray-300">
                                <td class="py-1 tabular-nums">{{ $idx + 1 }}</td>
                                <td class="py-1">{{ $row['periode'] }}</td>
                                <td class="py-1 text-right tabular-nums">{{ $rp($row['omzet']) }}</td>
                                <td class="py-1 text-right tabular-nums">{{ $rp($row['pengeluaran']) }}</td>
                                <td class="py-1 text-right tabular-nums">{{ $rpSigned($row['selisih']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="border-t-2 border-black font-semibold">
                            <td colspan="2" class="py-1.5">TOTAL</td>
                            <td class="py-1.5 text-right tabular-nums">{{ $rp($totalOmzet) }}</td>
                            <td class="py-1.5 text-right tabular-nums">{{ $rp($totalPengeluaran) }}</td>
                            <td class="py-1.5 text-right tabular-nums">{{ $rpSigned($selisih) }}</td>
                        </tr>
                    </tfoot>
                </table>
            @endif
        </section>

        {{-- Catatan & Tanda Tangan --}}
        <footer class="mt-8 pt-3 border-t border-gray-400 text-[9.5pt]">
            <p>Catatan: Seluruh angka pemasukan/omzet hanya menghitung pembayaran yang telah berstatus terverifikasi.</p>
            <div class="mt-8 flex justify-end">
                <div class="text-center w-56">
                    <p>Purwokerto, {{ $tanggalTtd }}</p>
                    <p>Pemilik Pigura Matahari</p>
                    <div class="h-16"></div>
                    <p class="font-semibold underline">{{ auth()->user()?->nama ?? 'Pemilik' }}</p>
                </div>
            </div>
        </footer>
    </article>
@endsection
