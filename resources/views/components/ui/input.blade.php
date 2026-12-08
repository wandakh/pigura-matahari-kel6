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
    $hasError = $errors->has($errorKey);
    $isPassword = $type === 'password';
    $isSensitive = in_array($type, ['password', 'file'], true);
    $resolvedValue = $isSensitive ? null : old($errorKey, $value);
    $isFile = $type === 'file';
    $borderTone = $hasError ? 'border-ink-black ring-1 ring-ink-black/15' : 'border-ink-black/12 focus:border-ink-black';
    $fieldClass = $isFile
        ? "w-full rounded-[20px] bg-pure-white border {$borderTone} px-4 py-2.5 text-[14px] tracking-body text-ink-black file:mr-3 file:rounded-full file:border-0 file:bg-canvas-mist file:px-4 file:py-1.5 file:text-[13px] file:font-medium file:text-ink-black hover:file:bg-faint-border focus:outline-none focus-visible:ring-2 focus-visible:ring-ink-black/15 transition-colors"
        : ($isPassword
            ? "w-full rounded-full bg-pure-white border {$borderTone} pl-5 pr-12 py-3 text-[15px] tracking-body text-ink-black placeholder:text-muted-gray focus:outline-none focus-visible:ring-2 focus-visible:ring-ink-black/15 disabled:bg-canvas-mist disabled:text-muted-gray disabled:cursor-not-allowed transition-colors"
            : "w-full rounded-full bg-pure-white border {$borderTone} px-5 py-3 text-[15px] tracking-body text-ink-black placeholder:text-muted-gray focus:outline-none focus-visible:ring-2 focus-visible:ring-ink-black/15 disabled:bg-canvas-mist disabled:text-muted-gray disabled:cursor-not-allowed transition-colors");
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

    @if ($isPassword)
        <div class="relative">
            <input id="{{ $inputId }}"
                   name="{{ $name }}"
                   type="password"
                   @if ($required) required @endif
                   @if ($hasError) aria-invalid="true" @endif
                   {{ $attributes->merge(['class' => $fieldClass]) }}>
            <button type="button"
                    data-toggle-password="{{ $inputId }}"
                    aria-label="Tampilkan kata sandi"
                    aria-pressed="false"
                    class="absolute right-1.5 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full flex items-center justify-center text-muted-gray hover:text-ink-black hover:bg-canvas-mist focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-shop-violet transition-colors cursor-pointer">
                <svg data-eye-open class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 12s3.5-6.5 9.5-6.5S21.5 12 21.5 12s-3.5 6.5-9.5 6.5S2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.75"/></svg>
                <svg data-eye-closed class="w-4 h-4 hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3l18 18"/><path d="M10.58 10.58A2.75 2.75 0 0 0 13.42 13.42"/><path d="M9.88 5.09A9.77 9.77 0 0 1 12 4.88c6 0 9.5 7.12 9.5 7.12a16.4 16.4 0 0 1-3.16 4.19"/><path d="M6.61 6.61A16.5 16.5 0 0 0 2.5 12s3.5 7.12 9.5 7.12a9.6 9.6 0 0 0 4.39-1.03"/></svg>
            </button>
        </div>
    @else
        <input id="{{ $inputId }}"
               name="{{ $name }}"
               type="{{ $type }}"
               @if (! $isSensitive) value="{{ $resolvedValue }}" @endif
               @if ($required) required @endif
               @if ($hasError) aria-invalid="true" @endif
               {{ $attributes->merge(['class' => $fieldClass]) }}>
    @endif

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
