{{--
    KPI tile (DESIGN.md §9). Pass value=null for metrics that are not implemented yet:
    they show "غير متاح بعد" instead of a fake or misleading zero.
--}}
@props(['label', 'icon', 'value' => null, 'unit' => null, 'hint' => null])

<div {{ $attributes->class('min-w-0 rounded-card border border-line bg-surface p-5') }}>
    <div class="flex items-start justify-between gap-3">
        <p class="text-body font-bold text-muted">{{ $label }}</p>
        <span class="flex size-9 items-center justify-center rounded-control bg-secondary/10 text-secondary">
            <x-icon :name="$icon" class="size-5" />
        </span>
    </div>

    @if ($value === null)
        <p class="mt-3 text-section font-bold text-muted">{{ __('ui.not_available_yet') }}</p>
    @else
        <p class="mt-3 text-kpi font-bold text-heading">
            <span class="tabular-nums-ltr">{{ $value }}</span>
            @if ($unit)<span class="text-body font-bold text-muted">{{ $unit }}</span>@endif
        </p>
    @endif

    @if ($hint)
        <p class="mt-1 text-helper text-muted">{{ $hint }}</p>
    @endif
</div>
