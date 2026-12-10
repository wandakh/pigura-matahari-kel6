@extends('layouts.app')

@section('title', 'Kelola Pesanan ' . $pesanan->no_nota . ' — Pigura Matahari')

@section('content')
@php
    $totalHarga = (float) ($tagihan->total_harga ?? 0);
    $totalDibayar = (float) ($tagihan->total_dibayar ?? 0);
    $sisaTagihan = (float) ($tagihan->sisa_tagihan ?? 0);

    $bisaKonfirmasi = $pesanan->status === 'menunggu_konfirmasi'
        || ($pesanan->status === 'menunggu_bahan' && $pesanan->jenis === 'standar');

    $stokKurang = $bisaKonfirmasi
        ? $pesanan->detail
            ->filter(fn ($d) => $d->piguraStandar && $d->piguraStandar->stok < $d->jumlah)
            ->map(fn ($d) => [
                'ukuran' => $d->piguraStandar->ukuran,
                'butuh'  => $d->jumlah,
                'stok'   => $d->piguraStandar->stok,
            ])->values()
        : collect();

    $bisaBayar = in_array($pesanan->status, \App\Services\PesananService::STATUS_BISA_BAYAR, true)
        && $sisaTagihan > 0
        && ! $pesanan->pembayaran->contains('status', 'menunggu_verifikasi');

    $bisaBatal = in_array($pesanan->status, \App\Services\PesananService::STATUS_BISA_DIBATALKAN, true);
    $sudahBayarAktif = $pesanan->pembayaran->where('status', '<>', 'ditolak')->isNotEmpty();

    $akunJson = $akunPembayaran->map(fn ($a) => [
        'id'          => $a->id,
        'metode'      => $a->metode,
        'atas_nama'   => $a->atas_nama,
        'nama_bank'   => $a->nama_bank,
        'no_rekening' => $a->no_rekening,
    ])->values();
