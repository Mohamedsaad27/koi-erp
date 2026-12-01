{{--
    Multi-line text with label above, helper text and inline error (DESIGN.md §7.3).
    Spans the full form row by default.
--}}
@props(['name', 'label', 'value' => null, 'hint' => null, 'required' => false, 'rows' => 4])

@php
    $id = $attributes->get('id', $name);
    $hasError = $errors->has($name);
    $describedBy = trim(($hint ? $id.'-hint ' : '').($hasError ? $id.'-error' : ''));
@endphp

<div class="min-w-0 @3xl:col-span-2">
    <x-form.label :for="$id" :required="$required">{{ $label }}</x-form.label>

    <textarea
        id="{{ $id }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @if ($required) required @endif
        @if ($hasError) aria-invalid="true" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->except('id')->class('form-control min-h-[104px] py-3') }}
    >{{ old($name, $value) }}</textarea>

    <x-form.message :name="$name" :id="$id" :hint="$hint" />
</div>
