@extends('layouts.app')

@section('title', 'Tambah Akun Pembayaran — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Akun Pembayaran · Khusus Pemilik"
        title="tambah akun pembayaran"
        subtitle="Tambahkan rekening bank untuk transfer atau unggah gambar QRIS statis resmi Pigura Matahari."
        :back-url="route('pesanan.akun-pembayaran.index')"
        back-label="Kembali ke Akun Pembayaran" />

    <x-ui.card class="max-w-[640px]" padding="lg">
        <form method="POST" action="{{ route('pesanan.akun-pembayaran.store') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf

            <x-ui.select name="metode" label="Metode Pembayaran" required>
                <option value="transfer" @selected(old('metode', 'transfer') === 'transfer')>Transfer Bank</option>
                <option value="qris" @selected(old('metode') === 'qris')>QRIS Statis</option>
            </x-ui.select>

            <x-ui.input name="atas_nama" label="Atas Nama" required maxlength="100" placeholder="Contoh: Pigura Matahari Purwokerto" />

            <div id="wrap-transfer" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-ui.input name="nama_bank" label="Nama Bank" maxlength="50" placeholder="Contoh: BCA, BRI, Mandiri" />
                <x-ui.input name="no_rekening" label="Nomor Rekening" maxlength="30" placeholder="Contoh: 1234567890" />
            </div>

            <div id="wrap-qris" class="hidden">
                <x-ui.input name="gambar_qris" label="Gambar QRIS Statis" type="file" accept="image/jpeg,image/png,image/webp" hint="JPG/PNG/WEBP maks. 2 MB." />
            </div>

            <div class="pt-4 border-t border-faint-border flex flex-wrap items-center justify-between gap-3">
                <x-ui.button href="{{ route('pesanan.akun-pembayaran.index') }}" variant="secondary">Batal</x-ui.button>
                <x-ui.button type="submit" variant="primary">Simpan Akun Pembayaran</x-ui.button>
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
