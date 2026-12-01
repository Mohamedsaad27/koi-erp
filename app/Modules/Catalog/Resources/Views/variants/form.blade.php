@php
    $title = $variant
        ? __('catalog::products.variants.edit_title', ['sku' => $variant->sku])
        : __('catalog::products.variants.create_title', ['product' => $product->name]);
@endphp

<x-layouts.app :title="$title">
    <x-page-header
        :title="$title"
        :subtitle="$product->name"
        :breadcrumbs="[
            ['label' => __('catalog::products.title'), 'href' => route('catalog.products.index')],
            ['label' => $product->name, 'href' => route('catalog.products.edit', $product)],
            ['label' => $variant ? __('catalog::products.variants.edit_crumb') : __('catalog::products.variants.create_crumb')],
        ]"
    >
        <x-slot:actions>
            @if ($variant)
                <x-status-badge :tone="$variant->isActive() ? 'success' : 'neutral'">{{ $variant->status->label() }}</x-status-badge>
            @endif
            <x-button variant="secondary" icon="arrow-back" :href="route('catalog.products.edit', $product)">{{ __('ui.actions.back') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-6">
        @unless ($product->isActive())
            <x-alert tone="info">{{ __('catalog::products.variants.archived_product_note') }}</x-alert>
        @endunless

        <form method="POST" action="{{ $variant ? route('catalog.variants.update', $variant) : route('catalog.variants.store', $product) }}"
              data-submit-once novalidate class="w-full rounded-card border border-line bg-surface p-6 shadow-card 2xl:p-8">
            @csrf
            @if ($variant)
                @method('PUT')
            @endif

            <x-form.section :title="__('catalog::products.sections.variant_details')" :description="__('catalog::products.hints.prices')">
                <x-form.input name="sku_display" :label="__('catalog::products.fields.sku')" :value="$variant?->sku"
                              :hint="__('catalog::products.hints.sku_generated')" ltr readonly disabled />
                @include('catalog::variants._fields', ['variant' => $variant])
            </x-form.section>

            <x-form.footer>
                <x-button icon="check-circle">{{ __('catalog::products.variants.save') }}</x-button>
                <x-button variant="secondary" :href="route('catalog.products.edit', $product)">{{ __('ui.actions.cancel') }}</x-button>
            </x-form.footer>
        </form>

        @if ($variant)
            <x-record-status :active="$variant->isActive()"
                             :archive-route="route('catalog.variants.archive', $variant)"
                             :restore-route="route('catalog.variants.restore', $variant)" />
        @endif
    </div>
</x-layouts.app>
