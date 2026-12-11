@props([
    'variant' => 'primary', // primary | dark | secondary | ghost | danger
    'size' => 'md',         // sm | md | lg
    'href' => null,
    'type' => 'button',
])

@php
    $variantClass = match ($variant) {
        'dark'      => 'rounded-full bg-ink-black hover:bg-slate-ink text-pure-white',
        'secondary' => 'surface-pill text-ink-black hover:bg-canvas-mist',
        'ghost'     => 'rounded-full bg-canvas-mist hover:bg-faint-border text-ink-black',
        'danger'    => 'rounded-full bg-pure-white border border-ink-black/25 text-ink-black hover:bg-ink-black hover:text-pure-white',
        default     => 'btn-violet',
    };

    $sizeClass = match ($size) {
        'sm'    => 'px-4 py-2 text-[13px] tracking-body-sm',
        'lg'    => 'px-7 py-3.5 text-[16px] tracking-body-lg',
        default => 'px-5 py-2.5 text-[14px] tracking-body',
    };

    $classes = "inline-flex items-center justify-center gap-2 font-medium transition active:scale-[0.985] cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-shop-violet disabled:opacity-50 disabled:cursor-not-allowed {$variantClass} {$sizeClass}";
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
