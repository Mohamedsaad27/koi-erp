@php
    $roleOptions = collect($roles)->mapWithKeys(fn ($role) => [$role->value => $role->label()])->all();
@endphp

<x-layouts.app :title="__('access::users.create_title')">
    <x-page-header
        :title="__('access::users.create_title')"
        :subtitle="__('access::users.create_subtitle')"
        :breadcrumbs="[
            ['label' => __('access::users.title'), 'href' => route('access.users.index')],
            ['label' => __('access::users.create_title')],
        ]"
    />

    <form method="POST" action="{{ route('access.users.store') }}" data-submit-once novalidate
          class="w-full rounded-card border border-line bg-surface p-6 shadow-card 2xl:p-8">
        @csrf

        <x-form.section :title="__('access::users.sections.details')">
            <x-form.input name="name" :label="__('access::users.fields.name')" required autocomplete="off" />
            <x-form.input name="email" type="email" :label="__('access::users.fields.email')" ltr required autocomplete="off" />
            <x-form.select name="role" :label="__('access::users.fields.role')" :options="$roleOptions" selected="operations" required />
        </x-form.section>

        <x-form.section :title="__('access::users.sections.credentials')">
            <x-form.password name="password" :label="__('access::users.fields.password')" :hint="__('access::users.hints.password')" required autocomplete="new-password" />
            <x-form.password name="password_confirmation" :label="__('access::users.fields.password_confirmation')" required autocomplete="new-password" />
        </x-form.section>

        <x-form.footer>
            <x-button icon="check-circle">{{ __('access::users.actions.save_user') }}</x-button>
            <x-button variant="secondary" :href="route('access.users.index')">{{ __('ui.actions.cancel') }}</x-button>
        </x-form.footer>
    </form>
</x-layouts.app>
