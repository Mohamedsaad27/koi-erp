@php
    use App\Modules\Shipping\Enums\ShipmentStatus;
    use App\Shared\Support\CalendarDate;
    use App\Shared\Support\DisplayTime;

    $canDeliver = in_array($shipment->status, [ShipmentStatus::InTransit, ShipmentStatus::Failed], true);
    $canFail = $shipment->status === ShipmentStatus::InTransit;
    $canReceive = $shipment->status === ShipmentStatus::Failed;
    $today = CalendarDate::today();
@endphp

<x-layouts.app :title="__('shipping::shipments.show_title', ['number' => $shipment->number])">
    <x-page-header
        :title="__('shipping::shipments.show_title', ['number' => $shipment->number])"
        :subtitle="$order['customer_name'] ?? null"
        :breadcrumbs="[
            ['label' => __('shipping::shipments.title'), 'href' => route('shipping.shipments.index')],
            ['label' => __('shipping::shipments.show_crumb')],
        ]"
    >
        <x-slot:actions>
            <x-status-badge :tone="$shipment->status->tone()">{{ $shipment->status->label() }}</x-status-badge>
            <x-button variant="secondary" icon="arrow-back" :href="route('shipping.shipments.index')">{{ __('ui.actions.back') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-6">
        @if ($shipment->status === ShipmentStatus::Delivered)
            <x-alert tone="success">{{ __('shipping::shipments.delivered_notice') }}</x-alert>
        @elseif ($shipment->status === ShipmentStatus::Returned)
            <x-alert tone="warning">{{ __('shipping::shipments.returned_notice') }}</x-alert>
        @elseif ($shipment->status === ShipmentStatus::Failed)
            <x-alert tone="warning">{{ __('shipping::shipments.fail_notice') }}</x-alert>
        @endif

        <x-card :title="__('shipping::shipments.sections.summary')">
            <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2 xl:grid-cols-4">
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('shipping::shipments.fields.number') }}</dt>
                    <dd class="mt-1"><bdi dir="ltr" class="tabular-nums-ltr">{{ $shipment->number }}</bdi></dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('shipping::shipments.fields.order_number') }}</dt>
                    <dd class="mt-1">
                        <a href="{{ route('sales.orders.show', $shipment->sales_order_id) }}" class="font-bold text-primary underline-offset-4 hover:underline">
                            <bdi dir="ltr" class="tabular-nums-ltr">{{ $shipment->order_number }}</bdi>
                        </a>
                    </dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('shipping::shipments.fields.courier') }}</dt>
                    <dd class="mt-1">{{ $shipment->courier?->name }}</dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('shipping::shipments.fields.tracking_number') }}</dt>
                    <dd class="mt-1">@if ($shipment->tracking_number)<bdi dir="ltr" class="tabular-nums-ltr">{{ $shipment->tracking_number }}</bdi>@else — @endif</dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('shipping::shipments.fields.customer') }}</dt>
                    <dd class="mt-1">{{ $order['customer_name'] ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('shipping::shipments.fields.customer_phone') }}</dt>
                    <dd class="mt-1"><bdi dir="ltr" class="tabular-nums-ltr">{{ $order['customer_phone'] ?? '—' }}</bdi></dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-helper font-bold text-muted">{{ __('shipping::shipments.fields.delivery_address') }}</dt>
                    <dd class="mt-1 whitespace-pre-line">{{ $order['delivery_address'] ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('shipping::shipments.fields.expected_cod') }}</dt>
                    <dd class="mt-1 font-bold text-heading"><x-money :amount="$shipment->expected_cod" /></dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('shipping::shipments.fields.dispatched_on') }}</dt>
                    <dd class="mt-1 tabular-nums-ltr">{{ DisplayTime::calendarDate($shipment->dispatched_on) }}</dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('shipping::shipments.fields.dispatched_by') }}</dt>
                    <dd class="mt-1">{{ $shipment->dispatcher?->name ?? '—' }}</dd>
                </div>
                @if ($order)
                    <div>
                        <dt class="text-helper font-bold text-muted">{{ __('shipping::shipments.fields.order_status') }}</dt>
                        <dd class="mt-1 flex flex-wrap gap-2">
                            <x-status-badge :tone="$order['status_tone']">{{ $order['status_label'] }}</x-status-badge>
                            @if ($order['fulfillment_label'])
                                <x-status-badge :tone="$order['fulfillment_tone']">{{ $order['fulfillment_label'] }}</x-status-badge>
                            @endif
                        </dd>
                    </div>
                @endif
                @if ($shipment->delivered_on)
                    <div>
                        <dt class="text-helper font-bold text-muted">{{ __('shipping::shipments.fields.delivered_on') }}</dt>
                        <dd class="mt-1 tabular-nums-ltr">{{ DisplayTime::calendarDate($shipment->delivered_on) }}</dd>
                    </div>
                @endif
                @if ($shipment->failed_at)
                    <div>
                        <dt class="text-helper font-bold text-muted">{{ __('shipping::shipments.fields.failed_at') }}</dt>
                        <dd class="mt-1 tabular-nums-ltr">{{ DisplayTime::dateTime($shipment->failed_at) }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-helper font-bold text-muted">{{ __('shipping::shipments.fields.failure_reason') }}</dt>
                        <dd class="mt-1">{{ $shipment->failure_reason }}</dd>
                    </div>
                @endif
                @if ($shipment->returned_at)
                    <div>
                        <dt class="text-helper font-bold text-muted">{{ __('shipping::shipments.fields.returned_at') }}</dt>
                        <dd class="mt-1 tabular-nums-ltr">{{ DisplayTime::dateTime($shipment->returned_at) }}</dd>
                    </div>
                @endif
            </dl>
        </x-card>

        @can('recordOutcome', $shipment)
            @if ($canDeliver)
                <section class="w-full rounded-card border border-line bg-surface p-6 shadow-card 2xl:p-8">
                    <h2 class="text-section font-bold text-heading">{{ __('shipping::shipments.sections.deliver') }}</h2>
                    <form method="POST" action="{{ route('shipping.shipments.deliver', $shipment) }}" data-submit-once novalidate
                          data-confirm="{{ __('shipping::shipments.deliver_notice') }}" class="mt-5">
                        @csrf
                        <x-alert tone="info">{{ __('shipping::shipments.deliver_notice') }}</x-alert>
                        <div class="@container mt-5">
                            <div class="grid grid-cols-1 gap-x-6 gap-y-5 @3xl:grid-cols-2">
                                <x-form.input name="delivered_on" type="date" :label="__('shipping::shipments.fields.delivered_on')"
                                              :hint="__('shipping::shipments.hints.delivered_on')"
                                              :value="$today" :min="$shipment->dispatched_on->toDateString()" :max="$today" ltr required />
                            </div>
                        </div>
                        <x-form.footer>
                            <x-button icon="check-circle">{{ __('shipping::shipments.actions.deliver') }}</x-button>
                        </x-form.footer>
                    </form>
                </section>
            @endif

            @if ($canFail)
                <section class="w-full rounded-card border border-line bg-surface p-6 shadow-card 2xl:p-8">
                    <h2 class="text-section font-bold text-heading">{{ __('shipping::shipments.sections.fail') }}</h2>
                    <form method="POST" action="{{ route('shipping.shipments.fail', $shipment) }}" data-submit-once novalidate
                          data-confirm="{{ __('shipping::shipments.fail_notice') }}" class="mt-5">
                        @csrf
                        <x-alert tone="warning">{{ __('shipping::shipments.fail_notice') }}</x-alert>
                        <div class="@container mt-5">
                            <div class="grid grid-cols-1 gap-x-6 gap-y-5 @3xl:grid-cols-2">
                                <x-form.input name="reason" :label="__('shipping::shipments.fields.failure_reason')" required maxlength="500" />
                            </div>
                        </div>
                        <x-form.footer>
                            <x-button variant="danger">{{ __('shipping::shipments.actions.fail') }}</x-button>
                        </x-form.footer>
                    </form>
                </section>
            @endif

            @if ($canReceive)
                <section class="w-full rounded-card border border-line bg-surface p-6 shadow-card 2xl:p-8">
                    <h2 class="text-section font-bold text-heading">{{ __('shipping::shipments.sections.receive') }}</h2>
                    <form method="POST" action="{{ route('shipping.shipments.receive', $shipment) }}" data-submit-once novalidate
                          data-confirm="{{ __('shipping::shipments.receive_notice') }}" class="mt-5">
                        @csrf
                        <x-alert tone="warning">{{ __('shipping::shipments.receive_notice') }}</x-alert>
                        <div class="@container mt-5">
                            <div class="grid grid-cols-1 gap-x-6 gap-y-5 @3xl:grid-cols-2">
                                <x-form.input name="reason" :label="__('shipping::shipments.fields.reason')" required maxlength="500"
                                              :value="$shipment->failure_reason" />
                            </div>
                        </div>
                        <x-form.footer>
                            <x-button variant="secondary" icon="box">{{ __('shipping::shipments.actions.receive') }}</x-button>
                        </x-form.footer>
                    </form>
                </section>
            @endif
        @endcan
    </div>
</x-layouts.app>
