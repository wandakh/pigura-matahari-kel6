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
                <span class="inline-flex items-center gap-2 surface-pill px-4 py-1.5 text-[12px] tracking-body-sm text-muted-gray">
                    <span class="w-1.5 h-1.5 rounded-full bg-shop-violet"></span>
                    <span>{{ $eyebrow }}</span>
                </span>
            @endif

            <h1 class="{{ $eyebrow ? 'mt-4' : '' }} text-[32px] sm:text-[40px] font-medium tracking-[-0.05em] leading-[1.08] text-ink-black">
                {{ rtrim($title, '.') }}<span class="text-shop-violet">.</span>
            </h1>

            @if ($subtitle)
                <p class="mt-3 text-[16px] tracking-body-lg text-muted-gray max-w-[580px] leading-[1.45]">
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
