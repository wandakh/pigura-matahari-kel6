@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <p class="text-[12px] tracking-body-sm text-muted-gray">
            Menampilkan
            <span class="text-ink-black font-medium">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</span>
            dari
            <span class="text-ink-black font-medium">{{ $paginator->total() }}</span>
            data
        </p>

        <div class="inline-flex items-center gap-1.5 flex-wrap">
            {{-- Previous Page Link --}}
            @if ($paginator->onFirstPage())
                <span aria-disabled="true"
                      aria-label="Halaman sebelumnya"
                      class="w-9 h-9 rounded-full bg-canvas-mist text-cool-stone inline-flex items-center justify-center cursor-not-allowed">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}"
                   rel="prev"
                   aria-label="Halaman sebelumnya"
                   class="w-9 h-9 rounded-full surface-pill text-ink-black hover:bg-canvas-mist inline-flex items-center justify-center transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-shop-violet">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                </a>
            @endif

            {{-- Pagination Elements --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span aria-disabled="true" class="px-2 text-[12px] tracking-body-sm text-muted-gray">
                        {{ $element }}
                    </span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page"
                                  class="min-w-9 h-9 px-3 rounded-full bg-ink-black text-pure-white text-[13px] font-medium tracking-body-sm inline-flex items-center justify-center shadow-pill">
                                {{ $page }}
                            </span>
                        @else
                            <a href="{{ $url }}"
                               aria-label="Halaman {{ $page }}"
                               class="min-w-9 h-9 px-3 rounded-full surface-pill text-ink-black hover:bg-canvas-mist text-[13px] tracking-body-sm inline-flex items-center justify-center transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-shop-violet">
                                {{ $page }}
                            </a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Next Page Link --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}"
                   rel="next"
                   aria-label="Halaman berikutnya"
                   class="w-9 h-9 rounded-full surface-pill text-ink-black hover:bg-canvas-mist inline-flex items-center justify-center transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-shop-violet">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m9 6 6 6-6 6"/></svg>
                </a>
            @else
                <span aria-disabled="true"
                      aria-label="Halaman berikutnya"
                      class="w-9 h-9 rounded-full bg-canvas-mist text-cool-stone inline-flex items-center justify-center cursor-not-allowed">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m9 6 6 6-6 6"/></svg>
                </span>
            @endif
        </div>
    </nav>
@endif
