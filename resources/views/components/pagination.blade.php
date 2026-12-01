{{--
    Arabic pagination footer (DESIGN.md §8): total and range, previous/next.
    Only rendered controls are active ones; no fake buttons.
--}}
@props(['paginator'])

@if ($paginator->total() > 0)
    <nav aria-label="{{ __('ui.pagination.label') }}"
         {{ $attributes->class('flex flex-wrap items-center justify-between gap-3 border-t border-line px-4 py-3 text-helper text-muted sm:px-6') }}>
        <p>
            {{ __('ui.pagination.range', [
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
                'total' => $paginator->total(),
            ]) }}
        </p>

        @if ($paginator->hasPages())
            <div class="flex items-center gap-2">
                @if ($paginator->onFirstPage())
                    <span class="inline-flex min-h-9 items-center gap-1 rounded-control border border-line px-3 text-muted/60" aria-disabled="true">
                        <x-icon name="chevron-previous" class="size-4" />{{ __('ui.pagination.previous') }}
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev"
                       class="inline-flex min-h-9 items-center gap-1 rounded-control border border-input bg-surface px-3 font-bold text-ink hover:bg-canvas">
                        <x-icon name="chevron-previous" class="size-4" />{{ __('ui.pagination.previous') }}
                    </a>
                @endif

                <span class="px-1">{{ __('ui.pagination.page', ['current' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}</span>

                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next"
                       class="inline-flex min-h-9 items-center gap-1 rounded-control border border-input bg-surface px-3 font-bold text-ink hover:bg-canvas">
                        {{ __('ui.pagination.next') }}<x-icon name="chevron-next" class="size-4" />
                    </a>
                @else
                    <span class="inline-flex min-h-9 items-center gap-1 rounded-control border border-line px-3 text-muted/60" aria-disabled="true">
                        {{ __('ui.pagination.next') }}<x-icon name="chevron-next" class="size-4" />
                    </span>
                @endif
            </div>
        @endif
    </nav>
@endif
