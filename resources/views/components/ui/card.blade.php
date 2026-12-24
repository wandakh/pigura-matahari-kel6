@props([
    'variant' => 'light', // light | dark
    'padding' => 'md',    // none | sm | md | lg
])

@php
    $surface = $variant === 'dark'
        ? 'bg-ink-black surface-dark-brand text-pure-white rounded-[28px]'
        : 'surface-card';

    $pad = match ($padding) {
        'none' => '',
        'sm'   => 'p-4 sm:p-5',
        'lg'   => 'p-8 sm:p-10',
        default => 'p-6 sm:p-8',
    };

    $divider = $variant === 'dark' ? 'border-pure-white/12' : 'border-faint-border';
@endphp

<div {{ $attributes->merge(['class' => trim("{$surface} {$pad}")]) }}>
    @isset($header)
        <div class="pb-5 mb-6 border-b {{ $divider }}">
            {{ $header }}
        </div>
    @endisset

    {{ $slot }}

    @isset($footer)
        <div class="pt-5 mt-6 border-t {{ $divider }}">
            {{ $footer }}
        </div>
    @endisset
</div>
