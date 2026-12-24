@php
    $pesanSukses = session('sukses') ?? session('success');
    $pesanPeringatan = session('peringatan');
    $pesanError = session('error');
    $daftarErrorValidasi = $errors->any() ? $errors->all() : [];
    $adaNotifikasi = $pesanSukses || $pesanPeringatan || $pesanError || count($daftarErrorValidasi) > 0;
@endphp

@if ($adaNotifikasi)
    <div id="toast-stack"
         aria-live="polite"
         aria-atomic="false"
         class="fixed top-16 lg:top-5 right-4 sm:right-5 z-[60] w-[calc(100vw-2rem)] max-w-[380px] flex flex-col gap-3 pointer-events-none print:hidden">

        @if ($pesanSukses)
            <div role="status"
                 data-toast
                 data-auto-dismiss="4500"
                 class="toast-item pointer-events-auto overflow-hidden rounded-[20px] bg-pure-white/95 backdrop-blur-md border border-faint-border shadow-float text-ink-black">
                <div class="p-4 flex items-start gap-3">
                    <span class="w-8 h-8 rounded-full bg-signal-success/12 text-signal-success flex items-center justify-center shrink-0 mt-0.5" aria-hidden="true">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-[13px] font-semibold tracking-body text-ink-black">Berhasil</p>
                        <p class="mt-0.5 text-[13px] tracking-body text-ash-veil leading-[1.45] break-words">
                            {{ $pesanSukses }}
                        </p>
                    </div>
                    <button type="button"
                            data-toast-close
                            aria-label="Tutup notifikasi"
                            class="w-7 h-7 rounded-full text-muted-gray hover:text-ink-black hover:bg-canvas-mist flex items-center justify-center shrink-0 transition-colors cursor-pointer">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg>
                    </button>
                </div>
                <div class="h-[3px] w-full bg-faint-border/70">
                    <div data-toast-progress class="toast-progress-bar h-full w-full origin-left bg-signal-success"></div>
                </div>
            </div>
        @endif

        @if ($pesanPeringatan)
            <div role="status"
                 data-toast
                 data-auto-dismiss="5500"
                 class="toast-item pointer-events-auto overflow-hidden rounded-[20px] bg-pure-white/95 backdrop-blur-md border border-signal-warning/25 shadow-float text-ink-black">
                <div class="p-4 flex items-start gap-3">
                    <span class="w-8 h-8 rounded-full bg-signal-warning/12 text-signal-warning flex items-center justify-center shrink-0 mt-0.5" aria-hidden="true">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4"/><path d="M12 17h.01"/><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-[13px] font-semibold tracking-body text-ink-black">Perhatian</p>
                        <p class="mt-0.5 text-[13px] tracking-body text-ash-veil leading-[1.45] break-words">
                            {{ $pesanPeringatan }}
                        </p>
                    </div>
                    <button type="button"
                            data-toast-close
                            aria-label="Tutup peringatan"
                            class="w-7 h-7 rounded-full text-muted-gray hover:text-ink-black hover:bg-canvas-mist flex items-center justify-center shrink-0 transition-colors cursor-pointer">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg>
                    </button>
                </div>
                <div class="h-[3px] w-full bg-faint-border/70">
                    <div data-toast-progress class="toast-progress-bar h-full w-full origin-left bg-signal-warning"></div>
                </div>
            </div>
        @endif

        @if ($pesanError)
            <div role="alert"
                 data-toast
                 data-auto-dismiss="6500"
                 class="toast-item pointer-events-auto overflow-hidden rounded-[20px] bg-ink-black/95 backdrop-blur-md border border-pure-white/10 shadow-float text-pure-white">
                <div class="p-4 flex items-start gap-3">
                    <span class="w-8 h-8 rounded-full bg-signal-danger/20 text-signal-danger flex items-center justify-center shrink-0 mt-0.5" aria-hidden="true">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-[13px] font-semibold tracking-body text-pure-white">Terjadi Kesalahan</p>
                        <p class="mt-0.5 text-[13px] tracking-body text-pure-white/80 leading-[1.45] break-words">
                            {{ $pesanError }}
                        </p>
                    </div>
                    <button type="button"
                            data-toast-close
                            aria-label="Tutup pesan kesalahan"
                            class="w-7 h-7 rounded-full text-pure-white/60 hover:text-pure-white hover:bg-pure-white/10 flex items-center justify-center shrink-0 transition-colors cursor-pointer">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg>
                    </button>
                </div>
                <div class="h-[3px] w-full bg-pure-white/10">
                    <div data-toast-progress class="toast-progress-bar h-full w-full origin-left bg-signal-danger"></div>
                </div>
            </div>
        @endif

        @if (count($daftarErrorValidasi) > 0)
            <div role="alert"
                 data-toast
                 data-auto-dismiss="7000"
                 class="toast-item pointer-events-auto overflow-hidden rounded-[20px] bg-ink-black/95 backdrop-blur-md border border-pure-white/10 shadow-float text-pure-white">
                <div class="p-4 flex items-start gap-3">
                    <span class="w-8 h-8 rounded-full bg-signal-danger/20 text-signal-danger flex items-center justify-center shrink-0 mt-0.5" aria-hidden="true">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-[13px] font-semibold tracking-body text-pure-white">Perlu Perhatian</p>
                        @if (count($daftarErrorValidasi) === 1)
                            <p class="mt-0.5 text-[13px] tracking-body text-pure-white/80 leading-[1.45] break-words">
                                {{ $daftarErrorValidasi[0] }}
                            </p>
                        @else
                            <ul class="mt-1 text-[13px] tracking-body text-pure-white/80 space-y-1 list-disc list-inside leading-[1.4] break-words">
                                @foreach ($daftarErrorValidasi as $pesanValidasi)
                                    <li>{{ $pesanValidasi }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                    <button type="button"
                            data-toast-close
                            aria-label="Tutup pesan kesalahan"
                            class="w-7 h-7 rounded-full text-pure-white/60 hover:text-pure-white hover:bg-pure-white/10 flex items-center justify-center shrink-0 transition-colors cursor-pointer">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg>
                    </button>
                </div>
                <div class="h-[3px] w-full bg-pure-white/10">
                    <div data-toast-progress class="toast-progress-bar h-full w-full origin-left bg-signal-danger"></div>
                </div>
            </div>
        @endif
    </div>
@endif
