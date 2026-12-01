<x-layouts.app :title="$product->name">
    <x-page-header
        :title="$product->name"
        :subtitle="__('catalog::products.edit_subtitle')"
        :breadcrumbs="[
            ['label' => __('catalog::products.title'), 'href' => route('catalog.products.index')],
            ['label' => __('catalog::products.edit_crumb')],
        ]"
    >
        <x-slot:actions>
            <x-status-badge :tone="$product->isActive() ? 'success' : 'neutral'">{{ $product->status->label() }}</x-status-badge>
            <x-button variant="secondary" icon="arrow-back" :href="route('catalog.products.index')">{{ __('ui.actions.back') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-6">
        <form method="POST" action="{{ route('catalog.products.update', $product) }}" data-submit-once novalidate
              class="w-full rounded-card border border-line bg-surface p-6 shadow-card 2xl:p-8">
            @csrf
            @method('PUT')

            <x-form.section :title="__('catalog::products.sections.details')">
                <x-form.input name="name" :label="__('catalog::products.fields.name')" :value="$product->name" required maxlength="200" />
                <x-form.select name="brand_id" :label="__('catalog::products.fields.brand')" :options="$brands" :selected="$product->brand_id" required />
                <x-form.select name="category_id" :label="__('catalog::products.fields.category')" :options="$categories" :selected="$product->category_id" required />
                <x-form.textarea name="description" :label="__('catalog::products.fields.description')" :value="$product->description" maxlength="2000" />
            </x-form.section>

            <x-form.footer>
                <x-button icon="check-circle">{{ __('ui.actions.save_changes') }}</x-button>
            </x-form.footer>
        </form>

        <x-table>
            <x-slot:toolbar>
                <h2 class="text-section font-bold text-heading">{{ __('catalog::products.sections.variants') }}</h2>
                <x-button variant="secondary" size="sm" icon="plus" :href="route('catalog.variants.create', $product)">{{ __('catalog::products.actions.add_variant') }}</x-button>
            </x-slot:toolbar>

            <x-slot:head>
                <tr>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink sm:px-6">{{ __('catalog::products.fields.sku') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('catalog::products.fields.variant_name') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('catalog::products.fields.barcode') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('catalog::products.fields.retail_price') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('catalog::products.fields.wholesale_price') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('catalog::products.fields.status') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink sm:px-6"><span class="sr-only">{{ __('catalog::products.fields.actions') }}</span></th>
                </tr>
            </x-slot:head>

            @foreach ($product->variants as $variant)
                <tr class="transition hover:bg-canvas/60">
                    <td class="px-4 py-3 whitespace-nowrap sm:px-6"><bdi dir="ltr" class="tabular-nums-ltr font-bold text-heading">{{ $variant->sku }}</bdi></td>
                    <td class="px-4 py-3">{{ $variant->variant_name ?? __('catalog::products.variants.default_name') }}</td>
                    <td class="px-4 py-3 whitespace-nowrap">@if ($variant->barcode)<bdi dir="ltr">{{ $variant->barcode }}</bdi>@else — @endif</td>
                    <td class="px-4 py-3 text-end"><x-money :amount="$variant->retail_price" /></td>
                    <td class="px-4 py-3 text-end"><x-money :amount="$variant->wholesale_price" /></td>
                    <td class="px-4 py-3">
                        <x-status-badge :tone="$variant->isActive() ? 'success' : 'neutral'">{{ $variant->status->label() }}</x-status-badge>
                    </td>
                    <td class="px-4 py-3 text-end sm:px-6">
                        <x-button variant="tertiary" size="sm" icon="pencil" :href="route('catalog.variants.edit', $variant)"
                                  aria-label="{{ __('catalog::products.variants.edit_named', ['sku' => $variant->sku]) }}">
                            {{ __('ui.actions.edit') }}
                        </x-button>
                    </td>
                </tr>
            @endforeach
        </x-table>

        <x-record-status :active="$product->isActive()"
                         :archive-route="route('catalog.products.archive', $product)"
                         :restore-route="route('catalog.products.restore', $product)" />
    </div>
</x-layouts.app>
