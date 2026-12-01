{{--
    Shared Arabic error page. Usage: @include('errors.layout', ['code' => 404]).
    4xx.blade.php / 5xx.blade.php pass a generic code and show the real status.
--}}
@php
    $status = isset($exception) && method_exists($exception, 'getStatusCode') ? $exception->getStatusCode() : $code;
@endphp

<x-layouts.guest :title="__('ui.errors.'.$code.'.title')">
    <div class="space-y-4 text-center">
        <p class="text-5xl font-extrabold text-primary" dir="ltr">{{ $status }}</p>
        <h1 class="text-xl font-bold">{{ __('ui.errors.'.$code.'.title') }}</h1>
        <p class="text-sm text-ink/70">{{ __('ui.errors.'.$code.'.message') }}</p>
        <x-button variant="secondary" :href="url('/')">{{ __('ui.errors.back_home') }}</x-button>
    </div>
</x-layouts.guest>
