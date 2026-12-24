<div {{ $attributes->merge(['class' => 'surface-card overflow-hidden']) }}>
    @isset($toolbar)
        <div class="px-6 py-4 border-b border-faint-border flex flex-wrap items-center justify-between gap-3">
            {{ $toolbar }}
        </div>
    @endisset

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            @isset($head)
                <thead>
                    <tr class="bg-canvas-mist/60 text-[12px] font-medium tracking-body-sm text-muted-gray border-b border-faint-border">
                        {{ $head }}
                    </tr>
                </thead>
            @endisset
            <tbody class="divide-y divide-faint-border text-[14px] tracking-body text-ink-black">
                {{ $slot }}
            </tbody>
        </table>
    </div>

    @isset($footer)
        <div class="px-6 py-4 border-t border-faint-border">
            {{ $footer }}
        </div>
    @endisset
</div>
