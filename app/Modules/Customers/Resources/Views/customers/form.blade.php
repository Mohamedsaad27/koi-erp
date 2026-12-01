@php
    $title = $customer ? $customer->name : __('customers::customers.create_title');
    $typeOptions = collect($types)->mapWithKeys(fn ($type) => [$type->value => $type->label()])->all();
@endphp

<x-layouts.app :title="$title">
    <x-page-header
        :title="$title"
        :subtitle="__('customers::customers.form_subtitle')"
        :breadcrumbs="[
            ['label' => __('customers::customers.title'), 'href' => route('customers.index')],
            ['label' => $customer ? __('customers::customers.edit_crumb') : __('customers::customers.create_title')],
        ]"
    >
        @if ($customer)
            <x-slot:actions>
                <x-status-badge :tone="$customer->isActive() ? 'success' : 'neutral'">{{ $customer->status->label() }}</x-status-badge>
                <x-button variant="secondary" icon="arrow-back" :href="route('customers.index')">{{ __('ui.actions.back') }}</x-button>
            </x-slot:actions>
        @endif
    </x-page-header>

    <div class="space-y-6">
        <form method="POST" action="{{ $customer ? route('customers.update', $customer) : route('customers.store') }}"
              data-submit-once novalidate class="w-full rounded-card border border-line bg-surface p-6 shadow-card 2xl:p-8">
            @csrf
            @if ($customer)
                @method('PUT')
            @endif

            <x-form.section :title="__('customers::customers.sections.details')">
                <x-form.input name="name" :label="__('customers::customers.fields.name')" :value="$customer?->name" required maxlength="200" autocomplete="off" />
                <x-form.select name="type" :label="__('customers::customers.fields.type')" :options="$typeOptions" :selected="$customer?->type->value ?? 'pharmacy'" required />
                <x-form.input name="phone" type="tel" :label="__('customers::customers.fields.phone')" :value="$customer?->normalized_phone"
                              :hint="__('customers::customers.hints.phone')" ltr maxlength="30" autocomplete="off" />
                <x-form.textarea name="address" :label="__('customers::customers.fields.address')" :value="$customer?->address" rows="2" maxlength="500" />
            </x-form.section>

            <x-form.footer>
                <x-button icon="check-circle">{{ __('customers::customers.actions.save') }}</x-button>
                <x-button variant="secondary" :href="route('customers.index')">{{ __('ui.actions.cancel') }}</x-button>
            </x-form.footer>
        </form>

        @if ($customer)
            <x-record-status :active="$customer->isActive()"
                             :archive-route="route('customers.archive', $customer)"
                             :restore-route="route('customers.restore', $customer)" />
        @endif
    </div>
</x-layouts.app>
