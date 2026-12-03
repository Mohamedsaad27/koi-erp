@php use App\Shared\Support\DisplayTime; @endphp

<x-layouts.app :title="__('shipping::shipments.ready_title')">
    <x-page-header
        :title="__('shipping::shipments.ready_title')"
        :subtitle="__('shipping::shipments.ready_subtitle')"
        :breadcrumbs="[
            ['label' => __('shipping::shipments.title'), 'href' => route('shipping.shipments.index')],
            ['label' => __('shipping::shipments.ready_title')],
        ]"
    >
        <x-slot:actions>
            <x-button variant="secondary" icon="arrow-back" :href="route('shipping.shipments.index')">{{ __('ui.actions.back') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-table :is-empty="$orders->isEmpty()">
        <x-slot:toolbar>
            <form method="GET" action="{{ route('shipping.shipments.ready') }}" role="search" class="flex w-full flex-wrap items-center gap-3">
                <div class="relative w-full sm:w-80">
                    <label for="q" class="sr-only">{{ __('shipping::shipments.ready_search_label') }}</label>
                    <x-icon name="search" class="pointer-events-none absolute inset-y-0 start-3 my-auto size-[18px] text-muted" />
                    <input id="q" name="q" type="search" value="{{ $search }}" maxlength="100"
                           placeholder="{{ __('shipping::shipments.ready_search_placeholder') }}" class="form-control ps-10">
                </div>
                <x-button variant="secondary">{{ __('ui.actions.apply') }}</x-button>
                @if ($search !== '')
                    <x-button variant="tertiary" :href="route('shipping.shipments.ready')">{{ __('ui.actions.reset') }}</x-button>
                @endif
            </form>
        </x-slot:toolbar>

        <x-slot:head>
            <tr>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink sm:px-6">{{ __('shipping::shipments.fields.order_number') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('shipping::shipments.fields.order_date') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('shipping::shipments.fields.customer') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('shipping::shipments.fields.customer_phone') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('shipping::shipments.fields.delivery_address') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('shipping::shipments.fields.expected_cod') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink sm:px-6"><span class="sr-only">{{ __('shipping::shipments.fields.actions') }}</span></th>
            </tr>
        </x-slot:head>

        @foreach ($orders as $order)
            <tr class="transition hover:bg-canvas/60">
                <td class="px-4 py-3 font-bold whitespace-nowrap text-heading sm:px-6"><bdi dir="ltr" class="tabular-nums-ltr">{{ $order['number'] }}</bdi></td>
                <td class="px-4 py-3 whitespace-nowrap tabular-nums-ltr">{{ DisplayTime::calendarDate($order['order_date']) }}</td>
                <td class="px-4 py-3">{{ $order['customer_name'] }}</td>
                <td class="px-4 py-3 whitespace-nowrap"><bdi dir="ltr" class="tabular-nums-ltr">{{ $order['customer_phone'] }}</bdi></td>
                <td class="px-4 py-3 min-w-48">{{ $order['delivery_address'] }}</td>
                <td class="px-4 py-3 text-end"><x-money :amount="$order['total']" /></td>
                <td class="px-4 py-3 text-end sm:px-6">
                    <x-button variant="tertiary" size="sm" icon="truck" :href="route('shipping.shipments.create', ['order' => $order['id']])"
                              aria-label="{{ __('shipping::shipments.ship_named', ['number' => $order['number']]) }}">
                        {{ __('shipping::shipments.actions.dispatch') }}
                    </x-button>
                </td>
            </tr>
        @endforeach

        <x-slot:empty>
            <x-icon name="truck" class="mx-auto mb-3 size-8 text-muted" />
            <p class="font-bold text-heading">{{ __('shipping::shipments.ready_empty') }}</p>
        </x-slot:empty>

        <x-slot:footer>
            <x-pagination :paginator="$orders" />
        </x-slot:footer>
    </x-table>
</x-layouts.app>
