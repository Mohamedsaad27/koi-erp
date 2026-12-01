{{--
    Text-like input with label above, helper text and inline error (DESIGN.md §7.3).
    Old input is restored after validation; password values never are.
--}}
@props(['name', 'label', 'type' => 'text', 'value' => null, 'ltr' => false, 'hint' => null, 'required' => false])

@php
    $id = $attributes->get('id', $name);
    $hasError = $errors->has($name);
    $describedBy = trim(($hint ? $id.'-hint ' : '').($hasError ? $id.'-error' : ''));
@endphp

<div class="min-w-0">
    <x-form.label :for="$id" :required="$required">{{ $label }}</x-form.label>

    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        @if ($ltr) dir="ltr" @endif
        @if ($required) required @endif
        @if ($hasError) aria-invalid="true" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->except('id')->class('form-control') }}
    >

    <x-form.message :name="$name" :id="$id" :hint="$hint" />
</div>
