@extends('layouts.app')

@section('title', 'Pesanan ' . $pesanan->no_nota . ' — Pigura Matahari')

@section('content')
@php
    $totalHarga = (float) ($tagihan->total_harga ?? 0);
    $totalDibayar = (float) ($tagihan->total_dibayar ?? 0);
    $sisaTagihan = (float) ($tagihan->sisa_tagihan ?? 0);

    $bisaBayar = $pesanan->asal === 'daring'
        && in_array($pesanan->status, \App\Services\PesananService::STATUS_BISA_BAYAR, true)
        && $sisaTagihan > 0
        && ! $pesanan->pembayaran->contains('status', 'menunggu_verifikasi');

    $sudahAdaBayarAktif = $pesanan->pembayaran->where('status', '<>', 'ditolak')->isNotEmpty();

    $akunJson = $akunPembayaran->map(fn ($a) => [
        'id'          => $a->id,
        'metode'      => $a->metode,
        'atas_nama'   => $a->atas_nama,
        'nama_bank'   => $a->nama_bank,
        'no_rekening' => $a->no_rekening,
        'gambar_qris' => $a->gambar_qris ? asset('storage/' . $a->gambar_qris) : null,
    ])->values();

    $statusBadge = function (string $s): array {
        return match ($s) {
            'menunggu_konfirmasi' => ['Menunggu Konfirmasi', 'outline'],
            'menunggu_bahan'      => ['Menunggu Bahan', 'outline'],
            'diterima'            => ['Diterima', 'accent'],
            'dikerjakan'          => ['Sedang Dikerjakan', 'accent'],
            'selesai'             => ['Siap Diambil / Diantar', 'dark'],
            'diambil_diantar'     => ['Selesai Diserahkan', 'neutral'],
            'dibatalkan'          => ['Dibatalkan', 'neutral'],
            'terverifikasi'       => ['Terverifikasi', 'accent'],
            'menunggu_verifikasi' => ['Menunggu Verifikasi', 'outline'],
            'ditolak'             => ['Ditolak', 'dark'],
            default               => [ucfirst($s), 'neutral'],
        };
    };

    [$teksStatus, $varianStatus] = $statusBadge($pesanan->status);
