@extends('layouts.app')

@section('title', 'Tambah Model Pigura — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Akun & CRM · Model Pigura"
        title="tambah model"
        subtitle="Tambahkan model bingkai baru ke katalog Pigura Matahari. Varian warna dapat ditambahkan setelah model tersimpan."
        :back-url="route('crm.model-pigura.index')"
        back-label="Kembali ke Daftar Model" />

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <x-ui.card class="lg:col-span-8" padding="lg">
            <form method="POST" action="{{ route('crm.model-pigura.store') }}" enctype="multipart/form-data" class="space-y-6">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-ui.input
                        name="nama"
                        label="Nama Model Pigura"
                        required
                        maxlength="100"
                        autofocus
                        placeholder="Contoh: Klasik Kayu" />

                    <x-ui.input
                        name="harga"
                        label="Harga Dasar (Rp)"
                        type="number"
                        min="0"
                        step="100"
                        required
                        placeholder="Contoh: 85000"
                        hint="Dipakai sebagai acuan harga pesanan custom." />
                </div>

                <x-ui.textarea
                    name="deskripsi"
                    label="Deskripsi Model"
                    rows="3"
                    placeholder="Contoh: Bingkai kayu profil klasik cocok untuk foto keluarga dan lukisan." />

                <x-ui.input
                    name="foto"
                    label="Foto Katalog"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    hint="Format JPG, PNG, atau WEBP maksimal 2 MB." />

                <div class="pt-5 border-t border-faint-border flex flex-wrap items-center justify-between gap-3">
                    <x-ui.button href="{{ route('crm.model-pigura.index') }}" variant="secondary">
                        Batal
                    </x-ui.button>
                    <x-ui.button type="submit" variant="primary">
                        <span>Simpan Model</span>
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>

        <aside class="lg:col-span-4 space-y-5">
            <x-ui.card padding="sm">
                <p class="px-2 pb-3 text-[12px] tracking-body-sm text-muted-gray">Pratinjau Foto</p>
                <div class="aspect-square rounded-[20px] bg-canvas-mist overflow-hidden flex items-center justify-center">
                    <img id="preview-foto" src="" alt="Pratinjau foto model" class="hidden w-full h-full object-cover">
                    <div id="preview-placeholder" class="text-center px-6">
                        <div class="w-12 h-12 rounded-[16px] bg-pure-white shadow-pill mx-auto flex items-center justify-center text-muted-gray">
                            <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="4" width="16" height="16" rx="3"/><rect x="8" y="8" width="8" height="8" rx="1.5"/></svg>
                        </div>
                        <p class="mt-3 text-[13px] tracking-body text-muted-gray">
                            Foto yang Anda pilih akan tampil di sini dengan rasio 1:1.
                        </p>
                    </div>
                </div>
            </x-ui.card>
        </aside>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const input = document.getElementById('foto');
        const img = document.getElementById('preview-foto');
        const placeholder = document.getElementById('preview-placeholder');

        input?.addEventListener('change', (e) => {
            const file = e.target.files?.[0];
            if (!file) {
                img?.classList.add('hidden');
                placeholder?.classList.remove('hidden');
                return;
            }
            const reader = new FileReader();
            reader.onload = (ev) => {
                if (img) {
                    img.src = ev.target?.result || '';
                    img.classList.remove('hidden');
                }
                placeholder?.classList.add('hidden');
            };
            reader.readAsDataURL(file);
        });
    });
</script>
@endpush
