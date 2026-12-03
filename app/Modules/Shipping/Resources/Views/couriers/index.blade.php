<x-layouts.app :title="__('shipping::couriers.title')">
    <x-page-header :title="__('shipping::couriers.title')" :subtitle="__('shipping::couriers.index_subtitle')">
        <x-slot:actions>
            <x-button :href="route('shipping.couriers.create')" icon="plus">{{ __('shipping::couriers.add') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-table :is-empty="$couriers->isEmpty()">
        <x-slot:toolbar>
            <form method="GET" action="{{ route('shipping.couriers.index') }}" role="search" class="flex w-full flex-wrap items-center gap-3">
                <div class="relative w-full sm:w-80">
                    <label for="q" class="sr-only">{{ __('shipping::couriers.search_label') }}</label>
                    <x-icon name="search" class="pointer-events-none absolute inset-y-0 start-3 my-auto size-[18px] text-muted" />
                    <input id="q" name="q" type="search" value="{{ $search }}" maxlength="100"
                           placeholder="{{ __('shipping::couriers.search_placeholder') }}" class="form-control ps-10">
                </div>

                <div class="w-full sm:w-40">
                    <label for="status" class="sr-only">{{ __('shipping::couriers.fields.status') }}</label>
                    <select id="status" name="status" class="form-control">
                        <option value="">{{ __('ui.record_status.all') }}</option>
                        @foreach ($statuses as $option)
                            <option value="{{ $option->value }}" @selected($status === $option)>{{ $option->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <x-button variant="secondary">{{ __('ui.actions.apply') }}</x-button>

                @if ($filtered)
                    <x-button variant="tertiary" :href="route('shipping.couriers.index')">{{ __('ui.actions.reset') }}</x-button>
                @endif
            </form>
        </x-slot:toolbar>

        <x-slot:head>
            <tr>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink sm:px-6">{{ __('shipping::couriers.fields.name') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('shipping::couriers.fields.phone') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('shipping::couriers.fields.status') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink sm:px-6"><span class="sr-only">{{ __('shipping::couriers.fields.actions') }}</span></th>
            </tr>
        </x-slot:head>

        @foreach ($couriers as $courier)
            <tr class="transition hover:bg-canvas/60">
                <td class="px-4 py-3 font-bold text-heading sm:px-6">{{ $courier->name }}</td>
                <td class="px-4 py-3 whitespace-nowrap">@if ($courier->normalized_phone)<bdi dir="ltr" class="tabular-nums-ltr">{{ $courier->normalized_phone }}</bdi>@else — @endif</td>
                <td class="px-4 py-3">
                    <x-status-badge :tone="$courier->isActive() ? 'success' : 'neutral'">{{ $courier->status->label() }}</x-status-badge>
                </td>
                <td class="px-4 py-3 text-end sm:px-6">
                    <x-button variant="tertiary" size="sm" icon="pencil" :href="route('shipping.couriers.edit', $courier)"
                              aria-label="{{ __('shipping::couriers.edit_named', ['name' => $courier->name]) }}">
                        {{ __('ui.actions.edit') }}
                    </x-button>
                </td>
            </tr>
        @endforeach

        <x-slot:empty>
            <x-icon name="truck" class="mx-auto mb-3 size-8 text-muted" />
            @if ($filtered)
                <p class="font-bold text-heading">{{ __('shipping::couriers.empty_filtered') }}</p>
                <x-button variant="secondary" class="mt-4" :href="route('shipping.couriers.index')">{{ __('ui.actions.reset') }}</x-button>
            @else
                <p class="font-bold text-heading">{{ __('shipping::couriers.empty') }}</p>
                <x-button class="mt-4" icon="plus" :href="route('shipping.couriers.create')">{{ __('shipping::couriers.add') }}</x-button>
            @endif
        </x-slot:empty>

        <x-slot:footer>
            <x-pagination :paginator="$couriers" />
        </x-slot:footer>
    </x-table>
</x-layouts.app>
