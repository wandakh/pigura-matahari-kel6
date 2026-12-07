@props([
    'name',
    'label' => null,
    'type' => 'text',
    'value' => null,
    'hint' => null,
    'required' => false,
    'id' => null,
])

@php
    $inputId = $id ?? str_replace(['[', ']'], ['_', ''], $name);
    $errorKey = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $isSensitive = in_array($type, ['password', 'file'], true);
    $resolvedValue = $isSensitive ? null : old($errorKey, $value);
    $isFile = $type === 'file';
    $fieldClass = $isFile
        ? 'w-full rounded-[20px] bg-pure-white border border-ink-black/12 px-4 py-2.5 text-[14px] tracking-body text-ink-black file:mr-3 file:rounded-full file:border-0 file:bg-canvas-mist file:px-4 file:py-1.5 file:text-[13px] file:font-medium file:text-ink-black hover:file:bg-faint-border focus:border-ink-black focus:outline-none transition-colors'
        : 'w-full rounded-full bg-pure-white border border-ink-black/12 px-5 py-3 text-[15px] tracking-body text-ink-black placeholder:text-muted-gray focus:border-ink-black focus:outline-none disabled:bg-canvas-mist disabled:text-muted-gray disabled:cursor-not-allowed transition-colors';
@endphp

<div>
    @if ($label)
        <label for="{{ $inputId }}" class="block text-[13px] font-medium tracking-body text-ink-black mb-2 pl-2">
            <span>{{ $label }}</span>
            @if (! $required && ! $attributes->has('disabled'))
                <span class="text-muted-gray font-normal">(opsional)</span>
            @endif
        </label>
    @endif

    <input id="{{ $inputId }}"
           name="{{ $name }}"
           type="{{ $type }}"
           @if (! $isSensitive) value="{{ $resolvedValue }}" @endif
           @if ($required) required @endif
           {{ $attributes->merge(['class' => $fieldClass]) }}>

    @if ($hint)
        <p class="mt-1.5 pl-2 text-[12px] tracking-body-sm text-muted-gray">{{ $hint }}</p>
    @endif

    @error($errorKey)
        <p class="mt-1.5 pl-2 text-[12px] tracking-body-sm text-slate-ink">{{ $message }}</p>
    @enderror
</div>
