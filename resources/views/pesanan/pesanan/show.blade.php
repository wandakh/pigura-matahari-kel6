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
            ->filter(fn ($d) => $d->piguraStandar !== null)
            ->groupBy('pigura_standar_id')
            ->map(function ($grp) {
                $standar = $grp->first()->piguraStandar;
                $butuh = (int) $grp->sum('jumlah');
                return [
                    'ukuran' => $standar->ukuran,
                    'butuh'  => $butuh,
                    'stok'   => (int) $standar->stok,
                ];
            })
            ->filter(fn ($item) => $item['stok'] < $item['butuh'])
            ->values()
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
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($pesanan->promosi)
                            <x-ui.badge variant="accent">Promo: {{ $pesanan->promosi->judul }} ({{ $pesanan->promosi->labelPotongan() }})</x-ui.badge>
                        @endif
                        <span class="text-[12px] text-muted-gray">Dicatat oleh {{ $pesanan->pencatat?->nama ?? 'Belum dikonfirmasi' }}</span>
                    </div>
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
                    @if ($stokKurang->isNotEmpty())
                        <x-slot:header>
                            <h2 class="text-[18px] font-semibold tracking-display text-ink-black">
                                Stok / Bahan Belum Mencukupi
                            </h2>
                            <p class="mt-1 text-[13px] text-muted-gray">
                                Pesanan belum dapat dikonfirmasi karena stok pigura standar belum cukup. Anda hanya dapat menolak/membatalkan pesanan atau menambah stok terlebih dahulu.
                            </p>
                        </x-slot:header>

                        <div class="rounded-[20px] bg-ink-black text-pure-white p-4">
                            <p class="text-[13px] font-medium">Peringatan Kekurangan Stok</p>
                            <p class="mt-1 text-[12px] text-pure-white/75">
                                Lengkapi stok terlebih dahulu sebelum pesanan ini dapat dikonfirmasi.
                            </p>
                            <div class="mt-3 flex flex-wrap gap-1.5">
                                @foreach ($stokKurang as $k)
                                    <span class="rounded-full bg-pure-white/15 px-3 py-1 text-[11px] text-pure-white tabular-nums">
                                        {{ $k['ukuran'] }}: butuh {{ $k['butuh'] }}, stok {{ $k['stok'] }}
                                    </span>
                                @endforeach
                            </div>
                        </div>

                        <div class="mt-4 pt-4 border-t border-faint-border space-y-2.5">
                            @if ($pesanan->status === 'menunggu_konfirmasi')
                                <form method="POST"
                                      action="{{ route('pesanan.antrean.tolak', $pesanan) }}"
                                      data-confirm-title="Tolak Pengajuan {{ $pesanan->no_nota }}?"
                                      data-confirm="Pengajuan pesanan daring ini akan ditolak dan dibatalkan karena stok/bahan tidak mencukupi."
                                      data-confirm-label="Tolak Pengajuan">
                                    @csrf
                                    <x-ui.button type="submit" variant="danger" class="w-full">
                                        Tolak Pengajuan
                                    </x-ui.button>
                                </form>
                            @elseif ($bisaBatal)
                                <form method="POST"
                                      action="{{ route('pesanan.batalkan', $pesanan) }}"
                                      data-confirm-title="Batalkan Pesanan {{ $pesanan->no_nota }}?"
                                      data-confirm="Pesanan ini akan dibatalkan karena stok/bahan belum mencukupi."
                                      data-confirm-label="Batalkan Pesanan">
                                    @csrf
                                    @method('PATCH')
                                    <x-ui.button type="submit" variant="danger" class="w-full">
                                        Tolak / Batalkan Pesanan
                                    </x-ui.button>
                                </form>
                            @endif

                            @if (\Illuminate\Support\Facades\Route::has('stok.pigura-standar.index'))
                                <x-ui.button href="{{ route('stok.pigura-standar.index') }}" variant="secondary" size="sm" class="w-full">
                                    Cek Stok Pigura Standar
                                </x-ui.button>
                            @endif
                        </div>
                    @else
                        <x-slot:header>
                            <h2 class="text-[18px] font-semibold tracking-display text-ink-black">
                                {{ $pesanan->status === 'menunggu_bahan' ? 'Terima Ulang Pesanan' : 'Konfirmasi & Terima Pesanan' }}
                            </h2>
                            <p class="mt-1 text-[13px] text-muted-gray">
                                Terima pesanan agar status berubah menjadi <strong>diterima</strong> dan pelanggan bisa langsung mengunggah bukti pembayaran.
                            </p>
                        </x-slot:header>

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

                    @php
                        $tokoDp25 = (int) round($minimalDp);
                        $tokoDp50 = (int) ceil($sisaTagihan * 0.5);
                        $tokoLunas = (int) round($sisaTagihan);
                        $pilihanSkemaToko = $sudahBayarAktif
                            ? [
                                ['kode' => 'lunas', 'jenis' => 'pelunasan', 'nominal' => $tokoLunas, 'label' => 'Pelunasan Penuh'],
                            ]
                            : collect([
                                ['kode' => 'dp25', 'jenis' => 'dp', 'nominal' => $tokoDp25, 'label' => 'DP 25%'],
                                $tokoDp50 > $tokoDp25 && $tokoDp50 < $tokoLunas
                                    ? ['kode' => 'dp50', 'jenis' => 'dp', 'nominal' => $tokoDp50, 'label' => 'DP 50%']
                                    : null,
                                ['kode' => 'lunas', 'jenis' => 'pelunasan', 'nominal' => $tokoLunas, 'label' => 'Lunas 100%'],
                            ])->filter()->values()->all();
                        $skemaTokoAktif = $pilihanSkemaToko[0];
                    @endphp

                    <form id="form-bayar-toko"
                          method="POST"
                          action="{{ route('pesanan.pembayaran.store', $pesanan) }}"
                          data-akun="{{ json_encode($akunJson) }}"
                          class="space-y-4">
                        @csrf
                        <input type="hidden" id="toko-jenis" name="jenis" value="{{ $skemaTokoAktif['jenis'] }}">
                        <input type="hidden" id="toko-nominal" name="nominal" value="{{ $skemaTokoAktif['nominal'] }}">

                        <div>
                            <p class="block text-[13px] font-medium tracking-body text-ink-black mb-2 pl-2">Skema Pembayaran</p>
                            <div class="flex flex-wrap gap-2" role="group" aria-label="Pilih skema pembayaran">
                                @foreach ($pilihanSkemaToko as $skema)
                                    @php $aktifS = $skema['kode'] === $skemaTokoAktif['kode']; @endphp
                                    <button type="button"
                                            data-toko-skema
                                            data-jenis="{{ $skema['jenis'] }}"
                                            data-nominal="{{ $skema['nominal'] }}"
                                            aria-pressed="{{ $aktifS ? 'true' : 'false' }}"
                                            class="rounded-full px-4 py-2 text-[13px] tracking-body-sm transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-shop-violet {{ $aktifS ? 'bg-ink-black text-pure-white font-medium shadow-pill' : 'surface-pill text-ink-black hover:bg-canvas-mist' }}">
                                        {{ $skema['label'] }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-2 px-2">
                                <span class="text-[13px] font-medium tracking-body text-ink-black">Nominal yang Dibayarkan</span>
                                <span class="text-[11px] tracking-body-sm text-muted-gray">Terkunci otomatis</span>
                            </div>
                            <div class="w-full rounded-full bg-canvas-mist border border-faint-border px-5 py-3 text-[16px] font-medium tracking-body-lg text-ink-black select-none flex items-center justify-between">
                                <span id="toko-nominal-text">Rp {{ number_format($skemaTokoAktif['nominal'], 0, ',', '.') }}</span>
                                <svg class="w-4 h-4 text-muted-gray shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="3"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                            </div>
                        </div>

                        <x-ui.select name="metode" label="Metode Pembayaran" required>
                            @if ($pesanan->asal === 'toko')
                                <option value="tunai">Tunai (Offline)</option>
                            @endif
                            <option value="transfer">Transfer Bank</option>
                            <option value="qris">QRIS</option>
                        </x-ui.select>

                        <div id="wrap-akun-toko" class="hidden space-y-4">
                            <x-ui.select name="akun_pembayaran_id" label="Akun Tujuan"></x-ui.select>
                            <p id="akun-toko-kosong" class="hidden pl-2 text-[12px] text-muted-gray">
                                Belum ada akun aktif untuk metode ini. Pemilik dapat menambahkannya melalui menu Akun Pembayaran.
                            </p>
                            <x-ui.input name="no_referensi" label="Nomor Referensi Mutasi / RRN" maxlength="100" placeholder="Opsional dari mutasi/QRIS" />
                        </div>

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
        const tokoJenisEl = document.getElementById('toko-jenis');
        const tokoNominalEl = document.getElementById('toko-nominal');
        const tokoNominalText = document.getElementById('toko-nominal-text');
        const tokoSkemaBtns = Array.from(form.querySelectorAll('[data-toko-skema]'));

        const fmtRp = (n) => 'Rp ' + Math.round(n || 0).toLocaleString('id-ID');

        tokoSkemaBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                const j = btn.dataset.jenis || 'dp';
                const nom = Number(btn.dataset.nominal || 0);
                if (tokoJenisEl) tokoJenisEl.value = j;
                if (tokoNominalEl) tokoNominalEl.value = nom;
                if (tokoNominalText) tokoNominalText.textContent = fmtRp(nom);

                tokoSkemaBtns.forEach((b) => {
                    const active = b === btn;
                    b.setAttribute('aria-pressed', active ? 'true' : 'false');
                    b.classList.toggle('bg-ink-black', active);
                    b.classList.toggle('text-pure-white', active);
                    b.classList.toggle('font-medium', active);
                    b.classList.toggle('shadow-pill', active);
                    b.classList.toggle('surface-pill', !active);
                    b.classList.toggle('text-ink-black', !active);
                    b.classList.toggle('hover:bg-canvas-mist', !active);
                });
            });
        });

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
