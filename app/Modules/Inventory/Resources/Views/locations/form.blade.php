@php
    $title = $location ? $location->name : __('inventory::locations.create_title');
    $typeOptions = collect($types)->mapWithKeys(fn ($type) => [$type->value => $type->label()])->all();
@endphp

<x-layouts.app :title="$title">
    <x-page-header
        :title="$title"
        :subtitle="__('inventory::locations.form_subtitle')"
        :breadcrumbs="[
            ['label' => __('inventory::locations.title'), 'href' => route('inventory.locations.index')],
            ['label' => $location ? __('inventory::locations.edit_crumb') : __('inventory::locations.create_title')],
        ]"
    >
        @if ($location)
            <x-slot:actions>
                <x-status-badge :tone="$location->isActive() ? 'success' : 'neutral'">{{ $location->status->label() }}</x-status-badge>
                <x-button variant="secondary" icon="arrow-back" :href="route('inventory.locations.index')">{{ __('ui.actions.back') }}</x-button>
            </x-slot:actions>
        @endif
    </x-page-header>

    <div class="space-y-6">
        <form method="POST" action="{{ $location ? route('inventory.locations.update', $location) : route('inventory.locations.store') }}"
              data-submit-once novalidate class="w-full rounded-card border border-line bg-surface p-6 shadow-card 2xl:p-8">
            @csrf
            @if ($location)
                @method('PUT')
            @endif

            <x-form.section :title="__('inventory::locations.sections.details')">
                <x-form.input name="name" :label="__('inventory::locations.fields.name')" :value="$location?->name" required maxlength="150" autocomplete="off" />

                @if ($location)
                    <x-form.input name="type_display" :label="__('inventory::locations.fields.type')" :value="$location->type->label()" readonly disabled />
                    @if ($supplierName)
                        <x-form.input name="supplier_display" :label="__('inventory::locations.fields.supplier')" :value="$supplierName" readonly disabled />
                    @endif
                @else
                    <x-form.select name="type" :label="__('inventory::locations.fields.type')" :options="$typeOptions" selected="supplier" required />
                    <x-form.select name="supplier_id" :label="__('inventory::locations.fields.supplier')" :options="['' => '—'] + $suppliers"
                                   :hint="__('inventory::locations.hints.supplier')" />
                @endif
            </x-form.section>

            <x-form.footer>
                <x-button icon="check-circle">{{ __('inventory::locations.actions.save') }}</x-button>
                <x-button variant="secondary" :href="route('inventory.locations.index')">{{ __('ui.actions.cancel') }}</x-button>
            </x-form.footer>
        </form>

        @if ($location)
            <x-record-status :active="$location->isActive()"
                             :archive-route="route('inventory.locations.archive', $location)"
                             :restore-route="route('inventory.locations.restore', $location)"
                             :locked="$location->is_system ? __('inventory::locations.system_locked') : null" />
        @endif
    </div>
</x-layouts.app>
