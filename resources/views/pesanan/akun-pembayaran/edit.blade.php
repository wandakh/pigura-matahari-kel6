@extends('layouts.app')

@section('title', 'Ubah Akun Pembayaran — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Akun Pembayaran · Khusus Pemilik"
        title="ubah akun pembayaran"
        subtitle="Perbarui informasi rekening bank atau gambar QRIS statis."
        :back-url="route('pesanan.akun-pembayaran.index')"
        back-label="Kembali ke Akun Pembayaran" />

    <x-ui.card class="max-w-[640px]" padding="lg">
        <form method="POST" action="{{ route('pesanan.akun-pembayaran.update', $akunPembayaran) }}" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @method('PUT')

            <x-ui.select name="metode" label="Metode Pembayaran" required>
                <option value="transfer" @selected(old('metode', $akunPembayaran->metode) === 'transfer')>Transfer Bank</option>
                <option value="qris" @selected(old('metode', $akunPembayaran->metode) === 'qris')>QRIS Statis</option>
            </x-ui.select>

            <x-ui.input name="atas_nama" label="Atas Nama" :value="$akunPembayaran->atas_nama" required maxlength="100" />

            <div id="wrap-transfer" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-ui.input name="nama_bank" label="Nama Bank" :value="$akunPembayaran->nama_bank" maxlength="50" />
                <x-ui.input name="no_rekening" label="Nomor Rekening" :value="$akunPembayaran->no_rekening" maxlength="30" />
            </div>

            <div id="wrap-qris" class="hidden space-y-3">
                @if ($akunPembayaran->gambar_qris)
                    <div class="rounded-[20px] bg-canvas-mist p-4 flex items-center gap-4">
                        <img src="{{ asset('storage/' . $akunPembayaran->gambar_qris) }}" alt="QRIS saat ini" class="w-20 h-20 object-contain rounded-[12px] bg-pure-white p-1">
                        <p class="text-[12px] text-muted-gray">Gambar QRIS saat ini. Unggah gambar baru hanya jika ingin menggantinya.</p>
                    </div>
                @endif
                <x-ui.input name="gambar_qris" label="Ganti Gambar QRIS" type="file" accept="image/jpeg,image/png,image/webp" />
            </div>

            <div class="pt-4 border-t border-faint-border flex flex-wrap items-center justify-between gap-3">
                <x-ui.button href="{{ route('pesanan.akun-pembayaran.index') }}" variant="secondary">Batal</x-ui.button>
                <x-ui.button type="submit" variant="primary">Simpan Perubahan</x-ui.button>
            </div>
        </form>
    </x-ui.card>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const metodeEl = document.getElementById('metode');
        const wrapTransfer = document.getElementById('wrap-transfer');
        const wrapQris = document.getElementById('wrap-qris');

        const sync = () => {
            const isTransfer = (metodeEl?.value || 'transfer') === 'transfer';
            wrapTransfer?.classList.toggle('hidden', !isTransfer);
            wrapQris?.classList.toggle('hidden', isTransfer);
        };

        metodeEl?.addEventListener('change', sync);
        sync();
    });
</script>
@endpush
