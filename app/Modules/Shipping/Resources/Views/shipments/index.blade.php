@php use App\Shared\Support\DisplayTime; @endphp

<x-layouts.app :title="__('shipping::shipments.title')">
    <x-page-header :title="__('shipping::shipments.title')" :subtitle="__('shipping::shipments.index_subtitle')">
        <x-slot:actions>
            @can('create', App\Modules\Shipping\Models\Shipment::class)
                <x-button :href="route('shipping.shipments.ready')" icon="truck">{{ __('shipping::shipments.ready_title') }}</x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-table :is-empty="$shipments->isEmpty()">
        <x-slot:toolbar>
            <form method="GET" action="{{ route('shipping.shipments.index') }}" role="search" class="flex w-full flex-wrap items-center gap-3">
                <div class="relative w-full sm:w-80">
                    <label for="q" class="sr-only">{{ __('shipping::shipments.search_label') }}</label>
                    <x-icon name="search" class="pointer-events-none absolute inset-y-0 start-3 my-auto size-[18px] text-muted" />
                    <input id="q" name="q" type="search" value="{{ $search }}" maxlength="100"
                           placeholder="{{ __('shipping::shipments.search_placeholder') }}" class="form-control ps-10">
                </div>

                <div class="w-full sm:w-44">
                    <label for="status" class="sr-only">{{ __('shipping::shipments.fields.status') }}</label>
                    <select id="status" name="status" class="form-control">
                        <option value="">{{ __('shipping::shipments.all_statuses') }}</option>
                        @foreach ($statuses as $option)
                            <option value="{{ $option->value }}" @selected($status === $option)>{{ $option->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="w-full sm:w-48">
                    <label for="courier" class="sr-only">{{ __('shipping::shipments.fields.courier') }}</label>
                    <select id="courier" name="courier" class="form-control">
                        <option value="">{{ __('shipping::shipments.all_couriers') }}</option>
                        @foreach ($couriers as $id => $name)
                            <option value="{{ $id }}" @selected($courierId === $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>

                <x-button variant="secondary">{{ __('ui.actions.apply') }}</x-button>

                @if ($filtered)
                    <x-button variant="tertiary" :href="route('shipping.shipments.index')">{{ __('ui.actions.reset') }}</x-button>
                @endif
            </form>
        </x-slot:toolbar>

        <x-slot:head>
            <tr>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink sm:px-6">{{ __('shipping::shipments.fields.number') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('shipping::shipments.fields.order_number') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('shipping::shipments.fields.customer') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('shipping::shipments.fields.courier') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('shipping::shipments.fields.dispatched_on') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('shipping::shipments.fields.expected_cod') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('shipping::shipments.fields.status') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink sm:px-6"><span class="sr-only">{{ __('shipping::shipments.fields.actions') }}</span></th>
            </tr>
        </x-slot:head>

        @foreach ($shipments as $shipment)
            <tr class="transition hover:bg-canvas/60">
                <td class="px-4 py-3 font-bold whitespace-nowrap text-heading sm:px-6"><bdi dir="ltr" class="tabular-nums-ltr">{{ $shipment->number }}</bdi></td>
                <td class="px-4 py-3 whitespace-nowrap"><bdi dir="ltr" class="tabular-nums-ltr">{{ $shipment->order_number }}</bdi></td>
                <td class="px-4 py-3">{{ $orders[$shipment->sales_order_id]['customer_name'] ?? '—' }}</td>
                <td class="px-4 py-3">{{ $shipment->courier?->name }}</td>
                <td class="px-4 py-3 whitespace-nowrap tabular-nums-ltr">{{ DisplayTime::calendarDate($shipment->dispatched_on) }}</td>
                <td class="px-4 py-3 text-end"><x-money :amount="$shipment->expected_cod" /></td>
                <td class="px-4 py-3"><x-status-badge :tone="$shipment->status->tone()">{{ $shipment->status->label() }}</x-status-badge></td>
                <td class="px-4 py-3 text-end sm:px-6">
                    <x-button variant="tertiary" size="sm" icon="eye" :href="route('shipping.shipments.show', $shipment)"
                              aria-label="{{ __('shipping::shipments.view_named', ['number' => $shipment->number]) }}">
                        {{ __('ui.actions.view') }}
                    </x-button>
                </td>
            </tr>
        @endforeach

        <x-slot:empty>
            <x-icon name="truck" class="mx-auto mb-3 size-8 text-muted" />
            @if ($filtered)
                <p class="font-bold text-heading">{{ __('shipping::shipments.empty_filtered') }}</p>
                <x-button variant="secondary" class="mt-4" :href="route('shipping.shipments.index')">{{ __('ui.actions.reset') }}</x-button>
            @else
                <p class="font-bold text-heading">{{ __('shipping::shipments.empty') }}</p>
                <x-button class="mt-4" icon="truck" :href="route('shipping.shipments.ready')">{{ __('shipping::shipments.ready_title') }}</x-button>
            @endif
        </x-slot:empty>

        <x-slot:footer>
            <x-pagination :paginator="$shipments" />
        </x-slot:footer>
    </x-table>
</x-layouts.app>
