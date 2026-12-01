@php($title = $brand ? $brand->name : __('catalog::brands.create_title'))

<x-layouts.app :title="$title">
    <x-page-header
        :title="$title"
        :subtitle="__('catalog::brands.form_subtitle')"
        :breadcrumbs="[
            ['label' => __('catalog::brands.title'), 'href' => route('catalog.brands.index')],
            ['label' => $brand ? __('catalog::brands.edit_crumb') : __('catalog::brands.create_title')],
        ]"
    >
        @if ($brand)
            <x-slot:actions>
                <x-status-badge :tone="$brand->isActive() ? 'success' : 'neutral'">{{ $brand->status->label() }}</x-status-badge>
                <x-button variant="secondary" icon="arrow-back" :href="route('catalog.brands.index')">{{ __('ui.actions.back') }}</x-button>
            </x-slot:actions>
        @endif
    </x-page-header>

    <div class="space-y-6">
        <form method="POST" action="{{ $brand ? route('catalog.brands.update', $brand) : route('catalog.brands.store') }}"
              data-submit-once novalidate class="w-full rounded-card border border-line bg-surface p-6 shadow-card 2xl:p-8">
            @csrf
            @if ($brand)
                @method('PUT')
            @endif

            <x-form.section :title="__('catalog::brands.sections.details')">
                <x-form.input name="name" :label="__('catalog::brands.fields.name')" :value="$brand?->name" required maxlength="150" autocomplete="off" />
            </x-form.section>

            <x-form.footer>
                <x-button icon="check-circle">{{ __('catalog::brands.actions.save') }}</x-button>
                <x-button variant="secondary" :href="route('catalog.brands.index')">{{ __('ui.actions.cancel') }}</x-button>
            </x-form.footer>
        </form>

        @if ($brand)
            <x-record-status :active="$brand->isActive()"
                             :archive-route="route('catalog.brands.archive', $brand)"
                             :restore-route="route('catalog.brands.restore', $brand)" />
        @endif
    </div>
</x-layouts.app>
