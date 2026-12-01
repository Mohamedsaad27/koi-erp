{{--
    Select with label and inline error. options: [value => label].
--}}
@props(['name', 'label', 'options' => [], 'selected' => null, 'hint' => null, 'required' => false])

@php
    $id = $attributes->get('id', $name);
    $hasError = $errors->has($name);
    $describedBy = trim(($hint ? $id.'-hint ' : '').($hasError ? $id.'-error' : ''));
    $current = (string) old($name, $selected);
@endphp

<div class="min-w-0">
    <x-form.label :for="$id" :required="$required">{{ $label }}</x-form.label>

    <select id="{{ $id }}" name="{{ $name }}"
            @if ($required) required @endif
            @if ($hasError) aria-invalid="true" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->except('id')->class('form-control') }}>
        @foreach ($options as $value => $optionLabel)
            <option value="{{ $value }}" @selected($current === (string) $value)>{{ $optionLabel }}</option>
        @endforeach
    </select>

    <x-form.message :name="$name" :id="$id" :hint="$hint" />
</div>
