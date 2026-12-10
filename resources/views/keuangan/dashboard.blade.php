@extends('layouts.app')

@section('title', 'Dashboard Pemilik — Pigura Matahari')

@section('content')
@php
    $rp = fn (float|int $n): string => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $labelMetode = ['tunai' => 'Tunai', 'transfer' => 'Transfer Bank', 'qris' => 'QRIS'];
    $labelKategori = ['bahan' => 'Bahan Baku', 'operasional' => 'Operasional', 'perawatan' => 'Perawatan Mesin', 'gaji' => 'Gaji Karyawan'];
    $maxOmzet7 = max(1, (float) ($omzet7->max('omzet') ?? 0));
    $totalPeringatan = $stokMenipis->count() + $perawatanJatuhTempo->count();
@endphp

    <x-ui.page-header
        eyebrow="Keuangan & Eksekutif"
        title="dashboard pemilik"
        subtitle="Ringkasan omzet terverifikasi, sisa tagihan berjalan, pengeluaran bulan ini, serta peringatan operasional toko.">
        <x-slot:actions>
            <x-ui.button href="{{ route('keuangan.laporan') }}" variant="secondary">
                Laporan Keuangan
            </x-ui.button>
            <x-ui.button href="{{ route('keuangan.pengeluaran.create') }}" variant="primary">
                + Catat Pengeluaran
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    {{-- Metrik Utama --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-6">
        <x-ui.stat-card
            variant="dark"
            label="Omzet 30 Hari Terakhir"
            :value="$rp($totalOmzet30)"
            :meta="'7 hari: ' . $rp($totalOmzet7) . ' · Hari ini: ' . $rp($ringkasan['harian']['pemasukan'])"
            highlight />

        <x-ui.stat-card
            label="Pengeluaran Bulan Ini"
            :value="$rp($pengeluaranBulanIni)"
            :meta="'Selisih bulan ini: ' . $rp($ringkasan['bulanan']['selisih'])" />

        <x-ui.stat-card
            label="Sisa Tagihan Berjalan"
            :value="$rp($sisaTagihanTotal)"
            :meta="$sisaTagihanList->count() . ' pesanan belum lunas'" />

        <x-ui.stat-card
            label="Peringatan Operasional"
            :value="$totalPeringatan . ' item'"
            :meta="$stokMenipis->count() . ' stok menipis · ' . $perawatanJatuhTempo->count() . ' perawatan jatuh tempo'" />
    </div>

    {{-- Ringkasan Periode + Antrean Operasional --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-6">
        <x-ui.card class="lg:col-span-8" padding="md">
            <x-slot:header>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Ringkasan Arus Kas</h2>
                        <p class="mt-1 text-[13px] tracking-body-sm text-muted-gray">Pemasukan hanya menghitung pembayaran yang sudah terverifikasi.</p>
                    </div>
                    <x-ui.badge variant="neutral">{{ $ringkasan['bulanan']['bulan'] }}</x-ui.badge>
                </div>
            </x-slot:header>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                @foreach ([
                    ['judul' => 'Hari Ini', 'ket' => today()->locale('id')->translatedFormat('d M Y'), 'data' => $ringkasan['harian']],
                    ['judul' => '7 Hari Terakhir', 'ket' => $ringkasan['mingguan']['rentang'], 'data' => $ringkasan['mingguan']],
                    ['judul' => 'Bulan Berjalan', 'ket' => $ringkasan['bulanan']['bulan'], 'data' => $ringkasan['bulanan']],
                ] as $blok)
                    <div class="rounded-[20px] bg-canvas-mist p-5 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[13px] font-semibold tracking-body text-ink-black">{{ $blok['judul'] }}</p>
                            <span class="text-[11px] tracking-body-sm text-muted-gray">{{ $blok['ket'] }}</span>
                        </div>
                        <div class="space-y-1.5 text-[13px] tracking-body">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-muted-gray">Pemasukan</span>
                                <span class="font-medium text-ink-black">{{ $rp($blok['data']['pemasukan']) }}</span>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-muted-gray">Pengeluaran</span>
                                <span class="font-medium text-slate-ink">{{ $rp($blok['data']['pengeluaran']) }}</span>
                            </div>
                            <div class="pt-2 border-t border-faint-border flex items-center justify-between gap-2">
                                <span class="text-muted-gray">Selisih</span>
                                <span class="font-semibold text-ink-black">{{ $rp($blok['data']['selisih']) }}</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-ui.card>

        <x-ui.card class="lg:col-span-4" padding="md">
            <x-slot:header>
                <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Antrean Operasional</h2>
                <p class="mt-1 text-[13px] tracking-body-sm text-muted-gray">Status transaksi yang perlu perhatian staf.</p>
            </x-slot:header>

            <div class="space-y-3">
                <a href="{{ route('pesanan.antrean.index') }}"
                   class="flex items-center justify-between rounded-[20px] bg-canvas-mist px-4 py-3.5 hover:bg-faint-border/70 transition-colors">
                    <div>
                        <p class="text-[14px] font-medium text-ink-black">Menunggu Konfirmasi</p>
                        <p class="text-[12px] text-muted-gray">Pengajuan pesanan daring baru</p>
                    </div>
                    <x-ui.badge :variant="$antrean['menunggu_konfirmasi'] > 0 ? 'accent' : 'neutral'">
                        {{ $antrean['menunggu_konfirmasi'] }}
                    </x-ui.badge>
                </a>

                <a href="{{ route('pesanan.verifikasi.index') }}"
                   class="flex items-center justify-between rounded-[20px] bg-canvas-mist px-4 py-3.5 hover:bg-faint-border/70 transition-colors">
                    <div>
                        <p class="text-[14px] font-medium text-ink-black">Verifikasi Pembayaran</p>
                        <p class="text-[12px] text-muted-gray">Bukti transfer &amp; QRIS masuk</p>
                    </div>
                    <x-ui.badge :variant="$antrean['menunggu_verifikasi'] > 0 ? 'accent' : 'neutral'">
                        {{ $antrean['menunggu_verifikasi'] }}
                    </x-ui.badge>
                </a>

                <a href="{{ route('pesanan.pesanan.index') }}"
                   class="flex items-center justify-between rounded-[20px] bg-canvas-mist px-4 py-3.5 hover:bg-faint-border/70 transition-colors">
                    <div>
                        <p class="text-[14px] font-medium text-ink-black">Sedang Dikerjakan</p>
                        <p class="text-[12px] text-muted-gray">Status diterima &amp; dikerjakan</p>
                    </div>
                    <x-ui.badge variant="dark">{{ $antrean['sedang_dikerjakan'] }}</x-ui.badge>
                </a>
            </div>
        </x-ui.card>
    </div>

    {{-- Tren Omzet 7 Hari + Metode Pembayaran + Pengeluaran per Kategori --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-6">
        <x-ui.card class="lg:col-span-5" padding="md">
            <x-slot:header>
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Omzet 7 Hari Terakhir</h2>
                    <span class="text-[13px] font-medium text-shop-violet">{{ $rp($totalOmzet7) }}</span>
                </div>
            </x-slot:header>

            @if ($omzet7->isEmpty())
                <p class="text-[14px] text-muted-gray py-6 text-center">Belum ada pemasukan terverifikasi dalam 7 hari terakhir.</p>
            @else
                <div class="space-y-3">
                    @foreach ($omzet7 as $baris)
                        @php $persen = min(100, max(4, round(((float) $baris->omzet / $maxOmzet7) * 100))); @endphp
                        <div>
                            <div class="flex items-center justify-between text-[13px] mb-1">
                                <span class="text-slate-ink">{{ \Illuminate\Support\Carbon::parse($baris->tanggal)->locale('id')->translatedFormat('d M Y') }}</span>
                                <span class="font-medium text-ink-black">{{ $rp((float) $baris->omzet) }}</span>
                            </div>
                            <div class="h-2 rounded-full bg-canvas-mist overflow-hidden">
                                <div class="h-full rounded-full bg-shop-violet" style="width: {{ $persen }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.card>

        <x-ui.card class="lg:col-span-4" padding="md">
            <x-slot:header>
                <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Pemasukan per Metode</h2>
                <p class="mt-1 text-[13px] text-muted-gray">Rekonsiliasi 30 hari terakhir &amp; hari ini.</p>
            </x-slot:header>

            <div class="space-y-3">
                @foreach ($labelMetode as $kode => $nama)
                    @php
                        $val30 = (float) ($pemasukanPerMetode30[$kode] ?? 0);
                        $valHari = (float) ($metodeHariIni[$kode] ?? 0);
                        $p = $totalOmzet30 > 0 ? round(($val30 / $totalOmzet30) * 100) : 0;
                    @endphp
                    <div class="rounded-[20px] bg-canvas-mist px-4 py-3">
                        <div class="flex items-center justify-between text-[14px]">
                            <span class="font-medium text-ink-black">{{ $nama }}</span>
                            <span class="font-semibold text-ink-black">{{ $rp($val30) }}</span>
                        </div>
                        <div class="mt-1 flex items-center justify-between text-[12px] text-muted-gray">
                            <span>Hari ini: {{ $rp($valHari) }}</span>
                            <span>{{ $p }}%</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-ui.card>

        <x-ui.card class="lg:col-span-3" padding="md">
            <x-slot:header>
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Pengeluaran</h2>
                    <a href="{{ route('keuangan.pengeluaran.index') }}" class="text-[12px] font-medium text-shop-violet hover:underline">Lihat</a>
                </div>
                <p class="mt-1 text-[13px] text-muted-gray">Komposisi bulan berjalan.</p>
            </x-slot:header>

            <div class="space-y-3">
                @foreach ($labelKategori as $kode => $nama)
                    @php $val = (float) ($pengeluaranPerKategori[$kode] ?? 0); @endphp
                    <div class="flex items-center justify-between text-[14px]">
                        <span class="text-slate-ink">{{ $nama }}</span>
                        <span class="font-medium text-ink-black">{{ $rp($val) }}</span>
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    </div>

    {{-- Sisa Tagihan Pesanan Berjalan --}}
    <div class="mb-6">
        <div class="flex items-center justify-between gap-3 mb-3">
            <div>
                <h2 class="text-[20px] font-semibold tracking-display text-ink-black">Sisa Tagihan Pesanan Berjalan</h2>
                <p class="text-[13px] text-muted-gray">20 pesanan teratas dengan sisa tagihan belum lunas.</p>
            </div>
            <x-ui.badge variant="dark">Total: {{ $rp($sisaTagihanTotal) }}</x-ui.badge>
        </div>

        @if ($sisaTagihanList->isEmpty())
            <x-ui.empty-state
                title="Tidak ada sisa tagihan berjalan"
                description="Seluruh pesanan yang sudah dikonfirmasi telah lunas terverifikasi." />
        @else
            <x-ui.table>
                <x-slot:head>
                    <th class="px-6 py-3.5">No. Nota</th>
                    <th class="px-6 py-3.5">Status</th>
                    <th class="px-6 py-3.5 text-right">Total</th>
                    <th class="px-6 py-3.5 text-right">Terverifikasi</th>
                    <th class="px-6 py-3.5 text-right">Sisa Tagihan</th>
                    <th class="px-6 py-3.5 text-right">Aksi</th>
                </x-slot:head>

                @foreach ($sisaTagihanList as $row)
                    <tr class="hover:bg-canvas-mist/40 transition-colors">
                        <td class="px-6 py-4 font-medium whitespace-nowrap">{{ $row->no_nota }}</td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <x-ui.badge variant="neutral">{{ str_replace('_', ' ', ucfirst($row->status)) }}</x-ui.badge>
                        </td>
                        <td class="px-6 py-4 text-right whitespace-nowrap">{{ $rp((float) $row->total_harga) }}</td>
                        <td class="px-6 py-4 text-right whitespace-nowrap text-muted-gray">{{ $rp((float) $row->total_dibayar) }}</td>
                        <td class="px-6 py-4 text-right whitespace-nowrap font-semibold text-ink-black">{{ $rp((float) $row->sisa_tagihan) }}</td>
                        <td class="px-6 py-4 text-right whitespace-nowrap">
                            <x-ui.button href="{{ route('pesanan.pesanan.show', $row->pesanan_id) }}" variant="secondary" size="sm">
                                Detail
                            </x-ui.button>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </div>

    {{-- Top Pelanggan, Stok Menipis, Perawatan Jatuh Tempo --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <x-ui.card padding="md">
            <x-slot:header>
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Top 5 Pelanggan</h2>
                    <a href="{{ route('crm.pelanggan.index') }}" class="text-[12px] font-medium text-shop-violet hover:underline">Kelola</a>
                </div>
            </x-slot:header>

            @if ($topPelanggan->isEmpty())
                <p class="text-[14px] text-muted-gray py-4 text-center">Belum ada riwayat pesanan pelanggan.</p>
            @else
                <div class="space-y-3">
                    @foreach ($topPelanggan as $pl)
                        <div class="flex items-center justify-between gap-3 rounded-[20px] bg-canvas-mist px-4 py-3">
                            <div class="min-w-0">
                                <p class="text-[14px] font-medium text-ink-black truncate">{{ $pl->nama }}</p>
                                <p class="text-[12px] text-muted-gray">{{ ucfirst($pl->jenis) }} · {{ $pl->total_pesanan }} pesanan</p>
                            </div>
                            <span class="text-[13px] font-semibold text-ink-black shrink-0">{{ $rp((float) $pl->total_belanja) }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.card>

        <x-ui.card padding="md">
            <x-slot:header>
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Stok Menipis</h2>
                    @if (\Illuminate\Support\Facades\Route::has('stok.menipis'))
                        <a href="{{ route('stok.menipis') }}" class="text-[12px] font-medium text-shop-violet hover:underline">Lihat Semua</a>
                    @endif
                </div>
            </x-slot:header>

            @if ($stokMenipis->isEmpty())
                <p class="text-[14px] text-muted-gray py-4 text-center">Semua stok bahan baku dan pigura standar aman.</p>
            @else
                <div class="space-y-3">
                    @foreach ($stokMenipis->take(8) as $st)
                        <div class="flex items-center justify-between gap-3 rounded-[20px] bg-canvas-mist px-4 py-3">
                            <div class="min-w-0">
                                <p class="text-[14px] font-medium text-ink-black truncate">{{ $st->barang }}</p>
                                <p class="text-[12px] text-muted-gray">{{ $st->jenis === 'bahan_baku' ? 'Bahan Baku' : 'Pigura Standar' }} · Min. {{ $st->batas_minimum }}</p>
                            </div>
                            <x-ui.badge variant="dark">Sisa {{ $st->stok }}</x-ui.badge>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.card>

        <x-ui.card padding="md">
            <x-slot:header>
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Perawatan Jatuh Tempo</h2>
                    <a href="{{ route('keuangan.perawatan.index') }}" class="text-[12px] font-medium text-shop-violet hover:underline">Semua</a>
                </div>
            </x-slot:header>

            @if ($perawatanJatuhTempo->isEmpty())
                <p class="text-[14px] text-muted-gray py-4 text-center">Tidak ada perawatan mesin yang jatuh tempo hari ini.</p>
            @else
                <div class="space-y-3">
                    @foreach ($perawatanJatuhTempo as $jw)
                        <div class="flex items-center justify-between gap-3 rounded-[20px] bg-canvas-mist px-4 py-3">
                            <div class="min-w-0">
                                <p class="text-[14px] font-medium text-ink-black truncate">{{ $jw->tugas }}</p>
                                <p class="text-[12px] text-muted-gray">Jadwal: {{ \Illuminate\Support\Carbon::parse($jw->tanggal_berikutnya)->locale('id')->translatedFormat('d M Y') }}</p>
                            </div>
                            <x-ui.button href="{{ route('keuangan.perawatan.create', $jw->id) }}" variant="secondary" size="sm">
                                Konfirmasi
                            </x-ui.button>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.card>
    </div>
@endsection
