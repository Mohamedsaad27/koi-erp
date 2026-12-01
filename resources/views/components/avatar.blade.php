{{-- Circular initials avatar (no real images yet). --}}
@props(['name', 'size' => 'md'])

@php
    $parts = preg_split('/\s+/u', trim($name)) ?: [];
    $initials = mb_substr($parts[0] ?? '', 0, 1).(count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '');
@endphp

<span aria-hidden="true" {{ $attributes->class([
    'inline-flex shrink-0 items-center justify-center rounded-full bg-secondary/15 font-bold text-primary',
    $size === 'sm' ? 'size-9 text-helper' : 'size-10 text-body',
]) }}>{{ $initials }}</span>