@endphp

    <x-ui.page-header
        eyebrow="Detail Pesanan Daring"
        title="{{ $pesanan->no_nota }}"
        subtitle="Tanggal pesan {{ \Carbon\Carbon::parse($pesanan->tanggal_pesan)->locale('id')->translatedFormat('d M Y') }} · Bingkai {{ $pesanan->jenis }}"
        :back-url="route('pesanan.saya.index')"
        back-label="Kembali ke Pesanan Saya">
        <x-slot:actions>
            <x-ui.badge :variant="$varianStatus">{{ $teksStatus }}</x-ui.badge>
            @if ($pesanan->status === 'menunggu_konfirmasi')
                <form method="POST"
                      action="{{ route('pesanan.saya.batal', $pesanan) }}"
                      data-confirm-title="Batalkan Pesanan {{ $pesanan->no_nota }}?"
                      data-confirm="Pengajuan pesanan daring ini akan dibatalkan."
                      data-confirm-label="Batalkan Pesanan">
                    @csrf
                    @method('PATCH')
                    <x-ui.button type="submit" variant="danger" size="sm">Batalkan Pesanan</x-ui.button>
                </form>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Ringkasan Tagihan -->
    <section class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-8">
        <x-ui.stat-card label="Total Tagihan" value="Rp {{ number_format($totalHarga, 0, ',', '.') }}" />
        <x-ui.stat-card label="Sudah Terverifikasi" value="Rp {{ number_format($totalDibayar, 0, ',', '.') }}" meta="Hanya pembayaran terverifikasi" />
        <x-ui.stat-card variant="dark" label="Sisa Tagihan" value="Rp {{ number_format($sisaTagihan, 0, ',', '.') }}" :highlight="$sisaTagihan > 0" :meta="$sisaTagihan <= 0 ? 'Pesanan sudah lunas' : 'DP minimal Rp ' . number_format($minimalDp, 0, ',', '.')" />
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Kolom Kiri: Item & Riwayat Pembayaran -->
        <div class="lg:col-span-7 space-y-6">
            <x-ui.table>
                <x-slot:toolbar>
                    <p class="text-[15px] font-medium tracking-body text-ink-black">Rincian Item Bingkai</p>
                    <x-ui.badge variant="neutral">{{ $pesanan->detail->count() }} item</x-ui.badge>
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
                            <p class="font-medium text-ink-black">{{ $d->modelPigura?->nama ?? '-' }}</p>
                            <p class="text-[12px] text-muted-gray">{{ $d->warna?->nama_warna ?? 'Standar' }}</p>
                        </td>
                        <td class="px-6 py-4 text-slate-ink whitespace-nowrap">
                            @if ($d->piguraStandar)
                                Standar {{ $d->piguraStandar->ukuran }}
                            @else
                                {{ rtrim(rtrim((string) $d->panjang_cm, '0'), '.') }} &times; {{ rtrim(rtrim((string) $d->lebar_cm, '0'), '.') }} cm
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">{{ $d->jumlah }}</td>
                        <td class="px-6 py-4 text-right whitespace-nowrap">
                            Rp {{ number_format($d->jumlah * $d->harga_satuan, 0, ',', '.') }}
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>

            <!-- Riwayat Pembayaran -->
            <x-ui.card padding="lg">
                <x-slot:header>
                    <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Riwayat Pembayaran</h2>
                </x-slot:header>

                @if ($pesanan->pembayaran->isEmpty())
                    <p class="text-[14px] tracking-body text-muted-gray">Belum ada pembayaran tercatat untuk pesanan ini.</p>
                @else
                    <div class="space-y-3">
                        @foreach ($pesanan->pembayaran as $b)
                            @php [$bTeks, $bVar] = $statusBadge($b->status); @endphp
                            <div class="rounded-[20px] bg-canvas-mist p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-[15px] font-medium text-ink-black">
                                            Rp {{ number_format((float) $b->nominal, 0, ',', '.') }}
                                        </span>
                                        <x-ui.badge :variant="$bVar">{{ $bTeks }}</x-ui.badge>
                                        <x-ui.badge variant="outline">{{ strtoupper($b->jenis) }} &middot; {{ strtoupper($b->metode) }}</x-ui.badge>
                                    </div>
                                    <p class="mt-1 text-[12px] text-muted-gray">
                                        {{ $b->tanggal?->locale('id')->translatedFormat('d M Y, H:i') }}
                                        @if ($b->no_referensi)
                                            &middot; Ref: {{ $b->no_referensi }}
                                        @endif
                                    </p>
                                    @if ($b->status === 'ditolak' && $b->catatan)
                                        <p class="mt-1.5 text-[12px] text-ink-black">
                                            Alasan ditolak: {{ $b->catatan }}
                                        </p>
                                    @endif
                                </div>

                                @if ($b->bukti_path)
                                    <a href="{{ asset('storage/' . $b->bukti_path) }}" target="_blank" rel="noopener"
                                       class="surface-pill px-3.5 py-1.5 text-[12px] font-medium text-ink-black hover:bg-pure-white transition shrink-0 text-center">
                                        Lihat Bukti
                                    </a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>
        </div>

        <!-- Kolom Kanan: Panel Bayar Daring (QRIS Statis / Transfer Bank) -->
        <aside class="lg:col-span-5">
            @if ($pesanan->status === 'menunggu_konfirmasi')
                <x-ui.card padding="lg">
                    <x-ui.badge variant="outline">Langkah 2 dari 3</x-ui.badge>
                    <h2 class="mt-3 text-[18px] font-semibold tracking-display text-ink-black">Menunggu Konfirmasi Toko</h2>
                    <p class="mt-2 text-[14px] tracking-body text-muted-gray leading-[1.5]">
                        Karyawan Pigura Matahari sedang memeriksa pengajuan Anda. Begitu pesanan dikonfirmasi, form pilih metode pembayaran dan unggah bukti akan muncul otomatis di kotak ini.
                    </p>

                    <div class="mt-5 pt-4 border-t border-faint-border space-y-2.5 text-[13px] tracking-body">
                        <p class="font-medium text-ink-black">Metode Pembayaran yang Tersedia:</p>
                        @if ($akunPembayaran->isEmpty())
                            <p class="text-[12px] text-muted-gray">Rekening bank / QRIS belum diaktifkan oleh pemilik toko.</p>
                        @else
                            <div class="flex flex-wrap gap-2">
                                @if ($akunPembayaran->contains('metode', 'qris'))
                                    <x-ui.badge variant="neutral">QRIS Statis</x-ui.badge>
                                @endif
                                @if ($akunPembayaran->contains('metode', 'transfer'))
                                    <x-ui.badge variant="neutral">Transfer Bank</x-ui.badge>
                                @endif
                            </div>
                        @endif
                    </div>
                </x-ui.card>
            @elseif ($pesanan->pembayaran->contains('status', 'menunggu_verifikasi'))
                <x-ui.card padding="lg">
                    <x-ui.badge variant="accent">Sedang Diverifikasi</x-ui.badge>
                    <h2 class="mt-3 text-[18px] font-semibold tracking-display text-ink-black">Bukti Pembayaran Diterima</h2>
                    <p class="mt-2 text-[14px] tracking-body text-muted-gray leading-[1.5]">
                        Karyawan sedang mencocokkan bukti pembayaran Anda dengan mutasi rekening / notifikasi QRIS toko.
                    </p>
                </x-ui.card>
            @elseif ($bisaBayar)
                <x-ui.card padding="lg">
                    <x-slot:header>
                        <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Unggah Bukti Pembayaran</h2>
                        <p class="mt-1 text-[13px] tracking-body text-muted-gray">
                            Pilih QRIS statis atau Transfer Bank, lakukan pembayaran, lalu unggah bukti transaksi Anda.
                        </p>
                    </x-slot:header>

                    @if ($akunPembayaran->isEmpty())
                        <p class="text-[14px] text-muted-gray">Belum ada rekening transfer atau QRIS aktif. Hubungi toko.</p>
                    @else
                        <form id="form-bayar-daring"
                              method="POST"
                              action="{{ route('pesanan.saya.pembayaran.store', $pesanan) }}"
                              enctype="multipart/form-data"
                              data-akun="{{ json_encode($akunJson) }}"
                              data-sisa="{{ (int) round($sisaTagihan) }}"
                              data-minimal-dp="{{ (int) round($minimalDp) }}"
                              class="space-y-5">
                            @csrf

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <x-ui.select name="jenis" label="Jenis Bayar" required>
                                    @if (! $sudahAdaBayarAktif)
                                        <option value="dp" @selected(old('jenis') === 'dp')>DP (Min. 25%)</option>
                                    @endif
                                    <option value="pelunasan" @selected(old('jenis', $sudahAdaBayarAktif ? 'pelunasan' : 'dp') === 'pelunasan')>Pelunasan Penuh</option>
                                </x-ui.select>

                                @php
                                    $metodeDefault = $akunPembayaran->contains('metode', 'qris') ? 'qris' : 'transfer';
                                    $metodeTerpilih = old('metode', $metodeDefault);
                                @endphp
                                <x-ui.select name="metode" label="Metode Pembayaran" required>
                                    @if ($akunPembayaran->contains('metode', 'qris'))
                                        <option value="qris" @selected($metodeTerpilih === 'qris')>QRIS Statis</option>
                                    @endif
                                    @if ($akunPembayaran->contains('metode', 'transfer'))
                                        <option value="transfer" @selected($metodeTerpilih === 'transfer')>Transfer Bank</option>
                                    @endif
                                </x-ui.select>
                            </div>

                            <x-ui.select name="akun_pembayaran_id" label="Tujuan Pembayaran" data-old="{{ old('akun_pembayaran_id') }}" required>
                                @foreach ($akunPembayaran->where('metode', $metodeTerpilih) as $ak)
                                    <option value="{{ $ak->id }}" @selected((string) old('akun_pembayaran_id') === (string) $ak->id)>
                                        {{ $ak->metode === 'transfer' ? "{$ak->nama_bank} — {$ak->no_rekening} ({$ak->atas_nama})" : "QRIS — {$ak->atas_nama}" }}
                                    </option>
                                @endforeach
                            </x-ui.select>

                            <!-- Panel Dinamis: Gambar QRIS Statis atau Info Rekening -->
                            <div id="info-tujuan-bayar" class="rounded-[20px] bg-canvas-mist p-5 text-center space-y-3"></div>

                            <div>
                                <x-ui.input
                                    name="nominal"
                                    label="Nominal yang Dibayarkan (Rp)"
                                    type="number"
                                    min="1"
                                    step="1"
                                    :value="(int) round($sudahAdaBayarAktif ? $sisaTagihan : $minimalDp)"
                                    required
                                    hint="Masukkan nominal persis sesuai yang Anda bayar pada QRIS / transfer." />

                                @if (! $sudahAdaBayarAktif)
                                    <div class="mt-2 flex flex-wrap gap-2 pl-2">
                                        <button type="button" data-quick-nominal="{{ (int) round($minimalDp) }}" class="surface-pill px-3 py-1 text-[11px] text-ink-black hover:bg-canvas-mist cursor-pointer">
                                            DP 25% (Rp {{ number_format($minimalDp, 0, ',', '.') }})
                                        </button>
                                        <button type="button" data-quick-nominal="{{ (int) round($sisaTagihan * 0.5) }}" class="surface-pill px-3 py-1 text-[11px] text-ink-black hover:bg-canvas-mist cursor-pointer">
                                            50% (Rp {{ number_format(round($sisaTagihan * 0.5), 0, ',', '.') }})
                                        </button>
                                        <button type="button" data-quick-nominal="{{ (int) round($sisaTagihan) }}" class="surface-pill px-3 py-1 text-[11px] text-ink-black hover:bg-canvas-mist cursor-pointer">
                                            Lunas (Rp {{ number_format($sisaTagihan, 0, ',', '.') }})
                                        </button>
                                    </div>
                                @endif
                            </div>

                            <x-ui.input
                                name="no_referensi"
                                label="Nomor Referensi / RRN"
                                maxlength="100"
                                placeholder="Contoh: RRN dari struk QRIS atau no. ref m-banking"
                                hint="Cantumkan No. Nota {{ $pesanan->no_nota }} di berita transfer agar cepat diverifikasi." />

                            <x-ui.input
                                name="bukti"
                                label="Foto Bukti Pembayaran"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                required
                                hint="JPG/PNG/WEBP maks. 3 MB. Pastikan nominal & jam transaksi terbaca jelas." />

                            <x-ui.button type="submit" variant="primary" size="lg" class="w-full">
                                Kirim Bukti Pembayaran
                            </x-ui.button>
                        </form>
                    @endif
                </x-ui.card>
            @elseif ($pesanan->status === 'dibatalkan')
                <x-ui.card padding="lg">
                    <x-ui.badge variant="neutral">Dibatalkan</x-ui.badge>
                    <h2 class="mt-3 text-[18px] font-semibold tracking-display text-ink-black">Pesanan Dibatalkan</h2>
                    <p class="mt-2 text-[14px] tracking-body text-muted-gray leading-[1.5]">
                        Pesanan {{ $pesanan->no_nota }} telah dibatalkan sehingga tidak memerlukan pembayaran.
                    </p>
                </x-ui.card>
            @elseif ($sisaTagihan <= 0)
                <x-ui.card variant="dark" padding="lg">
                    <x-ui.badge variant="accent">Lunas</x-ui.badge>
                    <h2 class="mt-3 text-[18px] font-medium tracking-display text-pure-white">Tidak Ada Sisa Tagihan</h2>
                    <p class="mt-2 text-[14px] tracking-body text-pure-white/70">
                        Terima kasih! Pembayaran untuk pesanan {{ $pesanan->no_nota }} telah selesai.
                    </p>
                </x-ui.card>
            @else
                <x-ui.card padding="lg">
                    <x-ui.badge variant="neutral">{{ $teksStatus }}</x-ui.badge>
                    <h2 class="mt-3 text-[18px] font-semibold tracking-display text-ink-black">Pembayaran Tidak Tersedia</h2>
                    <p class="mt-2 text-[14px] tracking-body text-muted-gray leading-[1.5]">
                        Silakan hubungi toko untuk informasi pembayaran pesanan {{ $pesanan->no_nota }}.
                    </p>
                </x-ui.card>
            @endif
        </aside>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('form-bayar-daring');
        if (!form) return;

        const semuaAkun = JSON.parse(form.dataset.akun || '[]');
        const sisa = Number(form.dataset.sisa || 0);
        const minimalDp = Number(form.dataset.minimalDp || 0);

        const jenisEl = document.getElementById('jenis');
        const metodeEl = document.getElementById('metode');
        const akunEl = document.getElementById('akun_pembayaran_id');
        const nominalEl = document.getElementById('nominal');
        const infoBox = document.getElementById('info-tujuan-bayar');

        const renderInfoAkun = () => {
            const akun = semuaAkun.find((a) => Number(a.id) === Number(akunEl?.value));
            if (!akun || !infoBox) return;

            if (akun.metode === 'qris') {
                infoBox.innerHTML = `
                    <p class="text-[12px] font-medium tracking-body-sm text-ink-black">Scan QRIS Statis — ${akun.atas_nama}</p>
                    ${akun.gambar_qris ? `<div class="max-w-[220px] mx-auto rounded-[16px] bg-pure-white p-2 shadow-pill"><img src="${akun.gambar_qris}" alt="QRIS ${akun.atas_nama}" class="w-full h-auto rounded-[12px]"></div>` : ''}
                    <p class="text-[12px] text-muted-gray">Masukkan nominal transaksi secara manual di aplikasi e-wallet / m-banking Anda, lalu simpan bukti struknya.</p>
                    ${akun.gambar_qris ? `<a href="${akun.gambar_qris}" download class="inline-flex surface-pill px-4 py-1.5 text-[12px] font-medium text-ink-black hover:bg-pure-white">Unduh Gambar QRIS</a>` : ''}
                `;
            } else {
                infoBox.innerHTML = `
                    <p class="text-[12px] tracking-body-sm text-muted-gray">Transfer Bank Tujuan</p>
                    <p class="text-[18px] font-medium tracking-display text-ink-black">${akun.nama_bank} &middot; ${akun.no_rekening}</p>
                    <p class="text-[13px] text-slate-ink">a.n. ${akun.atas_nama}</p>
                    <button type="button" id="btn-salin-rek" class="inline-flex surface-pill px-4 py-1.5 text-[12px] font-medium text-ink-black hover:bg-pure-white cursor-pointer">Salin Nomor Rekening</button>
                `;
                document.getElementById('btn-salin-rek')?.addEventListener('click', (e) => {
                    navigator.clipboard?.writeText(akun.no_rekening || '');
                    e.currentTarget.textContent = 'Nomor Rekening Disalin';
                });
            }
        };

        const syncAkunOptions = () => {
            const metode = metodeEl?.value;
            const cocok = semuaAkun.filter((a) => a.metode === metode);
            const sebelumnya = akunEl.dataset.old || akunEl.value;
            akunEl.innerHTML = '';
            cocok.forEach((a) => {
                const opt = document.createElement('option');
                opt.value = a.id;
                opt.textContent = a.metode === 'transfer' ? `${a.nama_bank} — ${a.no_rekening} (${a.atas_nama})` : `QRIS — ${a.atas_nama}`;
                if (String(a.id) === String(sebelumnya)) opt.selected = true;
                akunEl.appendChild(opt);
            });
            akunEl.dataset.old = '';
            renderInfoAkun();
        };

        jenisEl?.addEventListener('change', () => {
            if (!nominalEl) return;
            nominalEl.value = jenisEl.value === 'pelunasan' ? sisa : minimalDp;
        });

        document.querySelectorAll('[data-quick-nominal]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const val = Number(btn.dataset.quickNominal || 0);
                if (nominalEl) nominalEl.value = val;
                if (jenisEl) jenisEl.value = val >= sisa ? 'pelunasan' : 'dp';
            });
        });

        metodeEl?.addEventListener('change', syncAkunOptions);
        akunEl?.addEventListener('change', renderInfoAkun);
        syncAkunOptions();
    });
</script>
@endpush
