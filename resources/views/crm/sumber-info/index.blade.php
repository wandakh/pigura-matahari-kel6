@extends('layouts.app')

@section('title', 'Sumber Informasi — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Akun & CRM · Khusus Pemilik"
        title="sumber info"
        subtitle="Kelola master saluran asal pelanggan mengenal Pigura Matahari (misal: Google Maps, Instagram, Mulut ke Mulut)." />

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Form Tambah Sumber Info -->
        <x-ui.card class="lg:col-span-5" padding="lg">
            <x-slot:header>
                <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Tambah Sumber Info</h2>
                <p class="mt-1 text-[13px] tracking-body text-muted-gray">
                    Dipakai karyawan saat mencatat pelanggan baru untuk laporan asal pelanggan.
                </p>
            </x-slot:header>

            <form method="POST" action="{{ route('crm.sumber-info.store') }}" class="space-y-5">
                @csrf

                <x-ui.input
                    name="nama"
                    label="Nama Sumber Info"
                    required
                    maxlength="50"
                    autofocus
                    placeholder="Contoh: TikTok, Brosur Kampus" />

                <x-ui.button type="submit" variant="primary" class="w-full">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                    <span>Tambah Sumber Info</span>
                </x-ui.button>
            </form>
        </x-ui.card>

        <!-- Daftar Sumber Info -->
        <div class="lg:col-span-7">
            @if ($daftar->isEmpty())
                <x-ui.empty-state
                    title="Belum ada sumber informasi"
                    description="Tambahkan saluran asal pelanggan pertama di formulir sebelah kiri." />
            @else
                <x-ui.table>
                    <x-slot:toolbar>
                        <p class="text-[15px] font-medium tracking-body text-ink-black">Daftar Sumber Informasi</p>
                        <x-ui.badge variant="neutral">{{ $daftar->count() }} saluran</x-ui.badge>
                    </x-slot:toolbar>

                    <x-slot:head>
                        <th class="px-6 py-3.5">Nama Saluran</th>
                        <th class="px-6 py-3.5">Jumlah Pelanggan</th>
                        <th class="px-6 py-3.5 text-right">Aksi</th>
                    </x-slot:head>

                    @foreach ($daftar as $item)
                        <tr class="hover:bg-canvas-mist/40 transition-colors">
                            <td class="px-6 py-4 text-[15px] font-medium tracking-body text-ink-black">
                                {{ $item->nama }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <x-ui.badge variant="{{ $item->pelanggan_count > 0 ? 'accent' : 'neutral' }}">
                                    {{ $item->pelanggan_count }} pelanggan
                                </x-ui.badge>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                <div class="inline-flex items-center justify-end gap-2">
                                    <x-ui.button href="{{ route('crm.sumber-info.edit', $item) }}" variant="secondary" size="sm">
                                        Ubah
                                    </x-ui.button>

                                    <form method="POST"
                                          action="{{ route('crm.sumber-info.destroy', $item) }}"
                                          data-confirm-title="Hapus Sumber Info?"
                                          data-confirm="Hapus saluran {{ $item->nama }}? Sumber informasi yang sudah dipakai pada data pelanggan tidak dapat dihapus."
                                          data-confirm-label="Hapus Saluran"
                                          class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <x-ui.button type="submit" variant="danger" size="sm">
                                            Hapus
                                        </x-ui.button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @endif
        </div>
    </div>
@endsection
