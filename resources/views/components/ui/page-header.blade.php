@props([
    'title',
    'eyebrow' => null,
    'subtitle' => null,
    'backUrl' => null,
    'backLabel' => 'Kembali',
    'hideBack' => false,
])

@php
    $resolvedBackUrl = $backUrl
        ?? (! $hideBack && \Illuminate\Support\Facades\Route::has('beranda') ? route('beranda') : null);
    $resolvedBackLabel = $backUrl ? $backLabel : 'Kembali ke Beranda';

    $judulBersih = rtrim((string) $title, '.');
    $judulTampil = $judulBersih === mb_strtolower($judulBersih)
        ? \Illuminate\Support\Str::title($judulBersih)
        : $judulBersih;
@endphp

<section {{ $attributes->merge(['class' => 'pt-2 pb-8 md:pt-4 md:pb-10']) }}>
    @if ($resolvedBackUrl)
        <div class="mb-5">
            <a href="{{ $resolvedBackUrl }}"
               class="inline-flex items-center gap-1.5 surface-pill px-4 py-1.5 text-[13px] tracking-body text-ink-black hover:bg-canvas-mist focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-shop-violet transition-colors">
                <svg class="w-4 h-4 text-muted-gray" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                <span>{{ $resolvedBackLabel }}</span>
            </a>
        </div>
    @endif

    <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-6">
        <div class="min-w-0">
            @if ($eyebrow)
                <p class="text-[12px] font-semibold uppercase tracking-[0.06em] text-shop-violet">
                    {{ $eyebrow }}
                </p>
            @endif

            <h1 class="{{ $eyebrow ? 'mt-2' : '' }} text-[30px] sm:text-[38px] font-semibold tracking-display leading-[1.1] text-ink-black">
                {{ $judulTampil }}<span class="text-shop-violet">.</span>
            </h1>

            @if ($subtitle)
                <p class="mt-2.5 text-[15px] sm:text-[16px] tracking-body-lg text-muted-gray max-w-[640px] leading-[1.45]">
                    {{ $subtitle }}
                </p>
            @endif
        </div>

        @isset($actions)
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                {{ $actions }}
            </div>
        @endisset
    </div>
</section>
