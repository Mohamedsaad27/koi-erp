@php use App\Shared\Support\DisplayTime; @endphp

<x-layouts.app :title="__('sales::orders.title')">
    <x-page-header :title="__('sales::orders.title')" :subtitle="__('sales::orders.index_subtitle')">
        <x-slot:actions>
            <x-button variant="secondary" icon="box" :href="route('sales.orders.needs-purchase')">{{ __('sales::orders.needs_purchase.link') }}</x-button>
            @can('create', \App\Modules\Sales\Models\SalesOrder::class)
                <x-button :href="route('sales.orders.create')" icon="plus">{{ __('sales::orders.add') }}</x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-table :is-empty="$orders->isEmpty()">
        <x-slot:toolbar>
            <form method="GET" action="{{ route('sales.orders.index') }}" role="search" class="flex w-full flex-wrap items-center gap-3">
                <div class="relative w-full sm:w-80">
                    <label for="q" class="sr-only">{{ __('sales::orders.search_label') }}</label>
                    <x-icon name="search" class="pointer-events-none absolute inset-y-0 start-3 my-auto size-[18px] text-muted" />
                    <input id="q" name="q" type="search" value="{{ $search }}" maxlength="50"
                           placeholder="{{ __('sales::orders.search_placeholder') }}" class="form-control ps-10">
                </div>

                <div class="w-full sm:w-44">
                    <label for="status" class="sr-only">{{ __('sales::orders.fields.status') }}</label>
                    <select id="status" name="status" class="form-control">
                        <option value="">{{ __('sales::orders.all_statuses') }}</option>
                        @foreach ($statuses as $option)
                            <option value="{{ $option->value }}" @selected($status === $option)>{{ $option->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="w-full sm:w-48">
                    <label for="fulfillment" class="sr-only">{{ __('sales::orders.fields.fulfillment_status') }}</label>
                    <select id="fulfillment" name="fulfillment" class="form-control">
                        <option value="">{{ __('sales::orders.all_fulfillments') }}</option>
                        @foreach ($fulfillments as $option)
                            <option value="{{ $option->value }}" @selected($fulfillment === $option)>{{ $option->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <x-button variant="secondary">{{ __('ui.actions.apply') }}</x-button>

                @if ($filtered)
                    <x-button variant="tertiary" :href="route('sales.orders.index')">{{ __('ui.actions.reset') }}</x-button>
                @endif
            </form>
        </x-slot:toolbar>

        <x-slot:head>
            <tr>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink sm:px-6">{{ __('sales::orders.fields.number') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('sales::orders.fields.order_date') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('sales::orders.fields.customer') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('sales::orders.fields.customer_phone') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('sales::orders.fields.total') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('sales::orders.fields.status') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('sales::orders.fields.fulfillment_status') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink sm:px-6"><span class="sr-only">{{ __('sales::orders.fields.actions') }}</span></th>
            </tr>
        </x-slot:head>

        @foreach ($orders as $order)
            <tr class="transition hover:bg-canvas/60">
                <td class="px-4 py-3 font-bold text-heading sm:px-6"><bdi dir="ltr" class="tabular-nums-ltr">{{ $order->number }}</bdi></td>
                <td class="px-4 py-3 whitespace-nowrap tabular-nums-ltr">{{ DisplayTime::calendarDate($order->order_date) }}</td>
                <td class="px-4 py-3">{{ $order->customer_name }}</td>
                <td class="px-4 py-3 whitespace-nowrap"><bdi dir="ltr" class="tabular-nums-ltr">{{ $order->customer_phone }}</bdi></td>
                <td class="px-4 py-3 text-end"><x-money :amount="$order->total" /></td>
                <td class="px-4 py-3"><x-status-badge :tone="$order->status->tone()">{{ $order->status->label() }}</x-status-badge></td>
                <td class="px-4 py-3">
                    @if ($order->fulfillment_status && ! $order->isCancelled())
                        <x-status-badge :tone="$order->fulfillment_status->tone()">{{ $order->fulfillment_status->label() }}</x-status-badge>
                    @else
                        —
                    @endif
                </td>
                <td class="px-4 py-3 text-end sm:px-6">
                    <x-button variant="tertiary" size="sm" icon="eye" :href="route('sales.orders.show', $order)"
                              aria-label="{{ __('sales::orders.view_named', ['number' => $order->number]) }}">
                        {{ __('ui.actions.view') }}
                    </x-button>
                </td>
            </tr>
        @endforeach

        <x-slot:empty>
            <x-icon name="receipt" class="mx-auto mb-3 size-8 text-muted" />
            @if ($filtered)
                <p class="font-bold text-heading">{{ __('sales::orders.empty_filtered') }}</p>
                <x-button variant="secondary" class="mt-4" :href="route('sales.orders.index')">{{ __('ui.actions.reset') }}</x-button>
            @else
                <p class="font-bold text-heading">{{ __('sales::orders.empty') }}</p>
                <x-button class="mt-4" icon="plus" :href="route('sales.orders.create')">{{ __('sales::orders.add') }}</x-button>
            @endif
        </x-slot:empty>

        <x-slot:footer>
            <x-pagination :paginator="$orders" />
        </x-slot:footer>
    </x-table>
</x-layouts.app>
