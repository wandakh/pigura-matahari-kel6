@props([
    'variant' => 'neutral', // neutral | dark | accent | outline
])

@php
    $variantClass = match ($variant) {
        'dark'    => 'bg-ink-black text-pure-white',
        'accent'  => 'bg-violet-wash/35 text-ink-black',
        'outline' => 'surface-pill text-slate-ink',
        default   => 'bg-canvas-mist text-slate-ink',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-[12px] font-medium tracking-body-sm {$variantClass}"]) }}>
    @if ($variant === 'accent')
        <span class="w-1.5 h-1.5 rounded-full bg-shop-violet shrink-0"></span>
    @endif
    {{ $slot }}
</span>
