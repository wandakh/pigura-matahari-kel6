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
    $hasError = $errors->has($errorKey);
    $resolvedValue = old($errorKey, $value);
    $borderTone = $hasError ? 'border-ink-black ring-1 ring-ink-black/15' : 'border-ink-black/12 focus:border-ink-black';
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
              @if ($hasError) aria-invalid="true" @endif
              {{ $attributes->merge(['class' => "w-full rounded-[20px] bg-pure-white border {$borderTone} px-5 py-3.5 text-[15px] tracking-body text-ink-black placeholder:text-muted-gray focus:outline-none focus-visible:ring-2 focus-visible:ring-ink-black/15 resize-y transition-colors"]) }}>{{ $resolvedValue }}</textarea>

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
