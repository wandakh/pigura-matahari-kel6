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
        ? 'bg-ink-black text-pure-white rounded-[28px] shadow-card p-6'
        : 'surface-card p-6';
@endphp

<div {{ $attributes->merge(['class' => $surface]) }}>
    <div class="flex items-center justify-between gap-2">
        <p class="text-[12px] tracking-body-sm {{ $isDark ? 'text-pure-white/60' : 'text-muted-gray' }}">
            {{ $label }}
        </p>
        @if ($highlight)
            <span class="w-2 h-2 rounded-full bg-shop-violet shrink-0"></span>
        @endif
    </div>

    <p class="mt-3 text-[26px] sm:text-[30px] font-medium tracking-display leading-[1.1] tabular-nums {{ $isDark ? 'text-pure-white' : 'text-ink-black' }}">
        {{ $value }}
    </p>

    @if ($meta)
        <p class="mt-2 text-[12px] tracking-body-sm {{ $isDark ? 'text-pure-white/55' : 'text-muted-gray' }}">
            {{ $meta }}
        </p>
    @endif
</div>
