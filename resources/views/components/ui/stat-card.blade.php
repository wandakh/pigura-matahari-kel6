@props([
    'label',
    'value',
    'meta' => null,
    'variant' => 'light', // light | dark
    'highlight' => false,
])

@php
    $isDark = $variant === 'dark';
    $surface = $isDark
        ? 'bg-ink-black surface-dark-brand pm-hover-dark text-pure-white rounded-[24px] p-5'
        : 'surface-card pm-hover-card rounded-[24px] p-5';
@endphp

<div {{ $attributes->merge(['class' => $surface]) }}>
    <div class="flex items-center justify-between gap-2">
        <p class="text-[12px] font-medium tracking-body-sm {{ $isDark ? 'text-pure-white/70' : 'text-muted-gray' }}">
            {{ $label }}
        </p>
        @if ($highlight)
            <span class="w-2 h-2 rounded-full bg-shop-violet pm-pulse-dot shrink-0"></span>
        @endif
    </div>

    <p data-countup class="mt-2.5 text-[20px] sm:text-[22px] font-semibold tracking-body-lg leading-[1.2] tabular-nums {{ $isDark ? 'text-pure-white' : 'text-ink-black' }}">
        {{ $value }}
    </p>

    @if ($meta)
        <p class="mt-1.5 text-[12px] tracking-body-sm leading-[1.4] {{ $isDark ? 'text-pure-white/60' : 'text-muted-gray' }}">
            {{ $meta }}
        </p>
    @endif
</div>
