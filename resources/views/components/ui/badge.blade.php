@props([
    'variant' => 'neutral', // neutral | dark | accent | outline | success | warning | danger
])

@php
    $variantClass = match ($variant) {
        'dark'    => 'bg-ink-black text-pure-white',
        'accent'  => 'bg-shop-violet/10 text-ink-black',
        'success' => 'bg-signal-success/10 text-signal-success',
        'warning' => 'bg-signal-warning/10 text-signal-warning',
        'danger'  => 'bg-signal-danger/10 text-signal-danger',
        'outline' => 'surface-pill text-slate-ink',
        default   => 'bg-canvas-mist text-slate-ink',
    };

    $dotClass = match ($variant) {
        'accent'  => 'bg-shop-violet',
        'success' => 'bg-signal-success',
        'warning' => 'bg-signal-warning',
        'danger'  => 'bg-signal-danger',
        default   => null,
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-[12px] font-medium tracking-body-sm {$variantClass}"]) }}>
    @if ($dotClass)
        <span class="w-1.5 h-1.5 rounded-full {{ $dotClass }} shrink-0"></span>
    @endif
    {{ $slot }}
</span>
