@extends('layouts.app')

@section('title', 'Stok Menipis - Pigura Matahari')

@section('content')
@php
    $isPemilik = auth()->user()?->role === 'pemilik';
    $distributorJson = $distributor->map(fn ($d) => [
        'id'     => $d->id,
        'nama'   => $d->nama,
        'kontak' => $d->kontak,
        'wa'     => \App\Services\RestokService::formatNomorWa($d->kontak),
    ])->values();
@endphp

    <x-ui.page-header
        eyebrow="Stok & Pengadaan · Peringatan Stok"
        title="stok menipis"
        subtitle="Daftar bahan baku dan pigura standar yang stoknya sudah mencapai atau berada di bawah batas minimum.">
        <x-slot:actions>
            <x-ui.button href="{{ route('stok.penyesuaian.create') }}" variant="secondary">Sesuaikan Stok</x-ui.button>
            @if ($isPemilik && \Illuminate\Support\Facades\Route::has('stok.purchase-order.create'))
                <x-ui.button href="{{ route('stok.purchase-order.create') }}" variant="primary">Buat PO Manual</x-ui.button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @if ($daftar->isEmpty())
        <x-ui.empty-state
            title="Semua stok dalam kondisi aman"
            description="Tidak ada bahan baku maupun pigura standar yang berada di bawah batas minimum saat ini." />
    @elseif ($isPemilik)
        @if ($poBerjalan->isNotEmpty())
            <div class="mb-6 rounded-[20px] bg-pure-white border border-signal-warning/35 p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div class="space-y-1">
                    <p class="text-[14px] font-semibold text-ink-black">
                        Ada {{ $poBerjalan->count() }} Purchase Order yang sedang berjalan
                    </p>
                    <p class="text-[13px] text-muted-gray leading-[1.5]">
                        Barang yang sudah masuk PO berjalan otomatis tidak dicentang untuk mencegah pesanan ganda ke distributor.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    @foreach ($poBerjalan->take(3) as $poAktif)
                        <a href="{{ route('stok.purchase-order.show', $poAktif) }}"
                           class="surface-pill px-3.5 py-1.5 text-[12px] font-medium text-ink-black hover:bg-canvas-mist transition">
                            {{ $poAktif->no_po }} &middot; {{ \App\Models\PurchaseOrder::labelStatus($poAktif->status) }}
                        </a>
                    @endforeach
                    @if ($poBerjalan->count() > 3)
                        <a href="{{ route('stok.purchase-order.index') }}"
                           class="text-[12px] font-medium text-shop-violet hover:underline px-2">
                            Lihat semua ({{ $poBerjalan->count() }})
                        </a>
                    @endif
                </div>
            </div>
        @endif

        <form id="form-restok-wa"
              method="POST"
              action="{{ route('stok.menipis.pesan-wa') }}"
              data-distributor="{{ json_encode($distributorJson) }}"
              class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            @csrf

            <div class="lg:col-span-7">
                <x-ui.table>
                    <x-slot:toolbar>
                        <div>
                            <p class="text-[15px] font-medium text-ink-black">Barang Perlu Restok</p>
                            <p class="mt-0.5 text-[12px] text-muted-gray">
                                Jumlah pesanan dihitung otomatis menuju target aman 2x batas minimum dan dapat disesuaikan.
                            </p>
                        </div>
                        <x-ui.badge variant="dark">{{ $daftar->count() }} item menipis</x-ui.badge>
                    </x-slot:toolbar>

                    <x-slot:head>
                        <th class="px-4 py-3.5 w-10">Pilih</th>
                        <th class="px-4 py-3.5">Barang</th>
                        <th class="px-4 py-3.5">Stok / Min.</th>
                        <th class="px-4 py-3.5 text-right">Jumlah Pesan</th>
                    </x-slot:head>

                    @foreach ($daftar as $idx => $item)
                        @php
                            $ringkasPo = collect($item->po_aktif)
                                ->map(fn ($p) => "{$p['no_po']} ({$p['status_label']})")
                                ->implode(', ');
                        @endphp
                        <tr data-restok-row
                            data-label="{{ $item->label }}"
                            data-satuan="{{ $item->satuan }}"
                            data-sedang-dipesan="{{ $item->sedang_dipesan ? '1' : '0' }}"
                            data-po-info="{{ $ringkasPo }}"
                            class="hover:bg-canvas-mist/40 transition-colors">
                            <td class="px-4 py-4">
                                <input type="checkbox"
                                       data-restok-check
                                       @checked(! $item->sedang_dipesan)
                                       aria-label="Pilih {{ $item->label }}"
                                       class="w-4 h-4 rounded border-ink-black/25 accent-shop-violet cursor-pointer">
                            </td>
                            <td class="px-4 py-4">
                                <p class="font-medium text-ink-black">{{ $item->label }}</p>
                                <p class="text-[12px] text-muted-gray">
                                    {{ $item->jenis === 'pigura_standar' ? 'Pigura Standar' : 'Bahan Baku' }}
                                </p>
                                @if ($item->sedang_dipesan)
                                    <div class="mt-1.5 flex flex-wrap gap-1.5">
                                        @foreach ($item->po_aktif as $p)
                                            <a href="{{ route('stok.purchase-order.show', $p['po_id']) }}"
                                               class="inline-flex items-center gap-1 rounded-full bg-signal-warning/10 text-signal-warning px-2.5 py-0.5 text-[11px] font-medium hover:underline">
                                                Sudah dipesan di {{ $p['no_po'] }} ({{ $p['status_label'] }} &middot; {{ $p['sisa'] }} {{ $item->satuan }})
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                <x-ui.badge variant="dark">{{ $item->stok }}</x-ui.badge>
                                <span class="text-[12px] text-muted-gray ml-1">/ {{ $item->batas_minimum }} {{ $item->satuan }}</span>
                            </td>
                            <td class="px-4 py-4 text-right whitespace-nowrap">
                                <input type="hidden" name="items[{{ $idx }}][jenis]" value="{{ $item->jenis }}" data-restok-hidden>
                                <input type="hidden" name="items[{{ $idx }}][id]" value="{{ $item->id }}" data-restok-hidden>
                                <div class="inline-flex items-center justify-end gap-2">
                                    <input type="number"
                                           name="items[{{ $idx }}][jumlah]"
                                           value="{{ old("items.{$idx}.jumlah", $item->rekomendasi) }}"
                                           min="1"
                                           required
                                           data-restok-qty
                                           aria-label="Jumlah pesan {{ $item->label }}"
                                           class="w-20 rounded-full bg-pure-white border border-ink-black/15 px-3 py-1.5 text-right text-[14px] font-medium text-ink-black focus:border-ink-black focus:outline-none">
                                    <span class="inline-block w-14 text-left text-[12px] text-muted-gray" style="width: 3.5rem; text-align: left;">{{ $item->satuan }}</span>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>
            </div>

            <aside class="lg:col-span-5 lg:sticky lg:top-8">
                <x-ui.card variant="dark" padding="lg">
                    <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-[12px] font-medium tracking-body-sm text-pure-white"
                          style="background-color: rgba(255, 255, 255, 0.14); color: #ffffff;">
                        <span class="w-1.5 h-1.5 rounded-full bg-shop-violet shrink-0"></span>
                        Asisten Restok WhatsApp
                    </span>
                    <h2 class="mt-3 text-[20px] font-medium tracking-display text-pure-white">
                        Pesan Otomatis ke Distributor
                    </h2>
                    <p class="mt-2 text-[13px] text-pure-white/70 leading-[1.5]">
                        Sistem menyiapkan Draft Purchase Order dan langsung membuka WhatsApp berisi pesan siap kirim. Jika batal mengirim di WA, draft bisa langsung dihapus.
                    </p>

                    <div class="mt-5 space-y-4">
                        <div>
                            <label for="restok_distributor_id" class="block text-[12px] font-medium text-pure-white/80 mb-1.5 pl-1">
                                Distributor Tujuan
                            </label>
                            <select id="restok_distributor_id"
                                    name="distributor_id"
                                    required
                                    class="w-full rounded-full bg-pure-white text-ink-black border border-pure-white/20 px-4 py-2.5 text-[14px] focus:outline-none">
                                @foreach ($distributor as $d)
                                    @php
                                        $terpilih = (string) old('distributor_id', $distributorDefault?->id) === (string) $d->id;
                                    @endphp
                                    <option value="{{ $d->id }}" @selected($terpilih)>
                                        {{ $d->nama }} {{ $d->kontak ? '(' . $d->kontak . ')' : '(Kontak belum diisi)' }}
                                    </option>
                                @endforeach
                            </select>
                            <p id="restok-kontak-peringatan" class="hidden mt-2 text-[12px] text-amber-300">
                                Nomor WhatsApp distributor ini belum diisi. Lengkapi di menu Distributor terlebih dahulu.
                            </p>
                        </div>

                        <div>
                            <div class="flex items-center justify-between gap-2 mb-1.5 px-1">
                                <p class="text-[12px] font-medium text-pure-white/80">Preview Pesan WhatsApp</p>
                                <span id="restok-ringkasan-jumlah" class="text-[11px] text-pure-white/60"></span>
                            </div>
                            <div id="restok-preview-pesan"
                                 class="rounded-[18px] bg-pure-white/10 border border-pure-white/12 p-4 text-[12px] leading-[1.6] text-pure-white/90 whitespace-pre-wrap break-words font-sans max-h-[260px] overflow-y-auto"
                                 style="white-space: pre-wrap; overflow-wrap: break-word; word-break: break-word;"></div>
                        </div>

                        <button id="btn-submit-restok-wa"
                                type="submit"
                                class="btn-violet w-full py-3 px-5 text-[14px] font-medium cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                            Buka WhatsApp &amp; Siapkan Draft PO
                        </button>
                        <p id="restok-error-msg" class="hidden text-[12px] text-amber-300 text-center"></p>
                    </div>
                </x-ui.card>
            </aside>
        </form>
    @else
        <x-ui.table>
            <x-slot:toolbar>
                <p class="text-[15px] font-medium text-ink-black">Barang Perlu Restok</p>
                <x-ui.badge variant="dark">{{ $daftar->count() }} item menipis</x-ui.badge>
            </x-slot:toolbar>
            <x-slot:head>
                <th class="px-6 py-3.5">Barang</th>
                <th class="px-6 py-3.5">Kategori</th>
                <th class="px-6 py-3.5">Stok</th>
                <th class="px-6 py-3.5">Batas Min.</th>
                <th class="px-6 py-3.5 text-right">Saran Restok</th>
            </x-slot:head>
            @foreach ($daftar as $item)
                <tr>
                    <td class="px-6 py-4 font-medium text-ink-black">{{ $item->label }}</td>
                    <td class="px-6 py-4 text-muted-gray">
                        {{ $item->jenis === 'pigura_standar' ? 'Pigura Standar' : 'Bahan Baku' }}
                    </td>
                    <td class="px-6 py-4 font-medium">
                        <x-ui.badge variant="dark">{{ $item->stok }} {{ $item->satuan }}</x-ui.badge>
                    </td>
                    <td class="px-6 py-4 text-muted-gray">{{ $item->batas_minimum }} {{ $item->satuan }}</td>
                    <td class="px-6 py-4 text-right text-slate-ink font-medium">+{{ $item->rekomendasi }} {{ $item->satuan }}</td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('form-restok-wa');
        if (!form) return;

        const daftarDist = JSON.parse(form.dataset.distributor || '[]');
        const selectDist = document.getElementById('restok_distributor_id');
        const previewEl = document.getElementById('restok-preview-pesan');
        const countEl = document.getElementById('restok-ringkasan-jumlah');
        const warnEl = document.getElementById('restok-kontak-peringatan');
        const submitBtn = document.getElementById('btn-submit-restok-wa');
        const rows = Array.from(form.querySelectorAll('[data-restok-row]'));

        const sync = () => {
            const dist = daftarDist.find((d) => Number(d.id) === Number(selectDist?.value));
            const namaDist = dist?.nama || 'Distributor';
            const waValid = Boolean(dist?.wa);
            const terpilih = [];

            rows.forEach((row) => {
                const check = row.querySelector('[data-restok-check]');
                const checked = Boolean(check?.checked);
                row.querySelectorAll('[data-restok-hidden]').forEach((el) => {
                    el.disabled = !checked;
                });
                row.classList.toggle('opacity-60', !checked);

                if (checked) {
                    const qty = Math.max(1, Number(row.querySelector('[data-restok-qty]')?.value || 1));
                    terpilih.push(`- ${row.dataset.label}: ${qty} ${row.dataset.satuan}`);
                }
            });

            if (warnEl) warnEl.classList.toggle('hidden', waValid);
            if (countEl) countEl.textContent = `${terpilih.length} item dipilih`;

            if (previewEl) {
                if (terpilih.length === 0) {
                    const semuaSudahDipesan = rows.length > 0 && rows.every((r) => r.dataset.sedangDipesan === '1');
                    previewEl.textContent = semuaSudahDipesan
                        ? 'Semua barang menipis sudah masuk Purchase Order yang sedang berjalan. Centang barang di tabel hanya jika memang ingin membuat pesanan tambahan.'
                        : 'Centang minimal 1 barang di tabel untuk menyusun pesan WhatsApp.';
                } else {
                    previewEl.textContent =
                        `Halo ${namaDist}, kami dari Pigura Matahari Purwokerto ingin memesan restok barang (No. PO otomatis):\n`
                        + `${terpilih.join('\n')}\n\n`
                        + 'Mohon konfirmasi ketersediaan, harga kesepakatan, dan jadwal pengirimannya. Terima kasih.';
                }
            }

            if (submitBtn) {
                submitBtn.disabled = terpilih.length === 0 || !waValid;
            }
        };

        selectDist?.addEventListener('change', sync);
        rows.forEach((row) => {
            const check = row.querySelector('[data-restok-check]');
            const qty = row.querySelector('[data-restok-qty]');

            check?.addEventListener('change', () => {
                sync();
                if (check.checked) {
                    qty?.focus();
                    qty?.select();
                }
            });

            // Mengubah angka jumlah otomatis mencentang baris agar jumlah selalu bebas dikustomisasi.
            qty?.addEventListener('input', () => {
                if (check && !check.checked) {
                    check.checked = true;
                }
                sync();
            });
        });

        // Buka tab WA langsung di dalam klik user agar tidak diblokir popup blocker browser.
        const errEl = document.getElementById('restok-error-msg');
        let sedangKirim = false;

        const jalankanSubmit = async () => {
            if (sedangKirim) return;

            sedangKirim = true;
            if (errEl) {
                errEl.textContent = '';
                errEl.classList.add('hidden');
            }
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Menyiapkan Draft & Membuka WhatsApp...';
            }

            const payload = new FormData();
            const token = form.querySelector('input[name="_token"]')?.value || '';
            payload.append('_token', token);
            payload.append('distributor_id', selectDist?.value || '');

            let indexKirim = 0;
            rows.forEach((row) => {
                const check = row.querySelector('[data-restok-check]');
                if (!check?.checked) return;
                const jenisVal = row.querySelector('input[name$="[jenis]"]')?.value || '';
                const idVal = row.querySelector('input[name$="[id]"]')?.value || '';
                const qtyVal = Math.max(1, Number(row.querySelector('[data-restok-qty]')?.value || 1));
                payload.append(`items[${indexKirim}][jenis]`, jenisVal);
                payload.append(`items[${indexKirim}][id]`, idVal);
                payload.append(`items[${indexKirim}][jumlah]`, String(qtyVal));
                indexKirim++;
            });

            const waTab = window.open('about:blank', '_blank');

            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: payload,
                });

                const data = await res.json().catch(() => null);

                if (!res.ok || !data?.po_url) {
                    waTab?.close();
                    const pesan = data?.message || 'Gagal membuat PO. Periksa kembali pilihan barang dan kontak distributor.';
                    if (errEl) {
                        errEl.textContent = pesan;
                        errEl.classList.remove('hidden');
                    }
                    sedangKirim = false;
                    if (submitBtn) submitBtn.textContent = 'Buka WhatsApp & Siapkan Draft PO';
                    sync();
                    return;
                }

                if (data.wa_url) {
                    if (waTab && !waTab.closed) {
                        waTab.location.href = data.wa_url;
                    } else {
                        window.location.href = data.wa_url;
                        return;
                    }
                } else {
                    waTab?.close();
                }

                window.location.href = data.po_url;
            } catch {
                waTab?.close();
                if (errEl) {
                    errEl.textContent = 'Koneksi terganggu. Silakan coba klik sekali lagi.';
                    errEl.classList.remove('hidden');
                }
                sedangKirim = false;
                if (submitBtn) submitBtn.textContent = 'Buka WhatsApp & Siapkan Draft PO';
                sync();
            }
        };

        form.addEventListener('submit', (e) => {
            e.preventDefault();
            if (sedangKirim) return;

            const duplikat = rows
                .filter((r) => r.querySelector('[data-restok-check]')?.checked && r.dataset.sedangDipesan === '1')
                .map((r) => `${r.dataset.label} (${r.dataset.poInfo})`);

            if (duplikat.length > 0) {
                const ok = window.confirm(
                    `Perhatian: Barang berikut sudah masuk Purchase Order berjalan:\n- ${duplikat.join('\n- ')}\n\nYakin tetap ingin membuat Draft PO tambahan?`
                );
                if (!ok) return;
            }

            jalankanSubmit();
        });

        sync();
    });
</script>
@endpush
