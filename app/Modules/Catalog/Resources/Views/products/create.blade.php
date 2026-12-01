<x-layouts.app :title="__('catalog::products.create_title')">
    <x-page-header
        :title="__('catalog::products.create_title')"
        :subtitle="__('catalog::products.create_subtitle')"
        :breadcrumbs="[
            ['label' => __('catalog::products.title'), 'href' => route('catalog.products.index')],
            ['label' => __('catalog::products.create_title')],
        ]"
    />

    @if ($brands === [] || $categories === [])
        <x-alert tone="warning" class="mb-6">{{ __('catalog::products.no_brands_hint') }}</x-alert>
    @endif

    <form method="POST" action="{{ route('catalog.products.store') }}" data-submit-once novalidate
          class="w-full rounded-card border border-line bg-surface p-6 shadow-card 2xl:p-8">
        @csrf

        <x-form.section :title="__('catalog::products.sections.details')">
            <x-form.input name="name" :label="__('catalog::products.fields.name')" required maxlength="200" autocomplete="off" />
            <x-form.select name="brand_id" :label="__('catalog::products.fields.brand')" :options="['' => '—'] + $brands" required />
            <x-form.select name="category_id" :label="__('catalog::products.fields.category')" :options="['' => '—'] + $categories" required />
            <x-form.textarea name="description" :label="__('catalog::products.fields.description')" maxlength="2000" />
        </x-form.section>

        <x-form.section :title="__('catalog::products.sections.first_variant')" :description="__('catalog::products.hints.prices')">
            @include('catalog::variants._fields', ['variant' => null])
        </x-form.section>

        <x-form.footer>
            <x-button icon="check-circle">{{ __('catalog::products.actions.save') }}</x-button>
            <x-button variant="secondary" :href="route('catalog.products.index')">{{ __('ui.actions.cancel') }}</x-button>
        </x-form.footer>
    </form>
</x-layouts.app>
