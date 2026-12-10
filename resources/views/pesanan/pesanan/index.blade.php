@extends('layouts.app')

@section('title', 'Daftar Pesanan — Pigura Matahari')

@section('content')
@php
    $daftarStatus = [
        ''                    => 'Pesanan Aktif (Berjalan)',
        'semua'               => 'Semua Status',
        'menunggu_konfirmasi' => 'Menunggu Konfirmasi',
        'diterima'            => 'Diterima',
        'menunggu_bahan'      => 'Menunggu Bahan',
        'dikerjakan'          => 'Dikerjakan',
        'selesai'             => 'Selesai',
        'diambil_diantar'     => 'Diserahkan',
        'dibatalkan'          => 'Dibatalkan',
    ];

    $statusAktifFilter = $filter['status'] ?? '';
    $tabCepat = [
        ''                => 'Pesanan Aktif',
        'selesai'         => 'Selesai',
        'diambil_diantar' => 'Diserahkan',
        'dibatalkan'      => 'Dibatalkan',
        'semua'           => 'Semua',
    ];

    $statusBadge = function (string $s): array {
        return match ($s) {
            'menunggu_konfirmasi' => ['Menunggu Konfirmasi', 'outline'],
            'menunggu_bahan'      => ['Menunggu Bahan', 'outline'],
            'diterima'            => ['Diterima', 'accent'],
            'dikerjakan'          => ['Dikerjakan', 'accent'],
            'selesai'             => ['Selesai', 'dark'],
            'diambil_diantar'     => ['Diserahkan', 'neutral'],
            'dibatalkan'          => ['Dibatalkan', 'neutral'],
            default               => [ucfirst($s), 'neutral'],
        };
    };
