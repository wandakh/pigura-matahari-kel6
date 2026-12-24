@extends('layouts.app')

@section('title', 'Akun Karyawan — Pigura Matahari')

@section('content')
    <x-ui.page-header
        eyebrow="Akun & CRM · Khusus Pemilik"
        title="akun karyawan"
        subtitle="Kelola akses login staf bengkel, nonaktifkan akun yang tidak lagi bertugas, atau reset kata sandi kapan saja.">
        <x-slot:actions>
            <x-ui.button href="{{ route('crm.akun-karyawan.create') }}" variant="primary">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                <span>Tambah Karyawan</span>
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($akun->isEmpty())
        <x-ui.empty-state
            title="Belum ada akun karyawan"
            description="Tambahkan akun karyawan pertama agar staf dapat login untuk mencatat pesanan toko, verifikasi pembayaran, dan memperbarui stok.">
            <x-slot:icon>
                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8.5" r="3.5"/><path d="M5.5 20a6.5 6.5 0 0 1 13 0"/></svg>
            </x-slot:icon>
            <x-slot:action>
                <x-ui.button href="{{ route('crm.akun-karyawan.create') }}" variant="primary">
                    Tambah Karyawan Pertama
                </x-ui.button>
            </x-slot:action>
        </x-ui.empty-state>
    @else
        <x-ui.table>
            <x-slot:toolbar>
                <div>
                    <p class="text-[15px] font-medium tracking-body text-ink-black">Daftar Akun Karyawan</p>
                    <p class="mt-0.5 text-[12px] tracking-body-sm text-muted-gray">
                        Akun yang sudah memiliki riwayat transaksi tidak dapat dihapus—cukup nonaktifkan agar tidak bisa login.
                    </p>
                </div>
                <p class="text-[12px] tracking-body-sm text-muted-gray shrink-0">
                    Menampilkan {{ $akun->count() }} dari {{ $akun->total() }} akun
                </p>
            </x-slot:toolbar>

            <x-slot:head>
                <th class="px-6 py-3.5">Karyawan</th>
                <th class="px-6 py-3.5">Status Akses</th>
                <th class="px-6 py-3.5">Terdaftar</th>
                <th class="px-6 py-3.5 text-right">Aksi</th>
            </x-slot:head>

            @foreach ($akun as $item)
                @php
                    $inisial = collect(explode(' ', trim($item->nama)))
                        ->filter()
                        ->take(2)
                        ->map(fn ($b) => mb_strtoupper(mb_substr($b, 0, 1)))
                        ->implode('') ?: 'K';
                @endphp
                <tr class="hover:bg-canvas-mist/40 transition-colors">
                    <td class="px-6 py-4">
                        <div class="flex items-center gap-3.5">
                            <div class="w-10 h-10 rounded-full border border-faint-border {{ $item->aktif ? 'bg-canvas-mist text-ink-black' : 'bg-canvas-mist/50 text-muted-gray' }} flex items-center justify-center text-[12px] font-medium tracking-micro shrink-0">
                                {{ $inisial }}
                            </div>
                            <div class="min-w-0">
                                <p class="text-[15px] font-medium tracking-body {{ $item->aktif ? 'text-ink-black' : 'text-muted-gray' }} truncate">
                                    {{ $item->nama }}
                                </p>
                                <p class="text-[12px] tracking-body-sm text-muted-gray truncate">
                                    {{ '@' . $item->username }}
                                </p>
                            </div>
                        </div>
                    </td>

                    <td class="px-6 py-4 whitespace-nowrap">
                        @if ($item->aktif)
                            <x-ui.badge variant="accent">Aktif</x-ui.badge>
                        @else
                            <div class="inline-flex items-center gap-2">
                                <x-ui.badge variant="neutral">Nonaktif</x-ui.badge>
                                <span class="text-[12px] tracking-body-sm text-muted-gray hidden sm:inline">Tidak bisa login</span>
                            </div>
                        @endif
                    </td>

                    <td class="px-6 py-4 whitespace-nowrap text-[14px] tracking-body text-muted-gray">
                        {{ $item->created_at ? $item->created_at->locale('id')->translatedFormat('d M Y') : '—' }}
                    </td>

                    <td class="px-6 py-4 whitespace-nowrap text-right">
                        <div class="inline-flex items-center justify-end gap-2">
                            <x-ui.button href="{{ route('crm.akun-karyawan.edit', $item) }}" variant="secondary" size="sm">
                                Ubah &amp; Sandi
                            </x-ui.button>

                            <form method="POST" action="{{ route('crm.akun-karyawan.aktif', $item) }}" class="inline">
                                @csrf
                                @method('PATCH')
                                <x-ui.button type="submit" variant="ghost" size="sm">
                                    {{ $item->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                </x-ui.button>
                            </form>

                            <form method="POST"
                                  action="{{ route('crm.akun-karyawan.destroy', $item) }}"
                                  data-confirm-title="Hapus Akun Karyawan?"
                                  data-confirm="Akun {{ $item->nama }} ({{ '@' . $item->username }}) akan dihapus permanen. Jika akun sudah memiliki riwayat transaksi, penghapusan akan ditolak otomatis dan Anda cukup menonaktifkannya."
                                  data-confirm-label="Hapus Akun"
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

            @if ($akun->hasPages())
                <x-slot:footer>
                    {{ $akun->links('components.ui.pagination') }}
                </x-slot:footer>
            @endif
        </x-ui.table>
    @endif
@endsection
