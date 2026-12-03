@php use App\Shared\Support\DisplayTime; @endphp

<x-layouts.app :title="__('shipping::shipments.create_title', ['number' => $order['number']])">
    <x-page-header
        :title="__('shipping::shipments.create_title', ['number' => $order['number']])"
        :subtitle="$order['customer_name']"
        :breadcrumbs="[
            ['label' => __('shipping::shipments.title'), 'href' => route('shipping.shipments.index')],
            ['label' => __('shipping::shipments.ready_title'), 'href' => route('shipping.shipments.ready')],
            ['label' => __('shipping::shipments.create_crumb')],
        ]"
    >
        <x-slot:actions>
            <x-button variant="secondary" icon="arrow-back" :href="route('shipping.shipments.ready')">{{ __('ui.actions.back') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-6">
        @unless ($order['ready_to_ship'])
            <x-alert tone="warning">{{ __('sales::orders.errors.not_ready_to_ship') }}</x-alert>
        @endunless

        <x-card :title="__('shipping::shipments.sections.order')">
            <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2 xl:grid-cols-4">
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('shipping::shipments.fields.order_number') }}</dt>
                    <dd class="mt-1"><bdi dir="ltr" class="tabular-nums-ltr">{{ $order['number'] }}</bdi></dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('shipping::shipments.fields.customer') }}</dt>
                    <dd class="mt-1">{{ $order['customer_name'] }}</dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('shipping::shipments.fields.customer_phone') }}</dt>
                    <dd class="mt-1"><bdi dir="ltr" class="tabular-nums-ltr">{{ $order['customer_phone'] }}</bdi></dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('shipping::shipments.fields.order_date') }}</dt>
                    <dd class="mt-1 tabular-nums-ltr">{{ DisplayTime::calendarDate($order['order_date']) }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-helper font-bold text-muted">{{ __('shipping::shipments.fields.delivery_address') }}</dt>
                    <dd class="mt-1 whitespace-pre-line">{{ $order['delivery_address'] }}</dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('shipping::shipments.fields.expected_cod') }}</dt>
                    <dd class="mt-1 font-bold text-heading"><x-money :amount="$order['total']" /></dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('shipping::shipments.fields.shipping_fee') }}</dt>
                    <dd class="mt-1"><x-money :amount="$order['shipping_fee']" /></dd>
                </div>
            </dl>
        </x-card>

        @if ($order['ready_to_ship'])
            <form method="POST" action="{{ route('shipping.shipments.store') }}" data-submit-once novalidate
                  data-confirm="{{ __('shipping::shipments.dispatch_notice') }}"
                  class="w-full rounded-card border border-line bg-surface p-6 shadow-card 2xl:p-8">
                @csrf
                <input type="hidden" name="operation_key" value="{{ old('operation_key', $operationKey) }}">
                <input type="hidden" name="order_id" value="{{ $order['id'] }}">

                @if ($errors->hasAny(['operation_key', 'order_id']))
                    <x-alert tone="danger" class="mb-5">{{ $errors->first('operation_key') ?: $errors->first('order_id') }}</x-alert>
                @endif

                <x-form.section :title="__('shipping::shipments.sections.dispatch')">
                    <x-form.select name="courier_id" :label="__('shipping::shipments.fields.courier')" required
                                   :hint="__('shipping::shipments.hints.courier')"
                                   :options="['' => '—'] + $couriers" />
                    <x-form.input name="tracking_number" :label="__('shipping::shipments.fields.tracking_number')"
                                  :hint="__('shipping::shipments.hints.tracking_number')" maxlength="100" ltr />
                </x-form.section>

                <x-alert tone="info" class="mt-6">{{ __('shipping::shipments.dispatch_notice') }}</x-alert>

                <x-form.footer>
                    <x-button variant="secondary" :href="route('shipping.shipments.ready')">{{ __('ui.actions.cancel') }}</x-button>
                    <x-button icon="truck">{{ __('shipping::shipments.actions.dispatch') }}</x-button>
                </x-form.footer>
            </form>
        @endif
    </div>
</x-layouts.app>
