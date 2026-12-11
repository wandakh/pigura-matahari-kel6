<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — Pigura Matahari</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-pm.png') }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="bg-canvas-mist text-ink-black min-h-screen antialiased selection:bg-violet-wash/50 selection:text-ink-black flex flex-col">

    <main class="flex-1 w-full max-w-[1040px] mx-auto px-4 sm:px-6 lg:px-8 py-10 md:py-16 flex items-center">
        <div class="w-full grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-stretch">

            <!-- Left Editorial Gallery Card (Surface Level 3 Dark Card + Micro-Parallax, Desktop) -->
            <section data-parallax-root class="hidden lg:flex lg:col-span-6 pm-hero-banner bg-ink-black text-pure-white p-10 flex-col justify-between">
                <div data-parallax-layer="42" class="pm-hero-orb -top-16 -right-16 w-80 h-80" aria-hidden="true"></div>
                <div class="flex items-center gap-3">
                    <img src="{{ asset('images/logo-pm.png') }}"
                         alt="Logo Pigura Matahari"
                         class="w-11 h-11 rounded-[13px] object-cover shrink-0 ring-1 ring-pure-white/15">
                    <div>
                        <p class="text-[22px] font-medium tracking-display text-pure-white leading-tight">
                            pigura matahari<span class="text-shop-violet">.</span>
                        </p>
                        <p class="mt-0.5 text-[13px] tracking-body text-pure-white/60">
                            Bengkel &amp; Galeri Bingkai Purwokerto
                        </p>
                    </div>
                </div>

                <!-- Minimalist Architectural Frame Showcase (Layered Parallax Depth) -->
                <div class="relative z-10 my-10 flex items-center justify-center">
                    <div class="relative w-full max-w-[300px] aspect-[4/3] rounded-[20px] bg-slate-ink/70 border border-pure-white/10 p-6 flex items-center justify-center">
                        <div data-parallax-layer="20" class="w-[58%] h-[82%]">
                            <div class="pm-float-slow w-full h-full rounded-[6px] bg-[#c89116] p-2.5 shadow-float -rotate-2">
                                <div class="w-full h-full bg-pure-white rounded-[2px] p-3 flex items-center justify-center">
                                    <div class="w-full h-full bg-canvas-mist rounded-[1px]"></div>
                                </div>
                            </div>
                        </div>
                        <div data-parallax-layer="-24" class="w-[46%] h-[68%] -ml-6 mt-8">
                            <div class="pm-float-delayed w-full h-full rounded-[6px] bg-ink-black border border-brand-gold-bright/30 p-2 shadow-float rotate-2">
                                <div class="w-full h-full bg-pure-white rounded-[2px] p-2.5 flex items-center justify-center">
                                    <div class="w-full h-full bg-[#e9ebec] rounded-[1px]"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div>
                    <h2 class="text-[24px] font-medium tracking-display leading-[1.18]">
                        Bingkai standar maupun ukuran custom dalam satu tempat.
                    </h2>
                    <div class="mt-5 flex flex-wrap gap-2">
                        <span class="rounded-full bg-pure-white/10 px-3.5 py-1.5 text-[12px] tracking-body-sm text-pure-white/80">Standar 4R – 12R</span>
                        <span class="rounded-full bg-pure-white/10 px-3.5 py-1.5 text-[12px] tracking-body-sm text-pure-white/80">Ukuran Custom</span>
                        <span class="rounded-full bg-pure-white/10 px-3.5 py-1.5 text-[12px] tracking-body-sm text-pure-white/80">Lacak Pesanan</span>
                    </div>
                </div>
            </section>

            <!-- Right Login Surface Card (28px white card, dual-layer soft shadow, no border) -->
            <section class="lg:col-span-6 flex flex-col justify-center">
                <div class="lg:hidden text-center mb-8">
                    <div class="inline-flex items-center gap-3">
                        <img src="{{ asset('images/logo-pm.png') }}"
                             alt="Logo Pigura Matahari"
                             class="w-10 h-10 rounded-[12px] object-cover shrink-0 shadow-[0_2px_8px_rgba(11,34,75,0.2)]">
                        <p class="text-[28px] font-medium tracking-display text-ink-black">
                            pigura matahari<span class="text-shop-violet">.</span>
                        </p>
                    </div>
                    <p class="mt-2 text-[14px] tracking-body text-muted-gray">
                        Bengkel &amp; Galeri Bingkai Purwokerto
                    </p>
                </div>

                <div class="surface-card p-7 sm:p-10">
                    <div>
                        <p class="text-[12px] font-semibold uppercase tracking-[0.06em] text-shop-violet">
                            Akses Sistem
                        </p>
                        <h1 class="mt-2 text-[26px] font-semibold tracking-display text-ink-black leading-[1.15]">
                            Masuk ke Akun Anda
                        </h1>
                        <p class="mt-2 text-[14px] tracking-body text-muted-gray leading-[1.45]">
                            Gunakan email atau username beserta kata sandi untuk mengakses katalog, pesanan, atau operasional toko.
                        </p>
                    </div>

                    @if ($errors->any())
                        <div role="alert" class="mt-6 rounded-[20px] bg-ink-black text-pure-white px-4 py-3.5 text-[13px] tracking-body leading-[1.45]">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login') }}" class="mt-7 space-y-5">
                        @csrf

                        <div>
                            <label for="username" class="block text-[13px] font-medium tracking-body text-ink-black mb-2 pl-2">
                                Email atau Username
                            </label>
                            <input id="username"
                                   name="username"
                                   type="text"
                                   value="{{ old('username') }}"
                                   maxlength="150"
                                   autocomplete="username"
                                   required
                                   autofocus
                                   placeholder="Masukkan email atau username Anda"
                                   class="w-full rounded-full bg-pure-white border border-ink-black/12 px-5 py-3.5 text-[16px] tracking-body-lg text-ink-black placeholder:text-muted-gray focus:border-ink-black focus:outline-none transition-colors">
                        </div>

                        <div>
                            <label for="password" class="block text-[13px] font-medium tracking-body text-ink-black mb-2 pl-2">
                                Kata Sandi
                            </label>
                            <div class="relative">
                                <input id="password"
                                       name="password"
                                       type="password"
                                       autocomplete="current-password"
                                       required
                                       placeholder="Masukkan kata sandi"
                                       class="w-full rounded-full bg-pure-white border border-ink-black/12 pl-5 pr-14 py-3.5 text-[16px] tracking-body-lg text-ink-black placeholder:text-muted-gray focus:border-ink-black focus:outline-none transition-colors">
                                <button type="button"
                                        data-toggle-password="password"
                                        aria-label="Tampilkan kata sandi"
                                        aria-pressed="false"
                                        class="absolute right-2 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full flex items-center justify-center text-muted-gray hover:text-ink-black hover:bg-canvas-mist focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-shop-violet transition-colors cursor-pointer">
                                    <svg data-eye-open class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 12s3.5-6.5 9.5-6.5S21.5 12 21.5 12s-3.5 6.5-9.5 6.5S2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.75"/></svg>
                                    <svg data-eye-closed class="w-5 h-5 hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3l18 18"/><path d="M10.58 10.58A2.75 2.75 0 0 0 13.42 13.42"/><path d="M9.88 5.09A9.77 9.77 0 0 1 12 4.88c6 0 9.5 7.12 9.5 7.12a16.4 16.4 0 0 1-3.16 4.19"/><path d="M6.61 6.61A16.5 16.5 0 0 0 2.5 12s3.5 7.12 9.5 7.12a9.6 9.6 0 0 0 4.39-1.03"/></svg>
                                </button>
                            </div>
                        </div>

                        <div class="pt-2">
                            <button type="submit" class="w-full btn-violet py-3.5 px-6 text-[16px] font-medium tracking-body-lg inline-flex items-center justify-center gap-2 transition cursor-pointer">
                                <span>Masuk</span>
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                            </button>
                        </div>
                    </form>

                    @if (\Illuminate\Support\Facades\Route::has('register'))
                        <div class="mt-8 pt-6 border-t border-faint-border flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <p class="text-[14px] tracking-body text-muted-gray">
                                Belum punya akun pelanggan?
                            </p>
                            <a href="{{ route('register') }}" class="surface-pill px-5 py-2 text-[14px] font-medium tracking-body text-ink-black hover:bg-canvas-mist text-center transition">
                                Daftar Pelanggan
                            </a>
                        </div>
                    @endif
                </div>
            </section>
        </div>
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

        // Micro-Parallax on Login Gallery Card (Mouse/Trackpad)
        document.querySelectorAll('[data-parallax-root]').forEach((root) => {
            const layers = root.querySelectorAll('[data-parallax-layer]');
            root.addEventListener('pointermove', (e) => {
                if (e.pointerType === 'touch') return;
                const rect = root.getBoundingClientRect();
                const nx = ((e.clientX - rect.left) / rect.width - 0.5) * 2;
                const ny = ((e.clientY - rect.top) / rect.height - 0.5) * 2;
                layers.forEach((layer) => {
                    const depth = Number(layer.dataset.parallaxLayer || 18);
                    layer.style.transform = `translate3d(${(nx * depth).toFixed(1)}px, ${(ny * depth).toFixed(1)}px, 0)`;
                });
            });
            root.addEventListener('pointerleave', () => {
                layers.forEach((layer) => {
                    layer.style.transform = 'translate3d(0, 0, 0)';
                });
            });
        });
    </script>
</body>
</html>
