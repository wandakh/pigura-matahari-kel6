<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Pelanggan — Pigura Matahari</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="bg-canvas-mist text-ink-black min-h-screen antialiased selection:bg-violet-wash/50 selection:text-ink-black flex flex-col">

    <main class="flex-1 w-full max-w-[600px] mx-auto px-4 sm:px-6 py-10 md:py-14">
        <div class="text-center mb-8">
            <a href="{{ route('login') }}" class="inline-block text-[32px] sm:text-[38px] font-medium tracking-display text-ink-black">
                pigura matahari<span class="text-shop-violet">.</span>
            </a>
            <p class="mt-2 text-[15px] tracking-body-lg text-muted-gray">
                Buat akun pelanggan untuk menjelajahi katalog dan mengajukan pesanan bingkai secara daring.
            </p>
        </div>

        <section class="surface-card p-7 sm:p-10">
            <div>
                <span class="inline-flex items-center gap-2 rounded-full bg-canvas-mist px-3.5 py-1 text-[12px] tracking-body-sm text-muted-gray">
                    <span class="w-1.5 h-1.5 rounded-full bg-shop-violet"></span>
                    <span>Pendaftaran Akun Pelanggan</span>
                </span>
                <h1 class="mt-4 text-[24px] font-medium tracking-display text-ink-black leading-[1.15]">
                    Lengkapi data diri Anda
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
                    <div>
                        <label for="nama" class="block text-[13px] font-medium tracking-body text-ink-black mb-2 pl-2">
                            Nama Lengkap
                        </label>
                        <input id="nama"
                               name="nama"
                               type="text"
                               maxlength="100"
                               value="{{ old('nama') }}"
                               autocomplete="name"
                               required
                               autofocus
                               placeholder="Contoh: Budi Santoso"
                               class="w-full rounded-full bg-pure-white border border-ink-black/12 px-5 py-3 text-[15px] tracking-body text-ink-black placeholder:text-muted-gray focus:border-ink-black focus:outline-none transition-colors">
                        @error('nama')
                            <p class="mt-1.5 pl-2 text-[12px] tracking-body-sm text-slate-ink">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="username" class="block text-[13px] font-medium tracking-body text-ink-black mb-2 pl-2">
                            Username
                        </label>
                        <input id="username"
                               name="username"
                               type="text"
                               maxlength="50"
                               value="{{ old('username') }}"
                               autocomplete="username"
                               required
                               placeholder="Contoh: budi_santoso"
                               class="w-full rounded-full bg-pure-white border border-ink-black/12 px-5 py-3 text-[15px] tracking-body text-ink-black placeholder:text-muted-gray focus:border-ink-black focus:outline-none transition-colors">
                        @error('username')
                            <p class="mt-1.5 pl-2 text-[12px] tracking-body-sm text-slate-ink">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="no_hp" class="block text-[13px] font-medium tracking-body text-ink-black mb-2 pl-2">
                        Nomor HP / WhatsApp <span class="text-muted-gray font-normal">(opsional)</span>
                    </label>
                    <input id="no_hp"
                           name="no_hp"
                           type="tel"
                           maxlength="20"
                           value="{{ old('no_hp') }}"
                           autocomplete="tel"
                           placeholder="Contoh: 081234567890"
                           class="w-full rounded-full bg-pure-white border border-ink-black/12 px-5 py-3 text-[15px] tracking-body text-ink-black placeholder:text-muted-gray focus:border-ink-black focus:outline-none transition-colors">
                    @error('no_hp')
                        <p class="mt-1.5 pl-2 text-[12px] tracking-body-sm text-slate-ink">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="alamat" class="block text-[13px] font-medium tracking-body text-ink-black mb-2 pl-2">
                        Alamat <span class="text-muted-gray font-normal">(opsional)</span>
                    </label>
                    <textarea id="alamat"
                              name="alamat"
                              rows="3"
                              placeholder="Alamat rumah atau lokasi pengantaran di sekitar Purwokerto"
                              class="w-full rounded-[20px] bg-pure-white border border-ink-black/12 px-5 py-3.5 text-[15px] tracking-body text-ink-black placeholder:text-muted-gray focus:border-ink-black focus:outline-none transition-colors resize-none">{{ old('alamat') }}</textarea>
                    @error('alamat')
                        <p class="mt-1.5 pl-2 text-[12px] tracking-body-sm text-slate-ink">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-2 border-t border-faint-border grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="password" class="block text-[13px] font-medium tracking-body text-ink-black mb-2 pl-2">
                            Kata Sandi
                        </label>
                        <div class="relative">
                            <input id="password"
                                   name="password"
                                   type="password"
                                   minlength="8"
                                   autocomplete="new-password"
                                   required
                                   placeholder="Minimal 8 karakter"
                                   class="w-full rounded-full bg-pure-white border border-ink-black/12 pl-5 pr-12 py-3 text-[15px] tracking-body text-ink-black placeholder:text-muted-gray focus:border-ink-black focus:outline-none transition-colors">
                            <button type="button"
                                    data-toggle-password="password"
                                    aria-label="Tampilkan atau sembunyikan kata sandi"
                                    class="absolute right-1.5 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full flex items-center justify-center text-muted-gray hover:text-ink-black hover:bg-canvas-mist transition-colors cursor-pointer">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 12s3.5-6.5 9.5-6.5S21.5 12 21.5 12s-3.5 6.5-9.5 6.5S2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.75"/></svg>
                            </button>
                        </div>
                        @error('password')
                            <p class="mt-1.5 pl-2 text-[12px] tracking-body-sm text-slate-ink">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-[13px] font-medium tracking-body text-ink-black mb-2 pl-2">
                            Ulangi Kata Sandi
                        </label>
                        <div class="relative">
                            <input id="password_confirmation"
                                   name="password_confirmation"
                                   type="password"
                                   minlength="8"
                                   autocomplete="new-password"
                                   required
                                   placeholder="Ketik ulang kata sandi"
                                   class="w-full rounded-full bg-pure-white border border-ink-black/12 pl-5 pr-12 py-3 text-[15px] tracking-body text-ink-black placeholder:text-muted-gray focus:border-ink-black focus:outline-none transition-colors">
                            <button type="button"
                                    data-toggle-password="password_confirmation"
                                    aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi"
                                    class="absolute right-1.5 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full flex items-center justify-center text-muted-gray hover:text-ink-black hover:bg-canvas-mist transition-colors cursor-pointer">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 12s3.5-6.5 9.5-6.5S21.5 12 21.5 12s-3.5 6.5-9.5 6.5S2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.75"/></svg>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="pt-3">
                    <button type="submit" class="w-full btn-violet py-3.5 px-6 text-[16px] font-medium tracking-body-lg inline-flex items-center justify-center gap-2 transition cursor-pointer">
                        <span>Buat Akun Pelanggan</span>
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                    </button>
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
                input.type = input.type === 'password' ? 'text' : 'password';
            });
        });
    </script>
</body>
</html>
