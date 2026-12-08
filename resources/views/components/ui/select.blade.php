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
    $hasError = $errors->has($errorKey);
    $borderTone = $hasError ? 'border-ink-black ring-1 ring-ink-black/15' : 'border-ink-black/12 focus:border-ink-black';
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
                @if ($hasError) aria-invalid="true" @endif
                {{ $attributes->merge(['class' => "w-full appearance-none rounded-full bg-pure-white border {$borderTone} pl-5 pr-11 py-3 text-[15px] tracking-body text-ink-black focus:outline-none focus-visible:ring-2 focus-visible:ring-ink-black/15 disabled:bg-canvas-mist disabled:text-muted-gray cursor-pointer transition-colors"]) }}>
            {{ $slot }}
        </select>
        <svg class="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 w-4 h-4 text-muted-gray" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
    </div>

    @if ($hint && ! $hasError)
        <p class="mt-1.5 pl-2 text-[12px] tracking-body-sm text-muted-gray">{{ $hint }}</p>
    @endif

    @error($errorKey)
        <p class="mt-1.5 pl-2 text-[12px] font-medium tracking-body-sm text-ink-black flex items-center gap-1.5">
            <span class="w-1.5 h-1.5 rounded-full bg-ink-black shrink-0"></span>
            <span>{{ $message }}</span>
        </p>
    @enderror
</div>
