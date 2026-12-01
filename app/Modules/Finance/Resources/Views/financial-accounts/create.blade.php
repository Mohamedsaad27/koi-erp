@php
    $typeOptions = collect($types)->mapWithKeys(fn ($type) => [$type->value => $type->label()])->all();
@endphp

<x-layouts.app :title="__('finance::financial_accounts.create_title')">
    <x-page-header
        :title="__('finance::financial_accounts.create_title')"
        :subtitle="__('finance::financial_accounts.create_subtitle')"
        :breadcrumbs="[
            ['label' => __('finance::financial_accounts.title'), 'href' => route('finance.financial-accounts.index')],
            ['label' => __('finance::financial_accounts.create_title')],
        ]"
    />

    <form method="POST" action="{{ route('finance.financial-accounts.store') }}" data-submit-once novalidate
          class="w-full rounded-card border border-line bg-surface p-6 shadow-card 2xl:p-8">
        @csrf

        <x-form.section :title="__('finance::financial_accounts.sections.details')">
            <x-form.input name="name" :label="__('finance::financial_accounts.fields.name')" required maxlength="150" autocomplete="off" />
            <x-form.select name="type" :label="__('finance::financial_accounts.fields.type')" :options="$typeOptions" selected="cash"
                           :hint="__('finance::financial_accounts.hints.type')" required />
        </x-form.section>

        <x-form.footer>
            <x-button icon="check-circle">{{ __('finance::financial_accounts.actions.save') }}</x-button>
            <x-button variant="secondary" :href="route('finance.financial-accounts.index')">{{ __('ui.actions.cancel') }}</x-button>
        </x-form.footer>
    </form>
</x-layouts.app>
