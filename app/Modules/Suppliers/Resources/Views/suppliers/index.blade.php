<x-layouts.app :title="__('suppliers::suppliers.title')">
    <x-page-header :title="__('suppliers::suppliers.title')" :subtitle="__('suppliers::suppliers.index_subtitle')">
        <x-slot:actions>
            <x-button :href="route('suppliers.create')" icon="plus">{{ __('suppliers::suppliers.add') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-table :is-empty="$suppliers->isEmpty()">
        <x-slot:toolbar>
            <form method="GET" action="{{ route('suppliers.index') }}" role="search" class="flex w-full flex-wrap items-center gap-3">
                <div class="relative w-full sm:w-80">
                    <label for="q" class="sr-only">{{ __('suppliers::suppliers.search_label') }}</label>
                    <x-icon name="search" class="pointer-events-none absolute inset-y-0 start-3 my-auto size-[18px] text-muted" />
                    <input id="q" name="q" type="search" value="{{ $search }}" maxlength="100"
                           placeholder="{{ __('suppliers::suppliers.search_placeholder') }}" class="form-control ps-10">
                </div>

                <div class="w-full sm:w-40">
                    <label for="status" class="sr-only">{{ __('suppliers::suppliers.fields.status') }}</label>
                    <select id="status" name="status" class="form-control">
                        <option value="">{{ __('ui.record_status.all') }}</option>
                        @foreach ($statuses as $option)
                            <option value="{{ $option->value }}" @selected($status === $option)>{{ $option->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <x-button variant="secondary">{{ __('ui.actions.apply') }}</x-button>

                @if ($filtered)
                    <x-button variant="tertiary" :href="route('suppliers.index')">{{ __('ui.actions.reset') }}</x-button>
                @endif
            </form>
        </x-slot:toolbar>

        <x-slot:head>
            <tr>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink sm:px-6">{{ __('suppliers::suppliers.fields.name') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('suppliers::suppliers.fields.phone') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('suppliers::suppliers.fields.offers_count') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('suppliers::suppliers.fields.status') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink sm:px-6"><span class="sr-only">{{ __('suppliers::suppliers.fields.actions') }}</span></th>
            </tr>
        </x-slot:head>

        @foreach ($suppliers as $supplier)
            <tr class="transition hover:bg-canvas/60">
                <td class="px-4 py-3 font-bold text-heading sm:px-6">{{ $supplier->name }}</td>
                <td class="px-4 py-3 whitespace-nowrap">@if ($supplier->phone)<bdi dir="ltr">{{ $supplier->phone }}</bdi>@else — @endif</td>
                <td class="px-4 py-3"><span class="tabular-nums-ltr">{{ $supplier->offers_count }}</span></td>
                <td class="px-4 py-3">
                    <x-status-badge :tone="$supplier->isActive() ? 'success' : 'neutral'">{{ $supplier->status->label() }}</x-status-badge>
                </td>
                <td class="px-4 py-3 text-end sm:px-6">
                    <x-button variant="tertiary" size="sm" icon="pencil" :href="route('suppliers.edit', $supplier)"
                              aria-label="{{ __('suppliers::suppliers.edit_named', ['name' => $supplier->name]) }}">
                        {{ __('ui.actions.edit') }}
                    </x-button>
                </td>
            </tr>
        @endforeach

        <x-slot:empty>
            <x-icon name="truck" class="mx-auto mb-3 size-8 text-muted" />
            @if ($filtered)
                <p class="font-bold text-heading">{{ __('suppliers::suppliers.empty_filtered') }}</p>
                <x-button variant="secondary" class="mt-4" :href="route('suppliers.index')">{{ __('ui.actions.reset') }}</x-button>
            @else
                <p class="font-bold text-heading">{{ __('suppliers::suppliers.empty') }}</p>
                <x-button class="mt-4" icon="plus" :href="route('suppliers.create')">{{ __('suppliers::suppliers.add') }}</x-button>
            @endif
        </x-slot:empty>

        <x-slot:footer>
            <x-pagination :paginator="$suppliers" />
        </x-slot:footer>
    </x-table>
</x-layouts.app>
