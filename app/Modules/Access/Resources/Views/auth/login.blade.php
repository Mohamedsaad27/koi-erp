<x-layouts.guest :title="__('access::auth.login_title')">
    <h1 class="text-page-title font-extrabold text-heading">{{ __('access::auth.login_title') }}</h1>
    <p class="mt-1 mb-6 text-body text-muted">{{ __('access::auth.login_intro') }}</p>

    <x-flash />

    <form method="POST" action="{{ route('access.login.store') }}" class="space-y-5" data-submit-once novalidate>
        @csrf

        <x-form.input name="email" type="email" :label="__('access::auth.email')" ltr required autofocus autocomplete="username" />
        <x-form.password name="password" :label="__('access::auth.password')" required autocomplete="current-password" />

        <x-button class="w-full">{{ __('access::auth.submit') }}</x-button>
    </form>
</x-layouts.guest>
