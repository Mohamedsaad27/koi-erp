@php
    $title = $courier ? $courier->name : __('shipping::couriers.create_title');
@endphp

<x-layouts.app :title="$title">
    <x-page-header
        :title="$title"
        :subtitle="__('shipping::couriers.form_subtitle')"
        :breadcrumbs="[
            ['label' => __('shipping::couriers.title'), 'href' => route('shipping.couriers.index')],
            ['label' => $courier ? __('shipping::couriers.edit_crumb') : __('shipping::couriers.create_title')],
        ]"
    >
        @if ($courier)
            <x-slot:actions>
                <x-status-badge :tone="$courier->isActive() ? 'success' : 'neutral'">{{ $courier->status->label() }}</x-status-badge>
                <x-button variant="secondary" icon="arrow-back" :href="route('shipping.couriers.index')">{{ __('ui.actions.back') }}</x-button>
            </x-slot:actions>
        @endif
    </x-page-header>

    <div class="space-y-6">
        <form method="POST" action="{{ $courier ? route('shipping.couriers.update', $courier) : route('shipping.couriers.store') }}"
              data-submit-once novalidate class="w-full rounded-card border border-line bg-surface p-6 shadow-card 2xl:p-8">
            @csrf
            @if ($courier)
                @method('PUT')
            @endif

            <x-form.section :title="__('shipping::couriers.sections.details')">
                <x-form.input name="name" :label="__('shipping::couriers.fields.name')" :value="$courier?->name" required maxlength="150" autocomplete="off" />
                <x-form.input name="phone" type="tel" :label="__('shipping::couriers.fields.phone')" :value="$courier?->normalized_phone"
                              :hint="__('shipping::couriers.hints.phone')" ltr maxlength="30" autocomplete="off" />
                <x-form.textarea name="notes" :label="__('shipping::couriers.fields.notes')" :value="$courier?->notes" rows="2" maxlength="500" />
            </x-form.section>

            <x-form.footer>
                <x-button icon="check-circle">{{ __('shipping::couriers.actions.save') }}</x-button>
                <x-button variant="secondary" :href="route('shipping.couriers.index')">{{ __('ui.actions.cancel') }}</x-button>
            </x-form.footer>
        </form>

        @if ($courier)
            <x-record-status :active="$courier->isActive()"
                             :archive-route="route('shipping.couriers.archive', $courier)"
                             :restore-route="route('shipping.couriers.restore', $courier)" />
        @endif
    </div>
</x-layouts.app>
