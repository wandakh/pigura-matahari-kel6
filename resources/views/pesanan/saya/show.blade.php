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
            'diambil_diantar'     => ['Barang Sudah Diterima', 'success'],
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
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($pesanan->promosi)
                            <x-ui.badge variant="accent">Promo: {{ $pesanan->promosi->judul }} ({{ $pesanan->promosi->labelPotongan() }})</x-ui.badge>
                        @endif
                        <x-ui.badge variant="neutral">{{ $pesanan->detail->count() }} item</x-ui.badge>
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
                                    <a href="{{ route('pesanan.pembayaran.bukti', $b) }}" target="_blank" rel="noopener noreferrer"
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

        <!-- Kolom Kanan: Panel Bayar Daring / Konfirmasi Penerimaan Barang -->
        <aside class="lg:col-span-5 space-y-5">
            @if ($pesanan->status === 'selesai' && $sisaTagihan <= 0)
                <x-ui.card padding="lg">
                    <x-ui.badge variant="success">Siap Dikonfirmasi</x-ui.badge>
                    <h2 class="mt-3 text-[18px] font-semibold tracking-display text-ink-black">Konfirmasi Barang Diterima</h2>
                    <p class="mt-2 text-[14px] tracking-body text-muted-gray leading-[1.5]">
                        Pesanan bingkai Anda sudah selesai dan lunas. Apabila barang sudah Anda terima, silakan konfirmasi di bawah agar status pesanan dan dashboard diperbarui.
                    </p>

                    <form method="POST"
                          action="{{ route('pesanan.saya.diterima', $pesanan) }}"
                          data-confirm-title="Konfirmasi Barang Sudah Diterima?"
                          data-confirm="Pastikan bingkai untuk pesanan {{ $pesanan->no_nota }} sudah Anda terima dalam kondisi baik."
                          data-confirm-label="Ya, Barang Sudah Diterima"
                          class="mt-5 pt-4 border-t border-faint-border space-y-4">
                        @csrf
                        @method('PATCH')

                        <x-ui.select name="metode_penyerahan" label="Cara Penerimaan Barang">
                            <option value="diambil" @selected(old('metode_penyerahan', 'diambil') === 'diambil')>Diambil di Toko</option>
                            <option value="diantar" @selected(old('metode_penyerahan') === 'diantar')>Diantar ke Alamat</option>
                        </x-ui.select>

                        <x-ui.button type="submit" variant="primary" size="lg" class="w-full">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg>
                            <span>Konfirmasi Barang Sudah Diterima</span>
                        </x-ui.button>
                    </form>
                </x-ui.card>
            @elseif ($pesanan->status === 'diambil_diantar')
                <x-ui.card padding="lg">
                    <x-ui.badge variant="success">Barang Sudah Diterima</x-ui.badge>
                    <h2 class="mt-3 text-[18px] font-semibold tracking-display text-ink-black">Pesanan Selesai &amp; Diterima</h2>
                    <p class="mt-2 text-[14px] tracking-body text-muted-gray leading-[1.5]">
                        Terima kasih telah memesan di Pigura Matahari. Pesanan {{ $pesanan->no_nota }} telah tercatat sebagai barang sudah diterima.
                    </p>
                    <div class="mt-4 pt-4 border-t border-faint-border space-y-1.5 text-[13px] tracking-body text-slate-ink">
                        @if ($pesanan->metode_penyerahan)
                            <p>Cara penerimaan: <span class="font-medium text-ink-black">{{ $pesanan->metode_penyerahan === 'diantar' ? 'Diantar ke Alamat' : 'Diambil di Toko' }}</span></p>
                        @endif
                        @if ($pesanan->tgl_penyerahan)
                            <p>Waktu diterima: <span class="font-medium text-ink-black">{{ \Illuminate\Support\Carbon::parse($pesanan->tgl_penyerahan)->locale('id')->translatedFormat('d M Y, H:i') }}</span></p>
                        @endif
                    </div>
                </x-ui.card>
            @endif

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
                        @php
                            $nominalDp25 = (int) round($minimalDp);
                            $nominalDp50 = (int) ceil($sisaTagihan * 0.5);
                            $nominalLunas = (int) round($sisaTagihan);
                            $pilihanSkema = $sudahAdaBayarAktif
                                ? [
                                    ['kode' => 'lunas', 'jenis' => 'pelunasan', 'nominal' => $nominalLunas, 'label' => 'Pelunasan Penuh'],
                                ]
                                : collect([
                                    ['kode' => 'dp25', 'jenis' => 'dp', 'nominal' => $nominalDp25, 'label' => 'DP 25%'],
                                    $nominalDp50 > $nominalDp25 && $nominalDp50 < $nominalLunas
                                        ? ['kode' => 'dp50', 'jenis' => 'dp', 'nominal' => $nominalDp50, 'label' => 'DP 50%']
                                        : null,
                                    ['kode' => 'lunas', 'jenis' => 'pelunasan', 'nominal' => $nominalLunas, 'label' => 'Lunas 100%'],
                                ])->filter()->values()->all();

                            $skemaDefault = $pilihanSkema[0];
                            $oldNominal = (int) old('nominal', $skemaDefault['nominal']);
                            $oldJenis = old('jenis', $skemaDefault['jenis']);
                            $skemaAktif = collect($pilihanSkema)->first(
                                fn ($s) => $s['jenis'] === $oldJenis && $s['nominal'] === $oldNominal
                            ) ?? $skemaDefault;
                        @endphp

                        <form id="form-bayar-daring"
                              method="POST"
                              action="{{ route('pesanan.saya.pembayaran.store', $pesanan) }}"
                              enctype="multipart/form-data"
                              data-akun="{{ json_encode($akunJson) }}"
                              class="space-y-5">
                            @csrf
                            <input type="hidden" id="jenis" name="jenis" value="{{ $skemaAktif['jenis'] }}">
                            <input type="hidden" id="nominal" name="nominal" value="{{ $skemaAktif['nominal'] }}">

                            <!-- Skema Pembayaran (Terkunci ke DP 25% / DP 50% / Lunas) -->
                            <div>
                                <p class="block text-[13px] font-medium tracking-body text-ink-black mb-2 pl-2">
                                    Skema Pembayaran
                                </p>
                                <div class="flex flex-wrap gap-2" role="group" aria-label="Pilih skema pembayaran">
                                    @foreach ($pilihanSkema as $skema)
                                        @php $aktifSkema = $skema['kode'] === $skemaAktif['kode']; @endphp
                                        <button type="button"
                                                data-skema-btn
                                                data-jenis="{{ $skema['jenis'] }}"
                                                data-nominal="{{ $skema['nominal'] }}"
                                                aria-pressed="{{ $aktifSkema ? 'true' : 'false' }}"
                                                class="rounded-full px-4 py-2 text-[13px] tracking-body-sm transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-shop-violet {{ $aktifSkema ? 'bg-ink-black text-pure-white font-medium shadow-pill' : 'surface-pill text-ink-black hover:bg-canvas-mist' }}">
                                            {{ $skema['label'] }}
                                        </button>
                                    @endforeach
                                </div>
                                @error('jenis')
                                    <p class="mt-1.5 pl-2 text-[12px] font-medium text-ink-black">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Nominal Terkunci (Tidak Dapat Diubah Manual) -->
                            <div>
                                <div class="flex items-center justify-between mb-2 px-2">
                                    <span class="text-[13px] font-medium tracking-body text-ink-black">Nominal yang Dibayarkan</span>
                                    <span class="text-[11px] tracking-body-sm text-muted-gray">Terkunci otomatis</span>
                                </div>
                                <div id="nominal-display"
                                     class="w-full rounded-full bg-canvas-mist border border-faint-border px-5 py-3 text-[16px] font-medium tracking-body-lg text-ink-black select-none flex items-center justify-between">
                                    <span id="nominal-display-text">Rp {{ number_format($skemaAktif['nominal'], 0, ',', '.') }}</span>
                                    <svg class="w-4 h-4 text-muted-gray shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="3"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                                </div>
                                <p class="mt-1.5 pl-2 text-[12px] tracking-body-sm text-muted-gray">
                                    Nominal mengikuti skema yang dipilih dan tidak dapat diubah manual. Transfer persis sesuai angka ini.
                                </p>
                                @error('nominal')
                                    <p class="mt-1.5 pl-2 text-[12px] font-medium text-ink-black">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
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

                                <x-ui.select name="akun_pembayaran_id" label="Tujuan Pembayaran" data-old="{{ old('akun_pembayaran_id') }}" required>
                                    @foreach ($akunPembayaran->where('metode', $metodeTerpilih) as $ak)
                                        <option value="{{ $ak->id }}" @selected((string) old('akun_pembayaran_id') === (string) $ak->id)>
                                            {{ $ak->metode === 'transfer' ? "{$ak->nama_bank} — {$ak->no_rekening} ({$ak->atas_nama})" : "QRIS — {$ak->atas_nama}" }}
                                        </option>
                                    @endforeach
                                </x-ui.select>
                            </div>

                            <!-- Panel Dinamis: Gambar QRIS Statis atau Info Rekening -->
                            <div id="info-tujuan-bayar" class="rounded-[20px] bg-canvas-mist p-5 text-center space-y-3"></div>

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
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-pure-white/15 px-3 py-1 text-[12px] font-medium tracking-body-sm text-pure-white">
                        <span class="w-1.5 h-1.5 rounded-full bg-signal-success"></span>
                        Lunas
                    </span>
                    <h2 class="mt-3 text-[18px] font-medium tracking-display text-pure-white">Tidak Ada Sisa Tagihan</h2>
                    <p class="mt-2 text-[14px] tracking-body text-pure-white/75">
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
        const jenisEl = document.getElementById('jenis');
        const metodeEl = document.getElementById('metode');
        const akunEl = document.getElementById('akun_pembayaran_id');
        const nominalEl = document.getElementById('nominal');
        const nominalTextEl = document.getElementById('nominal-display-text');
        const skemaBtns = Array.from(form.querySelectorAll('[data-skema-btn]'));
        const infoBox = document.getElementById('info-tujuan-bayar');

        const fmtRp = (n) => 'Rp ' + Math.round(n || 0).toLocaleString('id-ID');

        skemaBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                const j = btn.dataset.jenis || 'dp';
                const nom = Number(btn.dataset.nominal || 0);
                if (jenisEl) jenisEl.value = j;
                if (nominalEl) nominalEl.value = nom;
                if (nominalTextEl) nominalTextEl.textContent = fmtRp(nom);

                skemaBtns.forEach((b) => {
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

        const isSafeAssetUrl = (url) => typeof url === 'string' && /^(https?:\/\/|\/)/i.test(url);

        const renderInfoAkun = () => {
            const akun = semuaAkun.find((a) => Number(a.id) === Number(akunEl?.value));
            if (!akun || !infoBox) return;

            infoBox.textContent = '';

            if (akun.metode === 'qris') {
                const heading = document.createElement('p');
                heading.className = 'text-[12px] font-medium tracking-body-sm text-ink-black';
                heading.textContent = `Scan QRIS Statis — ${akun.atas_nama || ''}`;
                infoBox.appendChild(heading);

                if (isSafeAssetUrl(akun.gambar_qris)) {
                    const wrap = document.createElement('div');
                    wrap.className = 'max-w-[220px] mx-auto rounded-[16px] bg-pure-white p-2 shadow-pill';
                    const img = document.createElement('img');
                    img.src = akun.gambar_qris;
                    img.alt = `QRIS ${akun.atas_nama || ''}`;
                    img.className = 'w-full h-auto rounded-[12px]';
                    wrap.appendChild(img);
                    infoBox.appendChild(wrap);
                }

                const note = document.createElement('p');
                note.className = 'text-[12px] text-muted-gray';
                note.textContent = 'Masukkan nominal transaksi secara manual di aplikasi e-wallet / m-banking Anda, lalu simpan bukti struknya.';
                infoBox.appendChild(note);

                if (isSafeAssetUrl(akun.gambar_qris)) {
                    const link = document.createElement('a');
                    link.href = akun.gambar_qris;
                    link.setAttribute('download', '');
                    link.className = 'inline-flex surface-pill px-4 py-1.5 text-[12px] font-medium text-ink-black hover:bg-pure-white';
                    link.textContent = 'Unduh Gambar QRIS';
                    infoBox.appendChild(link);
                }
            } else {
                const label = document.createElement('p');
                label.className = 'text-[12px] tracking-body-sm text-muted-gray';
                label.textContent = 'Transfer Bank Tujuan';
                infoBox.appendChild(label);

                const rek = document.createElement('p');
                rek.className = 'text-[18px] font-medium tracking-display text-ink-black';
                rek.textContent = `${akun.nama_bank || ''} · ${akun.no_rekening || ''}`;
                infoBox.appendChild(rek);

                const pemilik = document.createElement('p');
                pemilik.className = 'text-[13px] text-slate-ink';
                pemilik.textContent = `a.n. ${akun.atas_nama || ''}`;
                infoBox.appendChild(pemilik);

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.id = 'btn-salin-rek';
                btn.className = 'inline-flex surface-pill px-4 py-1.5 text-[12px] font-medium text-ink-black hover:bg-pure-white cursor-pointer';
                btn.textContent = 'Salin Nomor Rekening';
                btn.addEventListener('click', (e) => {
                    navigator.clipboard?.writeText(akun.no_rekening || '');
                    e.currentTarget.textContent = 'Nomor Rekening Disalin';
                });
                infoBox.appendChild(btn);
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

        metodeEl?.addEventListener('change', syncAkunOptions);
        akunEl?.addEventListener('change', renderInfoAkun);
        syncAkunOptions();
    });
</script>
@endpush
