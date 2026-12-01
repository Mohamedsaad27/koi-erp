{{-- Helper text and inline Arabic validation error for a field. --}}
@props(['name', 'id', 'hint' => null])

@if ($hint)
    <p id="{{ $id }}-hint" class="mt-1.5 text-helper text-muted">{{ $hint }}</p>
@endif

@error($name)
    <p id="{{ $id }}-error" class="mt-1.5 flex items-center gap-1.5 text-helper text-danger">
        <x-icon name="alert" class="size-4" />
        {{ $message }}
    </p>
@enderror
