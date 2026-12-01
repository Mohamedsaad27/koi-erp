<x-layouts.app :title="__('catalog::products.title')">
    <x-page-header :title="__('catalog::products.title')" :subtitle="__('catalog::products.index_subtitle')">
        <x-slot:actions>
            <x-button :href="route('catalog.products.create')" icon="plus">{{ __('catalog::products.add') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-table :is-empty="$variants->isEmpty()">
        <x-slot:toolbar>
            <form method="GET" action="{{ route('catalog.products.index') }}" role="search" class="flex w-full flex-wrap items-center gap-3">
                <div class="relative w-full sm:w-80">
                    <label for="q" class="sr-only">{{ __('catalog::products.search_label') }}</label>
                    <x-icon name="search" class="pointer-events-none absolute inset-y-0 start-3 my-auto size-[18px] text-muted" />
                    <input id="q" name="q" type="search" value="{{ $search }}" maxlength="100"
                           placeholder="{{ __('catalog::products.search_placeholder') }}" class="form-control ps-10">
                </div>

                <div class="w-full sm:w-44">
                    <label for="brand" class="sr-only">{{ __('catalog::products.fields.brand') }}</label>
                    <select id="brand" name="brand" class="form-control">
                        <option value="">{{ __('catalog::products.all_brands') }}</option>
                        @foreach ($brands as $id => $name)
                            <option value="{{ $id }}" @selected($brandId === $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="w-full sm:w-52">
                    <label for="category" class="sr-only">{{ __('catalog::products.fields.category') }}</label>
                    <select id="category" name="category" class="form-control">
                        <option value="">{{ __('catalog::products.all_categories') }}</option>
                        @foreach ($categories as $id => $path)
                            <option value="{{ $id }}" @selected($categoryId === $id)>{{ $path }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="w-full sm:w-36">
                    <label for="status" class="sr-only">{{ __('catalog::products.fields.status') }}</label>
                    <select id="status" name="status" class="form-control">
                        <option value="">{{ __('ui.record_status.all') }}</option>
                        @foreach ($statuses as $option)
                            <option value="{{ $option->value }}" @selected($status === $option)>{{ $option->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <x-button variant="secondary">{{ __('ui.actions.apply') }}</x-button>

                @if ($filtered)
                    <x-button variant="tertiary" :href="route('catalog.products.index')">{{ __('ui.actions.reset') }}</x-button>
                @endif
            </form>
        </x-slot:toolbar>

        <x-slot:head>
            <tr>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink sm:px-6">{{ __('catalog::products.fields.product') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('catalog::products.fields.sku') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('catalog::products.fields.brand') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('catalog::products.fields.category') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('catalog::products.fields.retail_price') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('catalog::products.fields.wholesale_price') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('catalog::products.fields.status') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink sm:px-6"><span class="sr-only">{{ __('catalog::products.fields.actions') }}</span></th>
            </tr>
        </x-slot:head>

        @foreach ($variants as $variant)
            @php($active = $variant->isActive() && $variant->product->isActive())
            <tr class="transition hover:bg-canvas/60">
                <td class="min-w-48 px-4 py-3 sm:px-6">
                    <p class="font-bold text-heading">{{ $variant->product->name }}</p>
                    @if ($variant->variant_name)
                        <p class="text-helper text-muted">{{ $variant->variant_name }}</p>
                    @endif
                </td>
                <td class="px-4 py-3 whitespace-nowrap">
                    <bdi dir="ltr" class="tabular-nums-ltr">{{ $variant->sku }}</bdi>
                    @if ($variant->barcode)
                        <p class="text-helper text-muted"><bdi dir="ltr">{{ $variant->barcode }}</bdi></p>
                    @endif
                </td>
                <td class="px-4 py-3 whitespace-nowrap">{{ $variant->product->brand->name }}</td>
                <td class="px-4 py-3">{{ $variant->product->category->path() }}</td>
                <td class="px-4 py-3 text-end"><x-money :amount="$variant->retail_price" /></td>
                <td class="px-4 py-3 text-end"><x-money :amount="$variant->wholesale_price" /></td>
                <td class="px-4 py-3">
                    <x-status-badge :tone="$active ? 'success' : 'neutral'">{{ ($active ? \App\Shared\Enums\RecordStatus::Active : \App\Shared\Enums\RecordStatus::Archived)->label() }}</x-status-badge>
                </td>
                <td class="px-4 py-3 text-end sm:px-6">
                    <x-button variant="tertiary" size="sm" icon="pencil" :href="route('catalog.products.edit', $variant->product)"
                              aria-label="{{ __('catalog::products.edit_named', ['name' => $variant->product->name]) }}">
                        {{ __('ui.actions.edit') }}
                    </x-button>
                </td>
            </tr>
        @endforeach

        <x-slot:empty>
            <x-icon name="box" class="mx-auto mb-3 size-8 text-muted" />
            @if ($filtered)
                <p class="font-bold text-heading">{{ __('catalog::products.empty_filtered') }}</p>
                <x-button variant="secondary" class="mt-4" :href="route('catalog.products.index')">{{ __('ui.actions.reset') }}</x-button>
            @else
                <p class="font-bold text-heading">{{ __('catalog::products.empty') }}</p>
                <x-button class="mt-4" icon="plus" :href="route('catalog.products.create')">{{ __('catalog::products.add') }}</x-button>
            @endif
        </x-slot:empty>

        <x-slot:footer>
            <x-pagination :paginator="$variants" />
        </x-slot:footer>
    </x-table>
</x-layouts.app>
