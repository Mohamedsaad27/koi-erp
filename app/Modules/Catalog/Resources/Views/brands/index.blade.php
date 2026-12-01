<x-layouts.app :title="__('catalog::brands.title')">
    <x-page-header :title="__('catalog::brands.title')" :subtitle="__('catalog::brands.index_subtitle')">
        <x-slot:actions>
            <x-button :href="route('catalog.brands.create')" icon="plus">{{ __('catalog::brands.add') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-table :is-empty="$brands->isEmpty()">
        <x-slot:toolbar>
            <form method="GET" action="{{ route('catalog.brands.index') }}" role="search" class="flex w-full flex-wrap items-center gap-3">
                <div class="relative w-full sm:w-80">
                    <label for="q" class="sr-only">{{ __('catalog::brands.search_label') }}</label>
                    <x-icon name="search" class="pointer-events-none absolute inset-y-0 start-3 my-auto size-[18px] text-muted" />
                    <input id="q" name="q" type="search" value="{{ $search }}" maxlength="100"
                           placeholder="{{ __('catalog::brands.search_placeholder') }}" class="form-control ps-10">
                </div>

                <div class="w-full sm:w-40">
                    <label for="status" class="sr-only">{{ __('catalog::brands.fields.status') }}</label>
                    <select id="status" name="status" class="form-control">
                        <option value="">{{ __('ui.record_status.all') }}</option>
                        @foreach ($statuses as $option)
                            <option value="{{ $option->value }}" @selected($status === $option)>{{ $option->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <x-button variant="secondary">{{ __('ui.actions.apply') }}</x-button>

                @if ($filtered)
                    <x-button variant="tertiary" :href="route('catalog.brands.index')">{{ __('ui.actions.reset') }}</x-button>
                @endif
            </form>
        </x-slot:toolbar>

        <x-slot:head>
            <tr>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink sm:px-6">{{ __('catalog::brands.fields.name') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('catalog::brands.fields.products_count') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('catalog::brands.fields.status') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink sm:px-6"><span class="sr-only">{{ __('catalog::brands.fields.actions') }}</span></th>
            </tr>
        </x-slot:head>

        @foreach ($brands as $brand)
            <tr class="transition hover:bg-canvas/60">
                <td class="px-4 py-3 font-bold text-heading sm:px-6">{{ $brand->name }}</td>
                <td class="px-4 py-3"><span class="tabular-nums-ltr">{{ $brand->products_count }}</span></td>
                <td class="px-4 py-3">
                    <x-status-badge :tone="$brand->isActive() ? 'success' : 'neutral'">{{ $brand->status->label() }}</x-status-badge>
                </td>
                <td class="px-4 py-3 text-end sm:px-6">
                    <x-button variant="tertiary" size="sm" icon="pencil" :href="route('catalog.brands.edit', $brand)"
                              aria-label="{{ __('catalog::brands.edit_named', ['name' => $brand->name]) }}">
                        {{ __('ui.actions.edit') }}
                    </x-button>
                </td>
            </tr>
        @endforeach

        <x-slot:empty>
            <x-icon name="box" class="mx-auto mb-3 size-8 text-muted" />
            @if ($filtered)
                <p class="font-bold text-heading">{{ __('catalog::brands.empty_filtered') }}</p>
                <x-button variant="secondary" class="mt-4" :href="route('catalog.brands.index')">{{ __('ui.actions.reset') }}</x-button>
            @else
                <p class="font-bold text-heading">{{ __('catalog::brands.empty') }}</p>
                <x-button class="mt-4" icon="plus" :href="route('catalog.brands.create')">{{ __('catalog::brands.add') }}</x-button>
            @endif
        </x-slot:empty>

        <x-slot:footer>
            <x-pagination :paginator="$brands" />
        </x-slot:footer>
    </x-table>
</x-layouts.app>
