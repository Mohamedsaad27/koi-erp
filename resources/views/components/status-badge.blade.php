{{-- Compact status chip (DESIGN.md §8). Status is conveyed by the text label, not colour alone. --}}
@props(['tone' => 'neutral'])

<span {{ $attributes->class([
    'inline-flex items-center gap-1.5 rounded-chip px-2 py-0.5 text-helper font-bold whitespace-nowrap',
    match ($tone) {
        'success' => 'bg-success-tint text-success',
        'warning' => 'bg-warning-tint text-warning',
        'danger' => 'bg-danger-tint text-danger',
        'info' => 'bg-info-tint text-info',
        default => 'bg-neutral-tint text-neutral',
    },
]) }}>
    <span class="size-1.5 rounded-full bg-current" aria-hidden="true"></span>
    {{ $slot }}
</span>
