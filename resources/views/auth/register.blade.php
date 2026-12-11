<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Pelanggan — Pigura Matahari</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-pm.png') }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="bg-canvas-mist text-ink-black min-h-screen antialiased selection:bg-violet-wash/50 selection:text-ink-black flex flex-col">

    <main class="flex-1 w-full max-w-[600px] mx-auto px-4 sm:px-6 py-10 md:py-14">
        <div class="text-center mb-8">
            <a href="{{ route('login') }}" class="inline-flex items-center gap-3 text-[28px] sm:text-[34px] font-medium tracking-display text-ink-black">
                <img src="{{ asset('images/logo-pm.png') }}"
                     alt="Logo Pigura Matahari"
                     class="w-10 h-10 rounded-[12px] object-cover shrink-0 shadow-[0_2px_8px_rgba(11,34,75,0.2)]">
                <span>pigura matahari<span class="text-shop-violet">.</span></span>
            </a>
            <p class="mt-2 text-[15px] tracking-body-lg text-muted-gray">
                Buat akun pelanggan untuk menjelajahi katalog dan mengajukan pesanan bingkai secara daring.
            </p>
        </div>

        <section class="surface-card p-7 sm:p-10">
            <div>
                <p class="text-[12px] font-semibold uppercase tracking-[0.06em] text-shop-violet">
                    Pendaftaran Akun Pelanggan
                </p>
                <h1 class="mt-2 text-[24px] font-semibold tracking-display text-ink-black leading-[1.15]">
                    Lengkapi Data Diri Anda
                </h1>
            </div>

            @if ($errors->any())
                <div role="alert" class="mt-6 rounded-[20px] bg-ink-black text-pure-white px-5 py-4">
                    <p class="text-[13px] font-medium tracking-body">Periksa kembali isian berikut:</p>
                    <ul class="mt-1.5 space-y-1 text-[13px] tracking-body text-pure-white/80">
                        @foreach ($errors->all() as $pesan)
                            <li>&middot; {{ $pesan }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('register.store') }}" class="mt-7 space-y-5">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-ui.input
                        name="nama"
                        label="Nama Lengkap"
                        required
                        maxlength="100"
                        autofocus
                        autocomplete="name"
                        placeholder="Contoh: Budi Santoso" />

                    <x-ui.input
                        name="username"
                        label="Username"
                        required
                        maxlength="50"
                        autocomplete="username"
                        placeholder="Contoh: budi_santoso" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-ui.input
                        name="email"
                        label="Alamat Email"
                        type="email"
                        required
                        maxlength="150"
                        autocomplete="email"
                        placeholder="Contoh: budi@email.com"
                        hint="Digunakan sebagai identitas akun dan alternatif login." />

                    <x-ui.input
                        name="no_hp"
                        label="Nomor HP / WhatsApp"
                        type="tel"
                        maxlength="20"
                        autocomplete="tel"
                        placeholder="Contoh: 081234567890" />
                </div>

                <x-ui.textarea
                    name="alamat"
                    label="Alamat"
                    rows="3"
                    placeholder="Alamat rumah atau lokasi pengantaran di sekitar Purwokerto" />

                <div class="pt-4 border-t border-faint-border grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-ui.input
                        name="password"
                        label="Kata Sandi"
                        type="password"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        placeholder="Minimal 8 karakter (huruf & angka)" />

                    <x-ui.input
                        name="password_confirmation"
                        label="Ulangi Kata Sandi"
                        type="password"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        placeholder="Ketik ulang kata sandi" />
                </div>

                <div class="pt-3">
                    <x-ui.button type="submit" variant="primary" size="lg" class="w-full">
                        <span>Buat Akun Pelanggan</span>
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                    </x-ui.button>
                </div>
            </form>

            <div class="mt-8 pt-6 border-t border-faint-border flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <p class="text-[14px] tracking-body text-muted-gray">
                    Sudah punya akun Pigura Matahari?
                </p>
                <a href="{{ route('login') }}" class="surface-pill px-5 py-2 text-[14px] font-medium tracking-body text-ink-black hover:bg-canvas-mist text-center transition">
                    Masuk ke Akun
                </a>
            </div>
        </section>
    </main>

    <footer class="py-6 text-center text-[12px] tracking-body-sm text-muted-gray">
        &copy; {{ date('Y') }} Pigura Matahari Purwokerto
    </footer>

    <script>
        document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const input = document.getElementById(btn.dataset.togglePassword);
                if (!input) return;
                const showing = input.type === 'text';
                input.type = showing ? 'password' : 'text';
                btn.setAttribute('aria-pressed', showing ? 'false' : 'true');
                btn.setAttribute('aria-label', showing ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi');
                btn.querySelector('[data-eye-open]')?.classList.toggle('hidden', !showing);
                btn.querySelector('[data-eye-closed]')?.classList.toggle('hidden', showing);
            });
        });
    </script>
</body>
</html>
