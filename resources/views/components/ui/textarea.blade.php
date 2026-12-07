@props([
    'name',
    'label' => null,
    'value' => null,
    'rows' => 3,
    'hint' => null,
    'required' => false,
    'id' => null,
])

@php
    $textareaId = $id ?? str_replace(['[', ']'], ['_', ''], $name);
    $errorKey = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $resolvedValue = old($errorKey, $value);
@endphp

<div>
    @if ($label)
        <label for="{{ $textareaId }}" class="block text-[13px] font-medium tracking-body text-ink-black mb-2 pl-2">
            <span>{{ $label }}</span>
            @if (! $required)
                <span class="text-muted-gray font-normal">(opsional)</span>
            @endif
        </label>
    @endif

    <textarea id="{{ $textareaId }}"
              name="{{ $name }}"
              rows="{{ $rows }}"
              @if ($required) required @endif
              {{ $attributes->merge(['class' => 'w-full rounded-[20px] bg-pure-white border border-ink-black/12 px-5 py-3.5 text-[15px] tracking-body text-ink-black placeholder:text-muted-gray focus:border-ink-black focus:outline-none resize-y transition-colors']) }}>{{ $resolvedValue }}</textarea>

    @if ($hint)
        <p class="mt-1.5 pl-2 text-[12px] tracking-body-sm text-muted-gray">{{ $hint }}</p>
    @endif

    @error($errorKey)
        <p class="mt-1.5 pl-2 text-[12px] tracking-body-sm text-slate-ink">{{ $message }}</p>
    @enderror
</div>
