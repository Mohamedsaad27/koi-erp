@php
    use App\Modules\Sales\Enums\FulfillmentStatus;
    use App\Modules\Sales\Enums\SalesOrderStatus;
    use App\Shared\Support\DisplayTime;

    $isPending = $order->status === SalesOrderStatus::Pending;
    $isAwaiting = $order->status === SalesOrderStatus::Confirmed && $order->fulfillment_status === FulfillmentStatus::AwaitingStock;
    $isCancellable = in_array($order->status, [SalesOrderStatus::Pending, SalesOrderStatus::Confirmed], true)
        && in_array($order->fulfillment_status, [FulfillmentStatus::Unallocated, FulfillmentStatus::AwaitingStock, FulfillmentStatus::Allocated], true);
    $isReadyToShip = $order->status === SalesOrderStatus::Confirmed && $order->fulfillment_status === FulfillmentStatus::Allocated;
@endphp

<x-layouts.app :title="__('sales::orders.show_title', ['number' => $order->number])">
    <x-page-header
        :title="__('sales::orders.show_title', ['number' => $order->number])"
        :subtitle="$order->customer_name"
        :breadcrumbs="[
            ['label' => __('sales::orders.title'), 'href' => route('sales.orders.index')],
            ['label' => __('sales::orders.show_crumb')],
        ]"
    >
        <x-slot:actions>
            <x-status-badge :tone="$order->status->tone()">{{ $order->status->label() }}</x-status-badge>
            @if ($order->fulfillment_status && ! $order->isCancelled())
                <x-status-badge :tone="$order->fulfillment_status->tone()">{{ $order->fulfillment_status->label() }}</x-status-badge>
            @endif
            <x-button variant="secondary" icon="arrow-back" :href="route('sales.orders.index')">{{ __('ui.actions.back') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-6">
        @if ($order->isCancelled())
            <x-alert tone="warning">{{ __('sales::orders.cancelled_notice') }}</x-alert>
        @elseif ($order->status === SalesOrderStatus::DeliveryFailed)
            <x-alert tone="warning">{{ __('sales::orders.delivery_failed_notice') }}</x-alert>
        @endif

        @if ($isReadyToShip && Route::has('shipping.shipments.create'))
            <section class="w-full rounded-card border border-line bg-surface p-6 shadow-card 2xl:p-8">
                <h2 class="text-section font-bold text-heading">{{ __('sales::orders.sections.ship') }}</h2>
                <p class="mt-2 text-body text-ink">{{ __('sales::orders.ship_notice') }}</p>
                <div class="mt-4">
                    <x-button icon="truck" :href="route('shipping.shipments.create', ['order' => $order->id])">{{ __('sales::orders.actions.ship') }}</x-button>
                </div>
            </section>
        @endif

        @if ($isPending)
            @can('confirm', $order)
                <section class="w-full rounded-card border border-line bg-surface p-6 shadow-card 2xl:p-8">
                    <h2 class="text-section font-bold text-heading">{{ __('sales::orders.sections.confirm') }}</h2>
                    <p class="mt-2 text-body text-ink">{{ __('sales::orders.confirm_notice') }}</p>
                    <form method="POST" action="{{ route('sales.orders.confirm', $order) }}" data-submit-once class="mt-4">
                        @csrf
                        <x-button icon="check-circle">{{ __('sales::orders.actions.confirm') }}</x-button>
                    </form>
                </section>
            @endcan
        @endif

        @if ($isAwaiting)
            @can('confirm', $order)
                <section class="w-full rounded-card border border-line bg-surface p-6 shadow-card 2xl:p-8">
                    <h2 class="text-section font-bold text-heading">{{ __('sales::orders.sections.reserve') }}</h2>
                    <p class="mt-2 text-body text-ink">{{ __('sales::orders.reserve_notice') }}</p>
                    <form method="POST" action="{{ route('sales.orders.reserve', $order) }}" data-submit-once class="mt-4 flex flex-wrap gap-3">
                        @csrf
                        <x-button icon="check-circle">{{ __('sales::orders.actions.reserve') }}</x-button>
                        <x-button variant="secondary" icon="box" :href="route('sales.orders.needs-purchase')">{{ __('sales::orders.needs_purchase.title') }}</x-button>
                    </form>
                </section>
            @endcan
        @endif

        <x-card :title="__('sales::orders.sections.summary')">
            <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2 xl:grid-cols-4">
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('sales::orders.fields.number') }}</dt>
                    <dd class="mt-1"><bdi dir="ltr" class="tabular-nums-ltr">{{ $order->number }}</bdi></dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('sales::orders.fields.customer') }}</dt>
                    <dd class="mt-1">{{ $order->customer_name }}</dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('sales::orders.fields.customer_phone') }}</dt>
                    <dd class="mt-1"><bdi dir="ltr" class="tabular-nums-ltr">{{ $order->customer_phone }}</bdi></dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('sales::orders.fields.order_date') }}</dt>
                    <dd class="mt-1 tabular-nums-ltr">{{ DisplayTime::calendarDate($order->order_date) }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-helper font-bold text-muted">{{ __('sales::orders.fields.delivery_address') }}</dt>
                    <dd class="mt-1 whitespace-pre-line">{{ $order->delivery_address }}</dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('sales::orders.fields.location') }}</dt>
                    <dd class="mt-1">{{ $locationName }}</dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('sales::orders.fields.created_by') }}</dt>
                    <dd class="mt-1">{{ $order->creator?->name ?? '—' }}</dd>
                </div>
                @if ($order->confirmed_at)
                    <div>
                        <dt class="text-helper font-bold text-muted">{{ __('sales::orders.fields.confirmed_at') }}</dt>
                        <dd class="mt-1 tabular-nums-ltr">{{ DisplayTime::dateTime($order->confirmed_at) }}</dd>
                    </div>
                @endif
                @if ($order->courier_name)
                    <div>
                        <dt class="text-helper font-bold text-muted">{{ __('sales::orders.fields.courier') }}</dt>
                        <dd class="mt-1">{{ $order->courier_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-helper font-bold text-muted">{{ __('sales::orders.fields.dispatched_on') }}</dt>
                        <dd class="mt-1 tabular-nums-ltr">{{ DisplayTime::calendarDate($order->dispatched_on) }}</dd>
                    </div>
                @endif
                @if ($order->sale_date)
                    <div>
                        <dt class="text-helper font-bold text-muted">{{ __('sales::orders.fields.sale_date') }}</dt>
                        <dd class="mt-1 tabular-nums-ltr">{{ DisplayTime::calendarDate($order->sale_date) }}</dd>
                    </div>
                @endif
                @if ($order->notes)
                    <div class="sm:col-span-2 xl:col-span-4">
                        <dt class="text-helper font-bold text-muted">{{ __('sales::orders.fields.notes') }}</dt>
                        <dd class="mt-1 whitespace-pre-line">{{ $order->notes }}</dd>
                    </div>
                @endif
            </dl>
        </x-card>

        <x-table>
            <x-slot:toolbar>
                <h2 class="text-section font-bold text-heading">{{ __('sales::orders.sections.lines') }}</h2>
            </x-slot:toolbar>

            <x-slot:head>
                <tr>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink sm:px-6">{{ __('sales::orders.fields.line_no') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('sales::orders.fields.variant') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('sales::orders.fields.quantity') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('sales::orders.fields.unit_price') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('sales::orders.fields.discount') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink sm:px-6">{{ __('sales::orders.fields.line_total') }}</th>
                </tr>
            </x-slot:head>

            @foreach ($order->items as $item)
                <tr>
                    <td class="px-4 py-3 text-muted tabular-nums-ltr sm:px-6">{{ $item->line_no }}</td>
                    <td class="px-4 py-3">
                        <bdi dir="ltr" class="tabular-nums-ltr text-muted">{{ $item->sku }}</bdi>
                        <span class="ms-2">{{ $item->name }}</span>
                    </td>
                    <td class="px-4 py-3 text-end tabular-nums-ltr">{{ $item->quantity }}</td>
                    <td class="px-4 py-3 text-end"><x-money :amount="$item->unit_price" /></td>
                    <td class="px-4 py-3 text-end">@if ($item->discount !== '0.00')<x-money :amount="$item->discount" />@else — @endif</td>
                    <td class="px-4 py-3 text-end font-bold sm:px-6"><x-money :amount="$item->line_total" /></td>
                </tr>
            @endforeach

            <tr class="bg-canvas">
                <td class="px-4 py-3 font-bold sm:px-6" colspan="5">{{ __('sales::orders.fields.items_total') }}</td>
                <td class="px-4 py-3 text-end font-bold sm:px-6"><x-money :amount="$order->itemsTotal()" /></td>
            </tr>
            <tr class="bg-canvas">
                <td class="px-4 py-3 font-bold sm:px-6" colspan="5">{{ __('sales::orders.fields.shipping_fee') }}</td>
                <td class="px-4 py-3 text-end font-bold sm:px-6"><x-money :amount="$order->shipping_fee" /></td>
            </tr>
            <tr class="bg-canvas font-bold text-heading">
                <td class="px-4 py-3 sm:px-6" colspan="5">{{ __('sales::orders.fields.total') }}</td>
                <td class="px-4 py-3 text-end sm:px-6"><x-money :amount="$order->total" /></td>
            </tr>
        </x-table>

        @include('sales::returns.partials.order-returns', ['order' => $order])

        <x-table>
            <x-slot:toolbar>
                <h2 class="text-section font-bold text-heading">{{ __('sales::orders.sections.history') }}</h2>
            </x-slot:toolbar>

            <x-slot:head>
                <tr>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink sm:px-6">{{ __('sales::orders.fields.event_time') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('sales::orders.fields.event') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('sales::orders.fields.fulfillment_status') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('sales::orders.fields.actor') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink sm:px-6">{{ __('sales::orders.fields.reason') }}</th>
                </tr>
            </x-slot:head>

            @foreach ($order->events as $event)
                @php $toFulfillment = $event->to_fulfillment ? FulfillmentStatus::tryFrom($event->to_fulfillment) : null; @endphp
                <tr>
                    <td class="px-4 py-3 whitespace-nowrap tabular-nums-ltr sm:px-6">{{ DisplayTime::dateTime($event->created_at) }}</td>
                    <td class="px-4 py-3">{{ __('sales::orders.events.'.$event->event) }}</td>
                    <td class="px-4 py-3">{{ $event->event === 'cancelled' ? '—' : ($toFulfillment?->label() ?? '—') }}</td>
                    <td class="px-4 py-3">{{ $event->actor?->name ?? '—' }}</td>
                    <td class="px-4 py-3 sm:px-6">{{ $event->reason ?? '—' }}</td>
                </tr>
            @endforeach
        </x-table>

        @if ($order->isCancelled())
            <x-card :title="__('sales::orders.sections.cancellation')">
                <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div>
                        <dt class="text-helper font-bold text-muted">{{ __('sales::orders.fields.cancelled_at') }}</dt>
                        <dd class="mt-1 tabular-nums-ltr">{{ DisplayTime::dateTime($order->cancelled_at) }}</dd>
                    </div>
                    <div>
                        <dt class="text-helper font-bold text-muted">{{ __('sales::orders.fields.cancelled_by') }}</dt>
                        <dd class="mt-1">{{ $order->canceller?->name ?? '—' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-helper font-bold text-muted">{{ __('sales::orders.fields.cancellation_reason') }}</dt>
                        <dd class="mt-1">{{ $order->cancellation_reason }}</dd>
                    </div>
                </dl>
            </x-card>
        @elseif ($isCancellable)
            @can('cancel', $order)
                <section class="w-full rounded-card border border-line bg-surface p-6 shadow-card 2xl:p-8">
                    <h2 class="text-section font-bold text-heading">{{ __('sales::orders.sections.cancellation') }}</h2>

                    <form method="POST" action="{{ route('sales.orders.cancel', $order) }}" data-submit-once novalidate
                          data-confirm="{{ __('sales::orders.cancel_notice') }}" class="mt-5">
                        @csrf

                        <x-alert tone="warning">{{ __('sales::orders.cancel_notice') }}</x-alert>

                        <div class="@container mt-5">
                            <div class="grid grid-cols-1 gap-x-6 gap-y-5 @3xl:grid-cols-2">
                                <x-form.input name="reason" :label="__('sales::orders.fields.cancellation_reason')" required maxlength="500" />
                            </div>
                        </div>

                        <x-form.footer>
                            <x-button variant="danger">{{ __('sales::orders.actions.cancel_order') }}</x-button>
                        </x-form.footer>
                    </form>
                </section>
            @endcan
        @endif
    </div>
</x-layouts.app>
