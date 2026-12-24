@props([
    'title',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'surface-card p-10 sm:p-14 text-center']) }}>
    <div class="w-12 h-12 rounded-[20px] bg-canvas-mist mx-auto flex items-center justify-center text-ink-black">
        @isset($icon)
            {{ $icon }}
        @else
            <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="4" width="16" height="16" rx="4"/><path d="M9 12h6"/></svg>
        @endisset
    </div>

    <h3 class="mt-4 text-[18px] font-medium tracking-display text-ink-black">
        {{ $title }}
    </h3>

    @if ($description)
        <p class="mt-2 text-[14px] tracking-body text-muted-gray max-w-[460px] mx-auto leading-[1.5]">
            {{ $description }}
        </p>
    @endif

    @isset($action)
        <div class="mt-6 flex flex-wrap items-center justify-center gap-2.5">
            {{ $action }}
        </div>
    @endisset
</div>
