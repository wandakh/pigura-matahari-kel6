<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Sistem Informasi Pigura Matahari')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 text-gray-800 flex min-h-screen">

    <!-- Sidebar Navigasi Modular -->
    <aside class="w-64 bg-slate-900 text-white flex flex-col">
        <div class="p-4 border-b border-slate-700">
            <h1 class="font-bold text-lg">Pigura Matahari</h1>
            <p class="text-xs text-slate-400 capitalize">
                {{ auth()->user()->nama }} ({{ auth()->user()->role }})
            </p>
        </div>

        <nav class="flex-1 p-3 space-y-4 overflow-y-auto text-sm">
            {{-- Slot Menu Masing-Masing Anggota --}}
            @include('layouts.partials.menu-keuangan')
            @include('layouts.partials.menu-pesanan')
            @include('layouts.partials.menu-stok')
            @include('layouts.partials.menu-crm')
        </nav>

        <form action="{{ route('logout') }}" method="POST" class="p-3 border-t border-slate-700">
            @csrf
            <button type="submit" class="w-full text-left px-3 py-2 rounded bg-red-600/80 hover:bg-red-600 text-white text-sm">
                Keluar
            </button>
        </form>
    </aside>

    <!-- Konten Utama -->
    <main class="flex-1 p-6">
        @if(session('success'))
            <div class="mb-4 p-3 rounded bg-green-100 text-green-800 border border-green-300">
                {{ session('success') }}
            </div>
        @endif

        @yield('content')
    </main>

</body>
</html>