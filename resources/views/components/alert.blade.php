@props(['tone' => 'info'])

@php
    [$icon, $classes, $role] = match ($tone) {
        'success' => ['check-circle', 'border-success/30 bg-success-tint text-success', 'status'],
        'warning' => ['alert', 'border-warning/30 bg-warning-tint text-warning', 'status'],
        'danger' => ['alert', 'border-danger/30 bg-danger-tint text-danger', 'alert'],
        default => ['info', 'border-info/30 bg-info-tint text-info', 'status'],
    };
@endphp

<div role="{{ $role }}" {{ $attributes->class(['flex items-start gap-3 rounded-control border px-4 py-3 text-body', $classes]) }}>
    <x-icon :name="$icon" class="mt-0.5 size-5" />
    <div class="min-w-0">{{ $slot }}</div>
</div>
