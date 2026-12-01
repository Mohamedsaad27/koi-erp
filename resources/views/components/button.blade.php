{{--
    Button / link button (DESIGN.md §7.3): primary solid green, secondary outlined,
    tertiary text, danger only for destructive actions. Min height 44px.
--}}
@props(['variant' => 'primary', 'href' => null, 'type' => 'submit', 'icon' => null, 'size' => 'md'])

@php
    $classes = [
        'inline-flex items-center justify-center gap-2 rounded-control font-bold whitespace-nowrap transition',
        'disabled:cursor-not-allowed disabled:opacity-60',
        $size === 'sm' ? 'min-h-9 px-3 text-helper' : 'min-h-11 px-5 text-body',
        match ($variant) {
            'secondary' => 'border border-input bg-surface text-ink hover:border-muted hover:bg-canvas',
            'tertiary' => 'text-secondary hover:bg-canvas',
            'danger' => 'bg-danger text-white hover:bg-danger/90',
            default => 'bg-primary text-white hover:bg-primary-hover',
        },
    ];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
        @if ($icon)<x-icon :name="$icon" class="size-[18px]" />@endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>
        @if ($icon)<x-icon :name="$icon" class="size-[18px]" />@endif
        {{ $slot }}
    </button>
@endif
