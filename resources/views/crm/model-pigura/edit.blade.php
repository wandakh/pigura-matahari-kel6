@extends('layouts.app')

@section('title', 'Ubah Model Pigura — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Akun & CRM · Model Pigura"
        title="ubah model"
        subtitle="Perbarui informasi {{ $modelPigura->nama }}. Perubahan harga tidak mengubah pesanan lama yang sudah tercatat."
        :back-url="route('crm.model-pigura.index')"
        back-label="Kembali ke Daftar Model">
        <x-slot:actions>
            <x-ui.button href="{{ route('crm.model-pigura.warna.index', $modelPigura) }}" variant="dark">
                Kelola Warna Model Ini
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <x-ui.card class="lg:col-span-8" padding="lg">
            <form method="POST" action="{{ route('crm.model-pigura.update', $modelPigura) }}" enctype="multipart/form-data" class="space-y-6">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-ui.input
                        name="nama"
                        label="Nama Model Pigura"
                        :value="$modelPigura->nama"
                        required
                        maxlength="100" />

                    <x-ui.input
                        name="harga"
                        label="Harga Dasar (Rp)"
                        type="number"
                        min="0"
                        step="100"
                        :value="(int) $modelPigura->harga"
                        required />
                </div>

                <x-ui.textarea
                    name="deskripsi"
                    label="Deskripsi Model"
                    rows="3"
                    :value="$modelPigura->deskripsi" />

                <x-ui.input
                    name="foto"
                    label="Ganti Foto Katalog"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    hint="Biarkan kosong jika tetap memakai foto yang ada. Format JPG, PNG, atau WEBP maks. 2 MB." />

                <div class="pt-5 border-t border-faint-border flex flex-wrap items-center justify-between gap-3">
                    <x-ui.button href="{{ route('crm.model-pigura.index') }}" variant="secondary">
                        Batal
                    </x-ui.button>
                    <x-ui.button type="submit" variant="primary">
                        <span>Simpan Perubahan</span>
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>

        <aside class="lg:col-span-4 space-y-5">
            <x-ui.card padding="sm">
                <div class="px-2 pb-3 flex items-center justify-between gap-2">
                    <p class="text-[12px] tracking-body-sm text-muted-gray">Foto Saat Ini</p>
                    @if ($modelPigura->aktif)
                        <x-ui.badge variant="accent">Aktif</x-ui.badge>
                    @else
                        <x-ui.badge variant="neutral">Nonaktif</x-ui.badge>
                    @endif
                </div>
                <div class="aspect-square rounded-[20px] bg-canvas-mist overflow-hidden flex items-center justify-center">
                    <img id="preview-foto"
                         src="{{ $modelPigura->foto ? asset('storage/' . $modelPigura->foto) : '' }}"
                         alt="{{ $modelPigura->nama }}"
                         class="{{ $modelPigura->foto ? '' : 'hidden' }} w-full h-full object-cover">
                    <div id="preview-placeholder" class="{{ $modelPigura->foto ? 'hidden' : '' }} text-center px-6">
                        <p class="text-[13px] tracking-body text-muted-gray">
                            Belum ada foto katalog untuk model ini.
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
            if (!file) return;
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
