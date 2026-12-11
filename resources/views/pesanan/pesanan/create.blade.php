@extends('layouts.app')

@section('title', 'Catat Pesanan Toko — Pigura Matahari')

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
        'stok'   => (int) $s->stok,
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
@endphp

    <x-ui.page-header
        eyebrow="Pesanan & Pembayaran · Transaksi Offline"
        title="catat pesanan toko"
        subtitle="Catat pesanan walk-in langsung di toko. Stok pigura standar otomatis dipotong oleh prosedur database (atau berstatus menunggu bahan jika stok kurang)."
        :back-url="route('pesanan.pesanan.index')"
        back-label="Kembali ke Daftar Pesanan" />

    <form id="form-pesanan-toko"
          method="POST"
          action="{{ route('pesanan.pesanan.store') }}"
          data-models="{{ json_encode($modelsJson) }}"
          data-standar="{{ json_encode($standarJson) }}"
          data-promosi="{{ json_encode($promosiJson) }}"
          class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        @csrf

        <div class="lg:col-span-8 space-y-6">
            <x-ui.card padding="lg">
                <x-slot:header>
                    <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Data Pelanggan &amp; Pesanan</h2>
                </x-slot:header>

                <div class="space-y-5">
                    @php
                        $modeAwal = old('mode_pelanggan', $pelanggan->isEmpty() ? 'baru' : 'lama');
                    @endphp
                    <input type="hidden" id="mode_pelanggan" name="mode_pelanggan" value="{{ $modeAwal }}">

                    <!-- Pilih Walk-in Tersimpan atau Tambah Pelanggan Walk-in Baru -->
                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
                            <span class="text-[13px] font-medium tracking-body text-ink-black pl-2">Pelanggan Walk-in</span>
                            <div class="inline-flex items-center gap-1 rounded-full bg-canvas-mist p-1 border border-faint-border" role="group" aria-label="Mode input pelanggan walk-in">
                                <button type="button"
                                        data-mode-pelanggan="lama"
                                        aria-pressed="{{ $modeAwal === 'lama' ? 'true' : 'false' }}"
                                        class="rounded-full px-3.5 py-1 text-[12px] font-medium transition cursor-pointer {{ $modeAwal === 'lama' ? 'bg-ink-black text-pure-white' : 'text-slate-ink hover:text-ink-black' }}">
                                    Pilih Tersimpan
                                </button>
                                <button type="button"
                                        data-mode-pelanggan="baru"
                                        aria-pressed="{{ $modeAwal === 'baru' ? 'true' : 'false' }}"
                                        class="rounded-full px-3.5 py-1 text-[12px] font-medium transition cursor-pointer {{ $modeAwal === 'baru' ? 'bg-ink-black text-pure-white' : 'text-slate-ink hover:text-ink-black' }}">
                                    + Pelanggan Baru
                                </button>
                            </div>
                        </div>

                        <div id="wrap-pelanggan-lama" class="{{ $modeAwal === 'baru' ? 'hidden' : '' }}">
                            <x-ui.select name="pelanggan_id" label="" :required="$modeAwal !== 'baru'" hint="Hanya menampilkan pelanggan walk-in (non-daring). Klik '+ Pelanggan Baru' untuk menambah pembeli baru.">
                                <option value="">-- Pilih Pelanggan Walk-in --</option>
                                @foreach ($pelanggan as $p)
                                    <option value="{{ $p->id }}" @selected((string) old('pelanggan_id') === (string) $p->id)>
                                        {{ $p->nama }}{{ $p->no_hp ? ' (' . $p->no_hp . ')' : '' }}
                                    </option>
                                @endforeach
                            </x-ui.select>
                        </div>

                        <div id="wrap-pelanggan-baru" class="{{ $modeAwal === 'baru' ? '' : 'hidden' }} rounded-[20px] bg-canvas-mist p-4 space-y-3.5">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <x-ui.input
                                    name="pelanggan_baru_nama"
                                    label="Nama Pelanggan Walk-in"
                                    maxlength="100"
                                    :required="$modeAwal === 'baru'"
                                    placeholder="Contoh: Pak Hendra" />
                                <x-ui.input
                                    name="pelanggan_baru_no_hp"
                                    label="No. HP / WhatsApp"
                                    maxlength="20"
                                    placeholder="Contoh: 081234567890" />
                            </div>
                            <x-ui.select name="pelanggan_baru_jenis" label="Jenis Pelanggan">
                                <option value="individu" @selected(old('pelanggan_baru_jenis', 'individu') === 'individu')>Individu</option>
                                <option value="institusi" @selected(old('pelanggan_baru_jenis') === 'institusi')>Institusi</option>
                                <option value="reseller" @selected(old('pelanggan_baru_jenis') === 'reseller')>Reseller</option>
                            </x-ui.select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <x-ui.select name="jenis" label="Jenis Pesanan" required>
                            <option value="standar" @selected(old('jenis', 'standar') === 'standar')>Bingkai Standar (4R – 12R)</option>
                            <option value="custom" @selected(old('jenis') === 'custom')>Bingkai Ukuran Custom (cm)</option>
                        </x-ui.select>

                        <x-ui.input name="target_selesai" label="Target Selesai" type="date" min="{{ today()->toDateString() }}" />
                        <x-ui.input name="kontak_dihubungi" label="Kontak Dihubungi" maxlength="20" placeholder="0812..." />
                    </div>

                    @if ($promosiAktif->isNotEmpty())
                        <div>
                            <x-ui.select name="promosi_id" label="Terapkan Promosi Aktif (Opsional)">
                                <option value="">-- Tanpa Promosi --</option>
                                @foreach ($promosiAktif as $promo)
                                    <option value="{{ $promo->id }}" @selected((string) old('promosi_id') === (string) $promo->id)>
                                        {{ $promo->judul }} — {{ $promo->labelPotongan() }} ({{ $promo->labelCakupan() }})
                                    </option>
                                @endforeach
                            </x-ui.select>
                            <p id="promo-status-note" class="hidden mt-1.5 pl-2 text-[12px] tracking-body-sm text-shop-violet"></p>
                        </div>
                    @endif

                    <x-ui.textarea name="catatan_khusus" label="Catatan Khusus" rows="2" placeholder="Catatan pengerjaan bingkai..." />
                </div>
            </x-ui.card>

            <x-ui.card padding="lg">
                <x-slot:header>
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Item Bingkai</h2>
                        <x-ui.button type="button" id="btn-tambah-item" variant="secondary" size="sm">+ Tambah Item</x-ui.button>
                    </div>
                </x-slot:header>

                <div id="daftar-item" class="space-y-4"></div>
            </x-ui.card>
        </div>

        <aside class="lg:col-span-4 lg:sticky lg:top-8">
            <x-ui.card variant="dark" padding="lg">
                <p class="text-[12px] tracking-body-sm text-pure-white/55">Estimasi Total Tagihan</p>
                <p id="estimasi-total" class="mt-2 text-[30px] font-medium tracking-display text-pure-white tabular-nums">Rp 0</p>
                <div id="estimasi-potongan-wrap" class="hidden mt-2 space-y-0.5 text-[12px] tracking-body-sm tabular-nums">
                    <p class="text-pure-white/60">Harga normal: <span id="estimasi-normal" class="line-through">Rp 0</span></p>
                    <p class="text-shop-violet font-medium">Hemat promo: <span id="estimasi-potongan">- Rp 0</span></p>
                </div>
                <p id="estimasi-dp" class="mt-2 text-[13px] tracking-body text-pure-white/65 tabular-nums">Minimal DP (25%): Rp 0</p>

                <div class="mt-6 pt-5 border-t border-pure-white/12 text-[12px] text-pure-white/65 space-y-1.5">
                    <p>&middot; Harga satuan standar = harga model + biaya ukuran standar (custom = harga model).</p>
                    <p>&middot; Setelah disimpan, Anda akan diarahkan ke halaman detail untuk mencatat pembayaran Tunai, Transfer, atau QRIS.</p>
                </div>

                <div class="mt-7">
                    <x-ui.button type="submit" variant="primary" size="lg" class="w-full">
                        Simpan &amp; Terima Pesanan
                    </x-ui.button>
                </div>
            </x-ui.card>
        </aside>
    </form>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('form-pesanan-toko');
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
                    const s = standar.find((x) => Number(x.id) === Number(row.querySelector('[data-field="pigura_standar_id"]')?.value || 0));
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
                row.querySelector('[data-wrap="standar"]')?.classList.toggle('hidden', !isStandar);
                row.querySelector('[data-wrap="custom"]')?.classList.toggle('hidden', isStandar);
                const ss = row.querySelector('[data-field="pigura_standar_id"]');
                const ip = row.querySelector('[data-field="panjang_cm"]');
                const il = row.querySelector('[data-field="lebar_cm"]');
                if (ss) {
                    ss.required = isStandar;
                    ss.disabled = !isStandar;
                }
                if (ip) {
                    ip.required = !isStandar;
                    ip.disabled = isStandar;
                }
                if (il) {
                    il.required = !isStandar;
                    il.disabled = isStandar;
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
                    <p class="text-[13px] font-medium text-ink-black">Item #${idx + 1}</p>
                    <button type="button" data-hapus-item class="text-[12px] text-muted-gray hover:text-ink-black cursor-pointer">Hapus</button>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-[12px] font-medium text-ink-black mb-1.5 pl-2">Model Pigura</label>
                        <select name="items[${idx}][model_id]" data-field="model_id" required class="w-full rounded-full bg-pure-white border border-ink-black/12 px-4 py-2.5 text-[14px] text-ink-black"></select>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-ink-black mb-1.5 pl-2">Warna</label>
                        <select name="items[${idx}][warna_id]" data-field="warna_id" required class="w-full rounded-full bg-pure-white border border-ink-black/12 px-4 py-2.5 text-[14px] text-ink-black"></select>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                    <div data-wrap="standar" class="sm:col-span-2">
                        <label class="block text-[12px] font-medium text-ink-black mb-1.5 pl-2">Ukuran Standar</label>
                        <select name="items[${idx}][pigura_standar_id]" data-field="pigura_standar_id" class="w-full rounded-full bg-pure-white border border-ink-black/12 px-4 py-2.5 text-[14px] text-ink-black"></select>
                    </div>
                    <div data-wrap="custom" class="hidden sm:col-span-2 grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[12px] font-medium text-ink-black mb-1.5 pl-2">Panjang (cm)</label>
                            <input type="number" step="0.1" min="1" name="items[${idx}][panjang_cm]" data-field="panjang_cm" class="w-full rounded-full bg-pure-white border border-ink-black/12 px-4 py-2.5 text-[14px] text-ink-black">
                        </div>
                        <div>
                            <label class="block text-[12px] font-medium text-ink-black mb-1.5 pl-2">Lebar (cm)</label>
                            <input type="number" step="0.1" min="1" name="items[${idx}][lebar_cm]" data-field="lebar_cm" class="w-full rounded-full bg-pure-white border border-ink-black/12 px-4 py-2.5 text-[14px] text-ink-black">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-ink-black mb-1.5 pl-2">Jumlah</label>
                        <input type="number" min="1" value="1" name="items[${idx}][jumlah]" data-field="jumlah" required class="w-full rounded-full bg-pure-white border border-ink-black/12 px-4 py-2.5 text-[14px] text-ink-black">
                    </div>
                </div>
                <p data-item-ringkasan class="pt-2 border-t border-faint-border/70 text-[12px] text-muted-gray tabular-nums"></p>
            `;

            const ms = row.querySelector('[data-field="model_id"]');
            models.forEach((m) => {
                const opt = document.createElement('option');
                opt.value = m.id;
                opt.textContent = `${m.nama} (${fmtRp(m.harga)})`;
                ms?.appendChild(opt);
            });

            const ss = row.querySelector('[data-field="pigura_standar_id"]');
            standar.forEach((s) => {
                const opt = document.createElement('option');
                opt.value = s.id;
                opt.textContent = `${s.ukuran} — ${Number(s.harga) > 0 ? '+ ' + fmtRp(s.harga) : 'Tanpa biaya tambahan'} (Stok: ${s.stok})`;
                ss?.appendChild(opt);
            });

            container.appendChild(row);
            isiWarna(row, ms?.value);
            ms?.addEventListener('change', () => { isiWarna(row, ms.value); hitungTotal(); });
            row.querySelector('[data-field="pigura_standar_id"]')?.addEventListener('change', hitungTotal);
            row.querySelector('[data-field="jumlah"]')?.addEventListener('input', hitungTotal);
            row.querySelector('[data-hapus-item]')?.addEventListener('click', () => {
                if (container.querySelectorAll('[data-item-row]').length <= 1) return;
                row.remove();
                hitungTotal();
            });
            syncJenisFields();
        };

        const modeInput = document.getElementById('mode_pelanggan');
        const wrapLama = document.getElementById('wrap-pelanggan-lama');
        const wrapBaru = document.getElementById('wrap-pelanggan-baru');
        const selectPelanggan = document.getElementById('pelanggan_id');
        const inputNamaBaru = document.getElementById('pelanggan_baru_nama');
        const modeBtns = Array.from(document.querySelectorAll('[data-mode-pelanggan]'));

        const setModePelanggan = (mode) => {
            const isBaru = mode === 'baru';
            if (modeInput) modeInput.value = isBaru ? 'baru' : 'lama';
            wrapLama?.classList.toggle('hidden', isBaru);
            wrapBaru?.classList.toggle('hidden', !isBaru);
            if (selectPelanggan) {
                selectPelanggan.required = !isBaru;
                selectPelanggan.disabled = isBaru;
            }
            if (inputNamaBaru) {
                inputNamaBaru.required = isBaru;
                inputNamaBaru.disabled = !isBaru;
            }
            modeBtns.forEach((b) => {
                const active = b.dataset.modePelanggan === (isBaru ? 'baru' : 'lama');
                b.setAttribute('aria-pressed', active ? 'true' : 'false');
                b.classList.toggle('bg-ink-black', active);
                b.classList.toggle('text-pure-white', active);
                b.classList.toggle('text-slate-ink', !active);
                b.classList.toggle('hover:text-ink-black', !active);
            });
        };

        modeBtns.forEach((btn) => {
            btn.addEventListener('click', () => setModePelanggan(btn.dataset.modePelanggan || 'lama'));
        });
        setModePelanggan(modeInput?.value || 'lama');

        jenisSelect?.addEventListener('change', syncJenisFields);
        promoSelect?.addEventListener('change', hitungTotal);
        btnTambah?.addEventListener('click', tambahBaris);
        tambahBaris();
    });
</script>
@endpush
