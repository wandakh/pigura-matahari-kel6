@props([
    'name',
    'label' => null,
    'hint' => null,
    'required' => false,
    'id' => null,
])

@php
    $selectId = $id ?? str_replace(['[', ']'], ['_', ''], $name);
    $errorKey = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
@endphp

<div>
    @if ($label)
        <label for="{{ $selectId }}" class="block text-[13px] font-medium tracking-body text-ink-black mb-2 pl-2">
            <span>{{ $label }}</span>
            @if (! $required)
                <span class="text-muted-gray font-normal">(opsional)</span>
            @endif
        </label>
    @endif

    <div class="relative">
        <select id="{{ $selectId }}"
                name="{{ $name }}"
                @if ($required) required @endif
                {{ $attributes->merge(['class' => 'w-full appearance-none rounded-full bg-pure-white border border-ink-black/12 pl-5 pr-11 py-3 text-[15px] tracking-body text-ink-black focus:border-ink-black focus:outline-none disabled:bg-canvas-mist disabled:text-muted-gray cursor-pointer transition-colors']) }}>
            {{ $slot }}
        </select>
        <svg class="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 w-4 h-4 text-muted-gray" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
    </div>

    @if ($hint)
        <p class="mt-1.5 pl-2 text-[12px] tracking-body-sm text-muted-gray">{{ $hint }}</p>
    @endif

    @error($errorKey)
        <p class="mt-1.5 pl-2 text-[12px] tracking-body-sm text-slate-ink">{{ $message }}</p>
    @enderror
</div>