@endphp

    <x-ui.page-header
        eyebrow="Detail Pesanan · {{ strtoupper($pesanan->asal) }}"
        title="{{ $pesanan->no_nota }}"
        subtitle="Pelanggan: {{ $pesanan->pelanggan?->nama ?? '-' }} · Jenis: {{ ucfirst($pesanan->jenis) }} · Status: {{ str_replace('_', ' ', $pesanan->status) }}"
        :back-url="route('pesanan.pesanan.index')"
        back-label="Kembali ke Daftar Pesanan">
        <x-slot:actions>
            <x-ui.badge variant="accent">{{ str_replace('_', ' ', ucfirst($pesanan->status)) }}</x-ui.badge>
            @if ($bisaBatal)
                <form method="POST"
                      action="{{ route('pesanan.batalkan', $pesanan) }}"
                      data-confirm-title="Batalkan Pesanan {{ $pesanan->no_nota }}?"
                      data-confirm="Stok pigura standar akan dikembalikan otomatis apabila pesanan sudah diterima.">
                    @csrf
                    @method('PATCH')
                    <x-ui.button type="submit" variant="danger" size="sm">Batalkan Pesanan</x-ui.button>
                </form>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <section class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-8">
        <x-ui.stat-card label="Total Tagihan" value="Rp {{ number_format($totalHarga, 0, ',', '.') }}" />
        <x-ui.stat-card label="Terverifikasi" value="Rp {{ number_format($totalDibayar, 0, ',', '.') }}" />
        <x-ui.stat-card variant="dark" label="Sisa Tagihan" value="Rp {{ number_format($sisaTagihan, 0, ',', '.') }}" :highlight="$sisaTagihan > 0" />
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Kiri: Item & Riwayat Pembayaran -->
        <div class="lg:col-span-7 space-y-6">
            <x-ui.table>
                <x-slot:toolbar>
                    <p class="text-[15px] font-medium text-ink-black">Item Pesanan</p>
                    <span class="text-[12px] text-muted-gray">Dicatat oleh {{ $pesanan->pencatat?->nama ?? 'Belum dikonfirmasi' }}</span>
                </x-slot:toolbar>
                <x-slot:head>
                    <th class="px-6 py-3.5">Model &amp; Warna</th>
                    <th class="px-6 py-3.5">Ukuran</th>
                    <th class="px-6 py-3.5">Qty</th>
                    <th class="px-6 py-3.5 text-right">Subtotal</th>
                </x-slot:head>
                @foreach ($pesanan->detail as $d)
                    <tr>
                        <td class="px-6 py-4">
                            <p class="font-medium">{{ $d->modelPigura?->nama ?? '-' }}</p>
                            <p class="text-[12px] text-muted-gray">{{ $d->warna?->nama_warna ?? 'Standar' }}</p>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-slate-ink">
                            @if ($d->piguraStandar)
                                Standar {{ $d->piguraStandar->ukuran }}
                            @else
                                {{ rtrim(rtrim((string) $d->panjang_cm, '0'), '.') }} &times; {{ rtrim(rtrim((string) $d->lebar_cm, '0'), '.') }} cm
                            @endif
                        </td>
                        <td class="px-6 py-4">{{ $d->jumlah }}</td>
                        <td class="px-6 py-4 text-right whitespace-nowrap">Rp {{ number_format($d->jumlah * $d->harga_satuan, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </x-ui.table>

            <x-ui.card padding="lg">
                <x-slot:header>
                    <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Riwayat Pembayaran</h2>
                </x-slot:header>

                @if ($pesanan->pembayaran->isEmpty())
                    <p class="text-[14px] text-muted-gray">Belum ada pembayaran tercatat.</p>
                @else
                    <div class="space-y-3">
                        @foreach ($pesanan->pembayaran as $b)
                            <div class="rounded-[20px] bg-canvas-mist p-4 flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p class="text-[15px] font-medium text-ink-black">
                                        Rp {{ number_format((float) $b->nominal, 0, ',', '.') }}
                                        <span class="text-[12px] text-muted-gray font-normal">&middot; {{ strtoupper($b->jenis) }} &middot; {{ strtoupper($b->metode) }}</span>
                                    </p>
                                    <p class="mt-0.5 text-[12px] text-muted-gray">
                                        Status: {{ str_replace('_', ' ', $b->status) }}
                                        @if ($b->no_referensi) &middot; Ref: {{ $b->no_referensi }} @endif
                                    </p>
                                </div>
                                @if ($b->status === 'menunggu_verifikasi')
                                    <x-ui.button href="{{ route('pesanan.verifikasi.show', $b) }}" variant="primary" size="sm">
                                        Periksa Bukti
                                    </x-ui.button>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>
        </div>

        <!-- Kanan: Konfirmasi, Status, Penyerahan, dan Pembayaran Toko -->
        <aside class="lg:col-span-5 space-y-6">
            @if ($bisaKonfirmasi)
                <x-ui.card padding="lg">
                    <x-slot:header>
                        <h2 class="text-[18px] font-semibold tracking-display text-ink-black">
                            {{ $pesanan->status === 'menunggu_bahan' ? 'Terima Ulang Pesanan' : 'Konfirmasi & Terima Pesanan' }}
                        </h2>
                        <p class="mt-1 text-[13px] text-muted-gray">
                            Terima pesanan agar status berubah menjadi <strong>diterima</strong> dan pelanggan bisa langsung mengunggah bukti pembayaran.
                        </p>
                    </x-slot:header>

                    @if ($stokKurang->isNotEmpty())
                        <div class="mb-4 rounded-[20px] bg-ink-black text-pure-white p-4">
                            <p class="text-[13px] font-medium">Stok Pigura Standar Belum Cukup</p>
                            <p class="mt-1 text-[12px] text-pure-white/70">
                                Jika dikonfirmasi sekarang, status akan menjadi <strong>menunggu bahan</strong> tanpa memotong stok.
                            </p>
                            <div class="mt-2.5 flex flex-wrap gap-1.5">
                                @foreach ($stokKurang as $k)
                                    <span class="rounded-full bg-pure-white/12 px-3 py-1 text-[11px] text-pure-white">
                                        {{ $k['ukuran'] }}: butuh {{ $k['butuh'] }}, stok {{ $k['stok'] }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('pesanan.antrean.konfirmasi', $pesanan) }}" class="space-y-4">
                        @csrf
                        <x-ui.input
                            name="target_selesai"
                            label="Target Selesai"
                            type="date"
                            :value="$pesanan->target_selesai"
                            min="{{ today()->toDateString() }}" />
                        <x-ui.input
                            name="kontak_dihubungi"
                            label="Kontak Dihubungi"
                            :value="$pesanan->kontak_dihubungi"
                            maxlength="20" />
                        <x-ui.button type="submit" variant="primary" size="lg" class="w-full">
                            Konfirmasi &amp; Terima Pesanan
                        </x-ui.button>
                    </form>

                    @if ($pesanan->status === 'menunggu_konfirmasi')
                        <div class="mt-4 pt-4 border-t border-faint-border">
                            <form method="POST"
                                  action="{{ route('pesanan.antrean.tolak', $pesanan) }}"
                                  data-confirm-title="Tolak Pengajuan {{ $pesanan->no_nota }}?"
                                  data-confirm="Pengajuan pesanan daring ini akan ditolak dan dibatalkan. Stok belum terpotong."
                                  data-confirm-label="Tolak Pengajuan">
                                @csrf
                                <x-ui.button type="submit" variant="danger" size="sm" class="w-full">
                                    Tolak Pengajuan
                                </x-ui.button>
                            </form>
                        </div>
                    @endif
                </x-ui.card>
            @endif

            @if (! empty($transisi))
                <x-ui.card padding="lg">
                    <x-slot:header>
                        <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Perbarui Status Pengerjaan</h2>
                    </x-slot:header>
                    <form method="POST" action="{{ route('pesanan.status', $pesanan) }}" class="space-y-4">
                        @csrf
                        @method('PATCH')
                        <x-ui.select name="status" label="Pindah ke Status" required>
                            @foreach ($transisi as $t)
                                <option value="{{ $t }}">{{ str_replace('_', ' ', ucfirst($t)) }}</option>
                            @endforeach
                        </x-ui.select>
                        <x-ui.button type="submit" variant="dark" class="w-full">Ubah Status</x-ui.button>
                    </form>
                </x-ui.card>
            @endif

            @if ($pesanan->status === 'selesai')
                <x-ui.card padding="lg">
                    <x-slot:header>
                        <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Penyerahan ke Pelanggan</h2>
                        @if ($sisaTagihan > 0)
                            <p class="mt-1 text-[12px] text-muted-gray">Selesaikan sisa tagihan terlebih dahulu sebelum menyerahkan pesanan.</p>
                        @endif
                    </x-slot:header>
                    <form method="POST" action="{{ route('pesanan.serahkan', $pesanan) }}" class="space-y-4">
                        @csrf
                        @method('PATCH')
                        <x-ui.select name="metode_penyerahan" label="Metode Penyerahan" required>
                            <option value="diambil">Diambil di Toko</option>
                            <option value="diantar">Diantar ke Alamat</option>
                        </x-ui.select>
                        <x-ui.button type="submit" variant="primary" class="w-full" :disabled="$sisaTagihan > 0">
                            Konfirmasi Penyerahan
                        </x-ui.button>
                    </form>
                </x-ui.card>
            @endif

            @if ($bisaBayar)
                <x-ui.card padding="lg">
                    <x-slot:header>
                        <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Catat Pembayaran Langsung</h2>
                        <p class="mt-1 text-[12px] text-muted-gray">
                            Pembayaran yang dicatat staf langsung berstatus terverifikasi dan masuk omzet.
                        </p>
                    </x-slot:header>

                    <form id="form-bayar-toko"
                          method="POST"
                          action="{{ route('pesanan.pembayaran.store', $pesanan) }}"
                          data-akun="{{ json_encode($akunJson) }}"
                          class="space-y-4">
                        @csrf

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <x-ui.select name="jenis" label="Jenis" required>
                                @if (! $sudahBayarAktif)
                                    <option value="dp">DP (Min. 25%)</option>
                                @endif
                                <option value="pelunasan" @selected($sudahBayarAktif)>Pelunasan</option>
                            </x-ui.select>

                            <x-ui.select name="metode" label="Metode" required>
                                @if ($pesanan->asal === 'toko')
                                    <option value="tunai">Tunai (Offline)</option>
                                @endif
                                <option value="transfer">Transfer Bank</option>
                                <option value="qris">QRIS</option>
                            </x-ui.select>
                        </div>

                        <div id="wrap-akun-toko" class="hidden space-y-4">
                            <x-ui.select name="akun_pembayaran_id" label="Akun Tujuan"></x-ui.select>
                            <p id="akun-toko-kosong" class="hidden pl-2 text-[12px] text-muted-gray">
                                Belum ada akun aktif untuk metode ini. Pemilik dapat menambahkannya melalui menu Akun Pembayaran.
                            </p>
                            <x-ui.input name="no_referensi" label="Nomor Referensi Mutasi / RRN" maxlength="100" placeholder="Opsional dari mutasi/QRIS" />
                        </div>

                        <x-ui.input
                            name="nominal"
                            label="Nominal (Rp)"
                            type="number"
                            min="1"
                            step="100"
                            :value="(int) round($sudahBayarAktif ? $sisaTagihan : $minimalDp)"
                            required />

                        <x-ui.button type="submit" variant="primary" class="w-full">
                            Catat Pembayaran Terverifikasi
                        </x-ui.button>
                    </form>
                </x-ui.card>
            @endif
        </aside>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('form-bayar-toko');
        if (!form) return;

        const semuaAkun = JSON.parse(form.dataset.akun || '[]');
        const metodeEl = document.getElementById('metode');
        const wrapAkun = document.getElementById('wrap-akun-toko');
        const akunEl = document.getElementById('akun_pembayaran_id');
        const kosongEl = document.getElementById('akun-toko-kosong');

        const sync = () => {
            const m = metodeEl?.value;
            const nonTunai = m !== 'tunai';
            wrapAkun?.classList.toggle('hidden', !nonTunai);
            if (!akunEl) return;
            akunEl.required = nonTunai;
            akunEl.innerHTML = '';
            if (!nonTunai) {
                kosongEl?.classList.add('hidden');
                return;
            }

            const cocok = semuaAkun.filter((a) => a.metode === m);
            kosongEl?.classList.toggle('hidden', cocok.length > 0);
            cocok.forEach((a) => {
                const opt = document.createElement('option');
                opt.value = a.id;
                opt.textContent = a.metode === 'transfer' ? `${a.nama_bank} — ${a.no_rekening} (${a.atas_nama})` : `QRIS — ${a.atas_nama}`;
                akunEl.appendChild(opt);
            });
        };

        metodeEl?.addEventListener('change', sync);
        sync();
    });
</script>
@endpush
