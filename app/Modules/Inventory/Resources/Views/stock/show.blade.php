@php use App\Shared\Support\DisplayTime; @endphp

<x-layouts.app :title="__('inventory::stock.show_title', ['sku' => $variant['sku']])">
    <x-page-header
        :title="__('inventory::stock.show_title', ['sku' => $variant['sku']])"
        :subtitle="$variant['name']"
        :breadcrumbs="[
            ['label' => __('inventory::stock.title'), 'href' => route('inventory.stock.index')],
            ['label' => __('inventory::stock.show_crumb')],
        ]"
    >
        <x-slot:actions>
            <x-button variant="secondary" icon="arrow-back" :href="route('inventory.stock.index')">{{ __('ui.actions.back') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-6">
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-3">
            <x-kpi-card :label="__('inventory::stock.fields.on_hand')" icon="box" :value="number_format($pool?->active_qty ?? 0)" />
            <x-kpi-card :label="__('inventory::stock.fields.average_cost')" icon="chart" :value="$pool?->average_cost ?? '0.0000'" :unit="__('ui.currency')" />
            <x-kpi-card :label="__('inventory::stock.fields.value')" icon="wallet"
                        :value="\App\Shared\Money\Decimal::display($pool?->active_value ?? '0')" :unit="__('ui.currency')" />
        </div>

        <x-table :is-empty="$movements->isEmpty()">
            <x-slot:toolbar>
                <div>
                    <h2 class="text-section font-bold text-heading">{{ __('inventory::stock.movements') }}</h2>
                    <p class="mt-0.5 text-helper text-muted">{{ __('inventory::stock.movements_immutable') }}</p>
                </div>
            </x-slot:toolbar>

            <x-slot:head>
                <tr>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink sm:px-6">{{ __('inventory::stock.fields.date') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('inventory::stock.fields.type') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('inventory::stock.fields.reference') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('inventory::stock.fields.quantity') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('inventory::stock.fields.unit_cost') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('inventory::stock.fields.movement_value') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('inventory::stock.fields.actor') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink sm:px-6">{{ __('inventory::stock.fields.reason') }}</th>
                </tr>
            </x-slot:head>

            @foreach ($movements as $movement)
                <tr>
                    <td class="px-4 py-3 whitespace-nowrap tabular-nums-ltr sm:px-6">{{ DisplayTime::calendarDate($movement->business_date) }}</td>
                    <td class="px-4 py-3">
                        <x-status-badge :tone="$movement->signed_qty > 0 ? 'success' : 'warning'">{{ $movement->movement_type->label() }}</x-status-badge>
                    </td>
                    <td class="px-4 py-3"><bdi dir="ltr" class="tabular-nums-ltr">{{ $movement->source_reference ?? '—' }}</bdi></td>
                    <td class="px-4 py-3 text-end"><bdi dir="ltr" class="tabular-nums-ltr">{{ $movement->signed_qty > 0 ? '+' : '' }}{{ $movement->signed_qty }}</bdi></td>
                    <td class="px-4 py-3 text-end whitespace-nowrap"><bdi dir="ltr" class="tabular-nums-ltr">{{ $movement->unit_cost }}</bdi> {{ __('ui.currency') }}</td>
                    <td class="px-4 py-3 text-end"><x-money :amount="$movement->signed_value" /></td>
                    <td class="px-4 py-3">{{ $movement->actor?->name ?? '—' }}</td>
                    <td class="px-4 py-3 sm:px-6">{{ $movement->reason ?? '—' }}</td>
                </tr>
            @endforeach

            <x-slot:empty>
                <p class="text-muted">{{ __('inventory::stock.movements_empty') }}</p>
            </x-slot:empty>

            <x-slot:footer>
                <x-pagination :paginator="$movements" />
            </x-slot:footer>
        </x-table>
    </div>
</x-layouts.app>
