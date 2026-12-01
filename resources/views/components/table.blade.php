{{--
    Table shell (DESIGN.md §8): one full-width card with optional toolbar,
    header row, rows and footer (pagination). Wide tables scroll inside the card.
    Pass an "empty" slot to show an empty state instead of the table body.
--}}
@props(['isEmpty' => false])

<div {{ $attributes->class('relative min-w-0 overflow-hidden rounded-card border border-line bg-surface shadow-card') }}>
    @isset($toolbar)
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-4 py-3 sm:px-6">
            {{ $toolbar }}
        </div>
    @endisset

    @if ($isEmpty && isset($empty))
        <div class="px-6 py-14 text-center">{{ $empty }}</div>
    @else
        {{-- relative: keeps absolutely positioned content (e.g. sr-only headers) inside the scroll container. --}}
        <div class="relative overflow-x-auto">
            <table class="min-w-full text-body">
                <thead class="bg-canvas">
                    {{ $head }}
                </thead>
                <tbody class="divide-y divide-line">
                    {{ $slot }}
                </tbody>
            </table>
        </div>
    @endif

    {{ $footer ?? '' }}
</div>
