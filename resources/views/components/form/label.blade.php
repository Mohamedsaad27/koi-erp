@props(['for', 'required' => false])

<label for="{{ $for }}" {{ $attributes->class('mb-1.5 block text-body font-bold text-ink') }}>
    {{ $slot }}
    @if ($required)
        <span class="text-danger" aria-hidden="true">*</span>
    @endif
</label>