@endphp

    <x-ui.page-header
        eyebrow="Pesanan & Pembayaran · Staf"
        title="daftar pesanan"
        subtitle="Secara bawaan menampilkan pesanan yang masih berjalan (menunggu konfirmasi, diterima, menunggu bahan, dan dikerjakan). Gunakan tab atau filter status untuk melihat riwayat selesai/diserahkan.">
        <x-slot:actions>
            <x-ui.button href="{{ route('pesanan.antrean.index') }}" variant="secondary">
                Antrean Konfirmasi
            </x-ui.button>
            <x-ui.button href="{{ route('pesanan.verifikasi.index') }}" variant="secondary">
                Verifikasi Pembayaran
            </x-ui.button>
            <x-ui.button href="{{ route('pesanan.pesanan.create') }}" variant="primary">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                <span>Catat Pesanan Toko</span>
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Tab Cepat Status -->
    <div class="mb-4 flex flex-wrap items-center gap-2">
        @foreach ($tabCepat as $kodeTab => $labelTab)
            @php
                $sedangTab = $statusAktifFilter === $kodeTab;
                $queryTab = array_filter([
                    'q'      => $filter['q'] ?? null,
                    'status' => $kodeTab !== '' ? $kodeTab : null,
                    'dari'   => $filter['dari'] ?? null,
                    'sampai' => $filter['sampai'] ?? null,
                ], fn ($v) => $v !== null && $v !== '');
            @endphp
            <a href="{{ route('pesanan.pesanan.index', $queryTab) }}"
               class="rounded-full px-4 py-1.5 text-[13px] tracking-body-sm transition {{ $sedangTab ? 'bg-ink-black text-pure-white font-medium shadow-pill' : 'surface-pill text-ink-black hover:bg-canvas-mist' }}">
                {{ $labelTab }}
            </a>
        @endforeach
    </div>

    <!-- Filter Form Card -->
    <x-ui.card class="mb-6" padding="sm">
        <form method="GET" action="{{ route('pesanan.pesanan.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
            <div class="lg:col-span-4">
                <x-ui.input name="q" label="Cari Nota / Pelanggan" :value="$filter['q'] ?? ''" placeholder="No. nota atau nama pelanggan..." />
            </div>
            <div class="lg:col-span-3">
                <x-ui.select name="status" label="Status">
                    @foreach ($daftarStatus as $val => $lbl)
                        <option value="{{ $val }}" @selected(($filter['status'] ?? '') === $val)>{{ $lbl }}</option>
                    @endforeach
                </x-ui.select>
            </div>
            <div class="lg:col-span-2">
                <x-ui.input name="dari" label="Dari Tanggal" type="date" :value="$filter['dari'] ?? ''" />
            </div>
            <div class="lg:col-span-2">
                <x-ui.input name="sampai" label="Sampai" type="date" :value="$filter['sampai'] ?? ''" />
            </div>
            <div class="lg:col-span-1 flex gap-2">
                <x-ui.button type="submit" variant="dark" class="w-full">Cari</x-ui.button>
            </div>
        </form>
    </x-ui.card>

    @if ($pesanan->isEmpty())
        <x-ui.empty-state
            title="{{ $statusAktifFilter === '' ? 'Tidak ada pesanan yang sedang berjalan' : 'Tidak ada pesanan ditemukan' }}"
            description="{{ $statusAktifFilter === '' ? 'Semua pesanan sudah selesai atau belum ada pesanan aktif. Pilih tab Selesai / Diserahkan / Semua untuk melihat riwayat.' : 'Ubah filter pencarian atau catat pesanan baru dari pelanggan di toko.' }}">
            <x-slot:action>
                <x-ui.button href="{{ route('pesanan.pesanan.index', ['status' => 'semua']) }}" variant="secondary">Lihat Semua Riwayat</x-ui.button>
                <x-ui.button href="{{ route('pesanan.pesanan.create') }}" variant="primary">Catat Pesanan Toko</x-ui.button>
            </x-slot:action>
        </x-ui.empty-state>
    @else
        <x-ui.table>
            <x-slot:toolbar>
                <p class="text-[15px] font-medium tracking-body text-ink-black">Daftar Pesanan</p>
                <p class="text-[12px] tracking-body-sm text-muted-gray">
                    Menampilkan {{ $pesanan->count() }} dari {{ $pesanan->total() }} pesanan
                </p>
            </x-slot:toolbar>

            <x-slot:head>
                <th class="px-6 py-3.5">No. Nota</th>
                <th class="px-6 py-3.5">Pelanggan</th>
                <th class="px-6 py-3.5">Jenis &amp; Asal</th>
                <th class="px-6 py-3.5">Tanggal</th>
                <th class="px-6 py-3.5">Status</th>
                <th class="px-6 py-3.5 text-right">Aksi</th>
            </x-slot:head>

            @foreach ($pesanan as $item)
                @php
                    [$tStatus, $vStatus] = $statusBadge($item->status);
                    $perluKonfirmasi = $item->status === 'menunggu_konfirmasi'
                        || ($item->status === 'menunggu_bahan' && $item->jenis === 'standar');
                    $stokKurangItem = $perluKonfirmasi && $item->jenis === 'standar' && $item->detail
                        ->filter(fn ($d) => $d->piguraStandar !== null)
                        ->groupBy('pigura_standar_id')
                        ->contains(fn ($grp) => $grp->sum('jumlah') > $grp->first()->piguraStandar->stok);
                    $transisiItem = $transisiMap->get($item->id, []);
                    $sisaItem = (float) ($sisaTagihanMap->get($item->id) ?? 0);
                    $bisaSerahkanCepat = $item->status === 'selesai' && (! \App\Services\PesananService::WAJIB_LUNAS_SEBELUM_PENYERAHAN || $sisaItem <= 0);
                @endphp
                <tr class="hover:bg-canvas-mist/40 transition-colors">
                    <td class="px-6 py-4 font-medium whitespace-nowrap">{{ $item->no_nota }}</td>
                    <td class="px-6 py-4">
                        <p class="font-medium text-ink-black">{{ $item->pelanggan?->nama ?? '-' }}</p>
                        @if ($item->pelanggan?->no_hp)
                            <p class="text-[12px] text-muted-gray">{{ $item->pelanggan->no_hp }}</p>
                        @endif
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="capitalize text-slate-ink">{{ $item->jenis }}</span>
                        <span class="text-muted-gray text-[12px]">&middot; {{ $item->asal }}</span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-muted-gray">
                        {{ \Carbon\Carbon::parse($item->tanggal_pesan)->locale('id')->translatedFormat('d M Y') }}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        @if (! empty($transisiItem))
                            <form method="POST"
                                  action="{{ route('pesanan.status', $item) }}"
                                  data-confirm=""
                                  data-status-form
                                  data-nota="{{ $item->no_nota }}"
                                  data-status-lama="{{ $tStatus }}"
                                  data-confirm-label="Ya, Ubah Status"
                                  class="inline-block">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="kembali" value="1">
                                <div class="relative inline-block">
                                    <select name="status"
                                            data-status-select
                                            aria-label="Ubah status {{ $item->no_nota }}"
                                            class="appearance-none rounded-full bg-shop-violet/10 border border-shop-violet/25 pl-3.5 pr-8 py-1 text-[12px] font-medium tracking-body-sm text-ink-black hover:bg-shop-violet/15 focus:outline-none focus:border-ink-black transition cursor-pointer">
                                        <option value="" selected>{{ $tStatus }}</option>
                                        @foreach ($transisiItem as $tujuan)
                                            <option value="{{ $tujuan }}">→ {{ $daftarStatus[$tujuan] ?? str_replace('_', ' ', ucfirst($tujuan)) }}</option>
                                        @endforeach
                                    </select>
                                    <svg class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 w-3 h-3 text-slate-ink" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                                </div>
                            </form>
                        @elseif ($bisaSerahkanCepat)
                            <form method="POST"
                                  action="{{ route('pesanan.serahkan', $item) }}"
                                  data-confirm=""
                                  data-status-form
                                  data-nota="{{ $item->no_nota }}"
                                  data-status-lama="Selesai (Lunas)"
                                  data-confirm-label="Ya, Serahkan Pesanan"
                                  class="inline-block">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="kembali" value="1">
                                <div class="relative inline-block">
                                    <select name="metode_penyerahan"
                                            data-status-select
                                            aria-label="Serahkan pesanan {{ $item->no_nota }}"
                                            class="appearance-none rounded-full bg-ink-black pl-3.5 pr-8 py-1 text-[12px] font-medium tracking-body-sm text-pure-white hover:bg-slate-ink focus:outline-none transition cursor-pointer">
                                        <option value="" selected class="text-ink-black bg-pure-white">Selesai (Lunas)</option>
                                        <option value="diambil" class="text-ink-black bg-pure-white">→ Diserahkan (Diambil)</option>
                                        <option value="diantar" class="text-ink-black bg-pure-white">→ Diserahkan (Diantar)</option>
                                    </select>
                                    <svg class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 w-3 h-3 text-pure-white/80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                                </div>
                            </form>
                        @else
                            <x-ui.badge :variant="$vStatus">{{ $tStatus }}</x-ui.badge>
                        @endif
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-right">
                        <div class="inline-flex items-center justify-end gap-2">
                            @if ($perluKonfirmasi && $stokKurangItem)
                                <x-ui.badge variant="warning">Stok Kurang</x-ui.badge>
                            @elseif ($perluKonfirmasi)
                                <x-ui.button href="{{ route('pesanan.antrean.show', $item) }}" variant="primary" size="sm">
                                    Konfirmasi
                                </x-ui.button>
                            @endif
                            <x-ui.button href="{{ route('pesanan.pesanan.show', $item) }}" variant="secondary" size="sm">
                                Kelola
                            </x-ui.button>
                        </div>
                    </td>
                </tr>
            @endforeach

            @if ($pesanan->hasPages())
                <x-slot:footer>{{ $pesanan->links('components.ui.pagination') }}</x-slot:footer>
            @endif
        </x-ui.table>
    @endif
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('form[data-status-form]').forEach((form) => {
            const select = form.querySelector('[data-status-select]');
            if (!select) return;

            select.addEventListener('change', () => {
                if (!select.value) return;
                const nota = form.dataset.nota || 'pesanan ini';
                const statusLama = form.dataset.statusLama || '';
                const statusBaru = (select.options[select.selectedIndex]?.text || '').replace(/^→\s*/, '').trim();

                form.dataset.confirmed = 'false';
                form.dataset.confirmTitle = `Ubah Status ${nota}?`;
                form.dataset.confirm = `Status pesanan ${nota} akan diubah dari "${statusLama}" menjadi "${statusBaru}". Perpindahan status ini tidak dapat dibatalkan.`;
                form.requestSubmit();
            });

            form.addEventListener('confirm-cancelled', () => {
                select.value = '';
            });
        });
    });
</script>
@endpush
