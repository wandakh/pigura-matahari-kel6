@extends('layouts.app')

@section('title', 'Ajukan Pesanan — Pigura Matahari')

@section('content')
@php
    $modelsJson = $models->map(fn ($m) => [
        'id'    => $m->id,
        'nama'  => $m->nama,
        'harga' => (float) $m->harga,
        'warna' => $m->warna->map(fn ($w) => ['id' => $w->id, 'nama_warna' => $w->nama_warna])->values(),
    ])->values();

    $standarJson = $standar->map(fn ($s) => [
        'id'     => $s->id,
        'ukuran' => $s->ukuran,
        'harga'  => (float) $s->harga,
    ])->values();

    $promosiJson = $promosiAktif->map(fn ($p) => [
        'id'             => $p->id,
        'judul'          => $p->judul,
        'jenis_potongan' => $p->jenis_potongan,
        'nilai_potongan' => (float) $p->nilai_potongan,
        'berlaku_untuk'  => $p->berlaku_untuk,
        'model_id'       => $p->model_id ? (int) $p->model_id : null,
        'label_potongan' => $p->labelPotongan(),
        'label_cakupan'  => $p->labelCakupan(),
    ])->values();

    $promoDipilih = old('promosi_id', $promosiTerpilih ?? '');
@endphp

    <x-ui.page-header
        eyebrow="Pelanggan · Pesanan Daring"
        title="ajukan pesanan"
        subtitle="Pilih bingkai ukuran standar (4R–12R) atau ukuran custom sesuai foto Anda. Setelah dikonfirmasi toko, Anda dapat langsung membayar via QRIS atau transfer."
        :back-url="route('pesanan.saya.index')"
        back-label="Kembali ke Pesanan Saya" />

    <form id="form-pesanan-daring"
          method="POST"
          action="{{ route('pesanan.saya.store') }}"
          data-models="{{ json_encode($modelsJson) }}"
          data-standar="{{ json_encode($standarJson) }}"
          data-promosi="{{ json_encode($promosiJson) }}"
          class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        @csrf

        <div class="lg:col-span-8 space-y-6">
            <!-- Header Pesanan -->
            <x-ui.card padding="lg">
                <x-slot:header>
                    <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Informasi Pesanan</h2>
                </x-slot:header>

                <div class="space-y-5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-ui.select name="jenis" label="Jenis Pesanan" required>
                            <option value="standar" @selected(old('jenis', 'standar') === 'standar')>Bingkai Standar (4R – 12R)</option>
                            <option value="custom" @selected(old('jenis') === 'custom')>Bingkai Ukuran Custom (cm)</option>
                        </x-ui.select>

                        <x-ui.input
                            name="target_selesai"
                            label="Target Selesai"
                            type="date"
                            min="{{ today()->toDateString() }}"
                            hint="Perkiraan kapan bingkai ingin digunakan." />
                    </div>

                    @if ($promosiAktif->isNotEmpty())
                        <div>
                            <x-ui.select name="promosi_id" label="Gunakan Promosi (Opsional)">
                                <option value="">-- Tanpa Promosi --</option>
                                @foreach ($promosiAktif as $promo)
                                    <option value="{{ $promo->id }}" @selected((string) $promoDipilih === (string) $promo->id)>
                                        {{ $promo->judul }} — {{ $promo->labelPotongan() }} ({{ $promo->labelCakupan() }})
                                    </option>
                                @endforeach
                            </x-ui.select>
                            <p id="promo-status-note" class="hidden mt-1.5 pl-2 text-[12px] tracking-body-sm text-shop-violet"></p>
                        </div>
                    @endif

                    <x-ui.input
                        name="kontak_dihubungi"
                        label="Nomor WhatsApp / Kontak Aktif"
                        maxlength="20"
                        placeholder="Contoh: 081234567890"
                        hint="Digunakan toko untuk memberi kabar saat bingkai siap." />

                    <x-ui.textarea
                        name="catatan_khusus"
                        label="Catatan Khusus"
                        rows="3"
                        placeholder="Contoh: Tambah matboard putih 3 cm atau minta gantungan potret." />
                </div>
            </x-ui.card>

            <!-- Daftar Item Dinamis -->
            <x-ui.card padding="lg">
                <x-slot:header>
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Item Bingkai</h2>
                            <p class="mt-0.5 text-[13px] tracking-body text-muted-gray">Minimal 1 item bingkai dalam satu pesanan.</p>
                        </div>
                        <x-ui.button type="button" id="btn-tambah-item" variant="secondary" size="sm">
                            + Tambah Item
                        </x-ui.button>
                    </div>
                </x-slot:header>

                <div id="daftar-item" class="space-y-4"></div>
            </x-ui.card>
        </div>

        <!-- Ringkasan Estimasi -->
        <aside class="lg:col-span-4 space-y-5 lg:sticky lg:top-8">
            <x-ui.card variant="dark" padding="lg">
                <p class="text-[12px] tracking-body-sm text-pure-white/55">Estimasi Total Tagihan</p>
                <p id="estimasi-total" class="mt-2 text-[30px] font-medium tracking-display text-pure-white tabular-nums">Rp 0</p>
                <div id="estimasi-potongan-wrap" class="hidden mt-2 space-y-0.5 text-[12px] tracking-body-sm tabular-nums">
                    <p class="text-pure-white/60">Harga normal: <span id="estimasi-normal" class="line-through">Rp 0</span></p>
                    <p class="text-shop-violet font-medium">Hemat promo: <span id="estimasi-potongan">- Rp 0</span></p>
                </div>
                <p id="estimasi-dp" class="mt-2 text-[13px] tracking-body text-pure-white/65 tabular-nums">
                    Minimal DP (25%): Rp 0
                </p>

                <div class="mt-6 pt-5 border-t border-pure-white/12 space-y-2 text-[12px] tracking-body-sm text-pure-white/65 leading-[1.5]">
                    <p>&middot; Harga final dihitung otomatis di server: harga model + biaya ukuran standar (atau harga model untuk custom).</p>
                    <p>&middot; Pembayaran daring (QRIS statis atau Transfer) dilakukan setelah toko mengonfirmasi pesanan.</p>
                </div>

                <div class="mt-7">
                    <x-ui.button type="submit" variant="primary" size="lg" class="w-full">
                        <span>Kirim Pengajuan</span>
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                    </x-ui.button>
                </div>
            </x-ui.card>
        </aside>
    </form>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('form-pesanan-daring');
        const models = JSON.parse(form?.dataset.models || '[]');
        const standar = JSON.parse(form?.dataset.standar || '[]');
        const semuaPromo = JSON.parse(form?.dataset.promosi || '[]');
        const jenisSelect = document.getElementById('jenis');
        const promoSelect = document.getElementById('promosi_id');
        const promoNoteEl = document.getElementById('promo-status-note');
        const container = document.getElementById('daftar-item');
        const btnTambah = document.getElementById('btn-tambah-item');
        const totalEl = document.getElementById('estimasi-total');
        const normalEl = document.getElementById('estimasi-normal');
        const potonganEl = document.getElementById('estimasi-potongan');
        const potonganWrap = document.getElementById('estimasi-potongan-wrap');
        const dpEl = document.getElementById('estimasi-dp');

        let rowIndex = 0;

        const fmtRp = (n) => 'Rp ' + Math.round(n || 0).toLocaleString('id-ID');

        const hitungPotonganItem = (promo, hargaDasar, jenis, modelId) => {
            if (!promo || Number(promo.nilai_potongan) <= 0 || hargaDasar <= 0) return 0;
            if (promo.berlaku_untuk !== 'semua' && promo.berlaku_untuk !== jenis) return 0;
            if (promo.model_id !== null && Number(promo.model_id) !== Number(modelId)) return 0;
            const nilai = Number(promo.nilai_potongan);
            const pot = promo.jenis_potongan === 'persen'
                ? Math.round(hargaDasar * (nilai / 100) * 100) / 100
                : nilai;
            return Math.min(hargaDasar, Math.max(0, pot));
        };

        const hitungTotal = () => {
            const jenis = jenisSelect?.value || 'standar';
            const promoAktif = semuaPromo.find((p) => Number(p.id) === Number(promoSelect?.value || 0)) || null;
            let totalNormal = 0;
            let totalPotongan = 0;
            let totalAkhir = 0;

            container.querySelectorAll('[data-item-row]').forEach((row) => {
                const qty = Math.max(1, Number(row.querySelector('[data-field="jumlah"]')?.value || 1));
                const mid = Number(row.querySelector('[data-field="model_id"]')?.value || 0);
                const m = models.find((x) => Number(x.id) === mid);
                const hargaModel = m ? Number(m.harga) : 0;

                let satuanDasar = hargaModel;
                if (jenis === 'standar') {
                    const sid = Number(row.querySelector('[data-field="pigura_standar_id"]')?.value || 0);
                    const s = standar.find((x) => Number(x.id) === sid);
                    const biayaUkuran = s ? Number(s.harga) : 0;
                    satuanDasar = hargaModel + biayaUkuran;
                }

                const potSatuan = hitungPotonganItem(promoAktif, satuanDasar, jenis, mid);
                const satuanAkhir = Math.max(0, satuanDasar - potSatuan);
                const subtotal = satuanAkhir * qty;

                totalNormal += satuanDasar * qty;
                totalPotongan += potSatuan * qty;
                totalAkhir += subtotal;

                const ringkasanEl = row.querySelector('[data-item-ringkasan]');
                if (ringkasanEl) {
                    ringkasanEl.textContent = potSatuan > 0
                        ? `Harga satuan: ${fmtRp(satuanAkhir)} (diskon ${fmtRp(potSatuan)}/pcs) · Subtotal (${qty}×): ${fmtRp(subtotal)}`
                        : `Harga satuan: ${fmtRp(satuanAkhir)} · Subtotal (${qty}×): ${fmtRp(subtotal)}`;
                }
            });

            if (promoNoteEl) {
                if (!promoAktif) {
                    promoNoteEl.classList.add('hidden');
                } else if (totalPotongan > 0) {
                    promoNoteEl.textContent = `Promo diterapkan: hemat ${fmtRp(totalPotongan)} (${promoAktif.label_potongan}).`;
                    promoNoteEl.classList.remove('hidden');
                } else {
                    promoNoteEl.textContent = `Promo "${promoAktif.judul}" hanya berlaku untuk ${promoAktif.label_cakupan}.`;
                    promoNoteEl.classList.remove('hidden');
                }
            }

            if (potonganWrap) potonganWrap.classList.toggle('hidden', totalPotongan <= 0);
            if (normalEl) normalEl.textContent = fmtRp(totalNormal);
            if (potonganEl) potonganEl.textContent = '- ' + fmtRp(totalPotongan);
            if (totalEl) totalEl.textContent = fmtRp(totalAkhir);
            if (dpEl) dpEl.textContent = 'Minimal DP (25%): ' + fmtRp(Math.ceil(totalAkhir * 0.25));
        };

        const syncJenisFields = () => {
            const isStandar = (jenisSelect?.value || 'standar') === 'standar';
            container.querySelectorAll('[data-item-row]').forEach((row) => {
                const wrapStandar = row.querySelector('[data-wrap="standar"]');
                const wrapCustom = row.querySelector('[data-wrap="custom"]');
                const selectStandar = row.querySelector('[data-field="pigura_standar_id"]');
                const inputP = row.querySelector('[data-field="panjang_cm"]');
                const inputL = row.querySelector('[data-field="lebar_cm"]');

                wrapStandar?.classList.toggle('hidden', !isStandar);
                wrapCustom?.classList.toggle('hidden', isStandar);
                if (selectStandar) {
                    selectStandar.required = isStandar;
                    selectStandar.disabled = !isStandar;
                }
                if (inputP) {
                    inputP.required = !isStandar;
                    inputP.disabled = isStandar;
                }
                if (inputL) {
                    inputL.required = !isStandar;
                    inputL.disabled = isStandar;
                }
            });
            hitungTotal();
        };

        const isiWarna = (row, modelId) => {
            const warnaSelect = row.querySelector('[data-field="warna_id"]');
            if (!warnaSelect) return;
            const model = models.find((m) => Number(m.id) === Number(modelId));
            const list = model?.warna || [];
            warnaSelect.innerHTML = '';

            if (!list.length) {
                const opt = document.createElement('option');
                opt.value = '';
                opt.textContent = 'Model belum punya warna';
                warnaSelect.appendChild(opt);
                return;
            }

            list.forEach((w) => {
                const opt = document.createElement('option');
                opt.value = w.id;
                opt.textContent = w.nama_warna;
                warnaSelect.appendChild(opt);
            });
        };

        const tambahBaris = () => {
            const idx = rowIndex++;
            const row = document.createElement('div');
            row.dataset.itemRow = idx;
            row.className = 'rounded-[20px] bg-canvas-mist p-5 space-y-4';

            row.innerHTML = `
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[13px] font-medium tracking-body text-ink-black">Item #${idx + 1}</p>
                    <button type="button" data-hapus-item class="text-[12px] tracking-body-sm text-muted-gray hover:text-ink-black cursor-pointer">Hapus</button>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-[12px] font-medium tracking-body-sm text-ink-black mb-1.5 pl-2">Model Pigura</label>
                        <select name="items[${idx}][model_id]" data-field="model_id" required class="w-full rounded-full bg-pure-white border border-ink-black/12 px-4 py-2.5 text-[14px] tracking-body text-ink-black focus:border-ink-black focus:outline-none"></select>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium tracking-body-sm text-ink-black mb-1.5 pl-2">Warna</label>
                        <select name="items[${idx}][warna_id]" data-field="warna_id" required class="w-full rounded-full bg-pure-white border border-ink-black/12 px-4 py-2.5 text-[14px] tracking-body text-ink-black focus:border-ink-black focus:outline-none"></select>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                    <div data-wrap="standar" class="sm:col-span-2">
                        <label class="block text-[12px] font-medium tracking-body-sm text-ink-black mb-1.5 pl-2">Ukuran Standar</label>
                        <select name="items[${idx}][pigura_standar_id]" data-field="pigura_standar_id" class="w-full rounded-full bg-pure-white border border-ink-black/12 px-4 py-2.5 text-[14px] tracking-body text-ink-black focus:border-ink-black focus:outline-none"></select>
                    </div>
                    <div data-wrap="custom" class="hidden sm:col-span-2 grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[12px] font-medium tracking-body-sm text-ink-black mb-1.5 pl-2">Panjang (cm)</label>
                            <input type="number" step="0.1" min="1" name="items[${idx}][panjang_cm]" data-field="panjang_cm" placeholder="Contoh: 40" class="w-full rounded-full bg-pure-white border border-ink-black/12 px-4 py-2.5 text-[14px] tracking-body text-ink-black focus:border-ink-black focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-[12px] font-medium tracking-body-sm text-ink-black mb-1.5 pl-2">Lebar (cm)</label>
                            <input type="number" step="0.1" min="1" name="items[${idx}][lebar_cm]" data-field="lebar_cm" placeholder="Contoh: 60" class="w-full rounded-full bg-pure-white border border-ink-black/12 px-4 py-2.5 text-[14px] tracking-body text-ink-black focus:border-ink-black focus:outline-none">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium tracking-body-sm text-ink-black mb-1.5 pl-2">Jumlah</label>
                        <input type="number" min="1" value="1" name="items[${idx}][jumlah]" data-field="jumlah" required class="w-full rounded-full bg-pure-white border border-ink-black/12 px-4 py-2.5 text-[14px] tracking-body text-ink-black focus:border-ink-black focus:outline-none">
                    </div>
                </div>
                <p data-item-ringkasan class="pt-2 border-t border-faint-border/70 text-[12px] tracking-body-sm text-muted-gray tabular-nums"></p>
            `;

            const modelSelect = row.querySelector('[data-field="model_id"]');
            models.forEach((m) => {
                const opt = document.createElement('option');
                opt.value = m.id;
                opt.textContent = `${m.nama} (${fmtRp(m.harga)})`;
                modelSelect?.appendChild(opt);
            });

            const standarSelect = row.querySelector('[data-field="pigura_standar_id"]');
            standar.forEach((s) => {
                const opt = document.createElement('option');
                opt.value = s.id;
                opt.textContent = `${s.ukuran} — ${Number(s.harga) > 0 ? '+ ' + fmtRp(s.harga) : 'Tanpa biaya tambahan'}`;
                standarSelect?.appendChild(opt);
            });

            container.appendChild(row);
            isiWarna(row, modelSelect?.value);

            modelSelect?.addEventListener('change', () => {
                isiWarna(row, modelSelect.value);
                hitungTotal();
            });
            row.querySelector('[data-field="pigura_standar_id"]')?.addEventListener('change', hitungTotal);
            row.querySelector('[data-field="jumlah"]')?.addEventListener('input', hitungTotal);
            row.querySelector('[data-hapus-item]')?.addEventListener('click', () => {
                if (container.querySelectorAll('[data-item-row]').length <= 1) return;
                row.remove();
                hitungTotal();
            });

            syncJenisFields();
        };

        jenisSelect?.addEventListener('change', syncJenisFields);
        promoSelect?.addEventListener('change', hitungTotal);
        btnTambah?.addEventListener('click', tambahBaris);

        tambahBaris();
    });
</script>
@endpush
