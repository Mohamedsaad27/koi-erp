{{--
    Password input with a reveal toggle (DESIGN.md §7.2). The toggle is type="button"
    so it never submits the form, and has an Arabic accessible label. Values are never
    repopulated after validation.
--}}
@props(['name', 'label', 'hint' => null, 'required' => false])

@php
    $id = $attributes->get('id', $name);
    $hasError = $errors->has($name);
    $describedBy = trim(($hint ? $id.'-hint ' : '').($hasError ? $id.'-error' : ''));
@endphp

<div class="min-w-0" x-data="{ visible: false }">
    <x-form.label :for="$id" :required="$required">{{ $label }}</x-form.label>

    <div class="relative">
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="password"
            :type="visible ? 'text' : 'password'"
            dir="ltr"
            @if ($required) required @endif
            @if ($hasError) aria-invalid="true" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            {{-- Physical left padding: the input is dir="ltr" but the toggle sits at the inline end (left) of the RTL page. --}}
            {{ $attributes->except('id')->class('form-control pl-12') }}
        >

        <button type="button"
                class="absolute inset-y-0 end-0 flex w-11 items-center justify-center rounded-e-control text-muted hover:text-ink"
                @click="visible = ! visible"
                :aria-label="visible ? @js(__('ui.form.hide_password')) : @js(__('ui.form.show_password'))"
                aria-label="{{ __('ui.form.show_password') }}"
                :aria-pressed="visible.toString()">
            <x-icon name="eye" class="size-5" x-show="! visible" />
            <x-icon name="eye-off" class="size-5" x-show="visible" x-cloak />
        </button>
    </div>

    <x-form.message :name="$name" :id="$id" :hint="$hint" />
</div>
