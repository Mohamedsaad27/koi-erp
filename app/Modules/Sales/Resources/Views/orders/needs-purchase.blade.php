@php use App\Shared\Support\DisplayTime; @endphp

<x-layouts.app :title="__('sales::orders.needs_purchase.title')">
    <x-page-header
        :title="__('sales::orders.needs_purchase.title')"
        :subtitle="__('sales::orders.needs_purchase.subtitle')"
        :breadcrumbs="[
            ['label' => __('sales::orders.title'), 'href' => route('sales.orders.index')],
            ['label' => __('sales::orders.needs_purchase.title')],
        ]"
    >
        <x-slot:actions>
            <x-button variant="secondary" icon="arrow-back" :href="route('sales.orders.index')">{{ __('ui.actions.back') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-6">
        <x-table :is-empty="$items === []">
            <x-slot:head>
                <tr>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink sm:px-6">{{ __('sales::orders.fields.variant') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('sales::orders.needs_purchase.needed') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('sales::orders.needs_purchase.orders') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('sales::orders.needs_purchase.available') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink sm:px-6">{{ __('sales::orders.needs_purchase.shortage') }}</th>
                </tr>
            </x-slot:head>

            @foreach ($items as $item)
                <tr>
                    <td class="px-4 py-3 sm:px-6">
                        <bdi dir="ltr" class="tabular-nums-ltr text-muted">{{ $item['sku'] }}</bdi>
                        <span class="ms-2">{{ $item['name'] }}</span>
                    </td>
                    <td class="px-4 py-3 text-end tabular-nums-ltr">{{ $item['needed'] }}</td>
                    <td class="px-4 py-3 text-end tabular-nums-ltr">{{ $item['orders'] }}</td>
                    <td class="px-4 py-3 text-end tabular-nums-ltr">{{ $item['available'] }}</td>
                    <td class="px-4 py-3 text-end font-bold tabular-nums-ltr sm:px-6 {{ $item['shortage'] > 0 ? 'text-danger' : 'text-success' }}">{{ $item['shortage'] }}</td>
                </tr>
            @endforeach

            <x-slot:empty>
                <x-icon name="check-circle" class="mx-auto mb-3 size-8 text-muted" />
                <p class="font-bold text-heading">{{ __('sales::orders.needs_purchase.empty') }}</p>
            </x-slot:empty>
        </x-table>

        @if ($orders->isNotEmpty())
            <x-table>
                <x-slot:toolbar>
                    <h2 class="text-section font-bold text-heading">{{ __('sales::orders.needs_purchase.waiting_orders') }}</h2>
                </x-slot:toolbar>

                <x-slot:head>
                    <tr>
                        <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink sm:px-6">{{ __('sales::orders.fields.number') }}</th>
                        <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('sales::orders.fields.order_date') }}</th>
                        <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('sales::orders.fields.customer') }}</th>
                        <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink sm:px-6">{{ __('sales::orders.fields.total') }}</th>
                    </tr>
                </x-slot:head>

                @foreach ($orders as $order)
                    <tr class="transition hover:bg-canvas/60">
                        <td class="px-4 py-3 font-bold sm:px-6">
                            <a href="{{ route('sales.orders.show', $order) }}" class="text-primary underline"><bdi dir="ltr" class="tabular-nums-ltr">{{ $order->number }}</bdi></a>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap tabular-nums-ltr">{{ DisplayTime::calendarDate($order->order_date) }}</td>
                        <td class="px-4 py-3">{{ $order->customer_name }}</td>
                        <td class="px-4 py-3 text-end sm:px-6"><x-money :amount="$order->total" /></td>
                    </tr>
                @endforeach
            </x-table>
        @endif
    </div>
</x-layouts.app>
