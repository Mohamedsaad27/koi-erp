<x-layouts.app :title="__('inventory::stock.title')">
    <x-page-header :title="__('inventory::stock.title')" :subtitle="__('inventory::stock.index_subtitle')" />

    <div class="space-y-6">
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
            <x-kpi-card :label="__('inventory::stock.summary.total_qty')" icon="box" :value="number_format($totalQty)" />
            <x-kpi-card :label="__('inventory::stock.summary.total_value')" icon="wallet"
                        :value="\App\Shared\Money\Decimal::display($totalValue)" :unit="__('ui.currency')" />
        </div>

        <x-table :is-empty="$pools->isEmpty()">
            <x-slot:toolbar>
                <form method="GET" action="{{ route('inventory.stock.index') }}" role="search" class="flex w-full flex-wrap items-center gap-3">
                    <div class="relative w-full sm:w-80">
                        <label for="q" class="sr-only">{{ __('inventory::stock.search_label') }}</label>
                        <x-icon name="search" class="pointer-events-none absolute inset-y-0 start-3 my-auto size-[18px] text-muted" />
                        <input id="q" name="q" type="search" value="{{ $search }}" maxlength="30" dir="ltr"
                               placeholder="{{ __('inventory::stock.search_placeholder') }}" class="form-control ps-10">
                    </div>

                    <x-button variant="secondary">{{ __('ui.actions.apply') }}</x-button>

                    @if ($filtered)
                        <x-button variant="tertiary" :href="route('inventory.stock.index')">{{ __('ui.actions.reset') }}</x-button>
                    @endif
                </form>
            </x-slot:toolbar>

            <x-slot:head>
                <tr>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink sm:px-6">{{ __('inventory::stock.fields.variant') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('inventory::stock.fields.on_hand') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('inventory::stock.fields.average_cost') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('inventory::stock.fields.value') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink sm:px-6"><span class="sr-only">{{ __('inventory::stock.fields.actions') }}</span></th>
                </tr>
            </x-slot:head>

            @foreach ($pools as $pool)
                @php $variant = $variants[$pool->variant_id] ?? null; @endphp
                <tr class="transition hover:bg-canvas/60">
                    <td class="px-4 py-3 sm:px-6">
                        <bdi dir="ltr" class="tabular-nums-ltr text-muted">{{ $variant['sku'] ?? '—' }}</bdi>
                        <span class="ms-2 font-bold text-heading">{{ $variant['name'] ?? '' }}</span>
                    </td>
                    <td class="px-4 py-3 text-end tabular-nums-ltr">{{ number_format($pool->active_qty) }}</td>
                    <td class="px-4 py-3 text-end whitespace-nowrap"><bdi dir="ltr" class="tabular-nums-ltr">{{ $pool->average_cost }}</bdi> {{ __('ui.currency') }}</td>
                    <td class="px-4 py-3 text-end"><x-money :amount="$pool->active_value" /></td>
                    <td class="px-4 py-3 text-end sm:px-6">
                        <x-button variant="tertiary" size="sm" icon="eye" :href="route('inventory.stock.show', $pool->variant_id)"
                                  aria-label="{{ __('inventory::stock.view_named', ['sku' => $variant['sku'] ?? '']) }}">
                            {{ __('inventory::stock.movements') }}
                        </x-button>
                    </td>
                </tr>
            @endforeach

            <x-slot:empty>
                <x-icon name="box" class="mx-auto mb-3 size-8 text-muted" />
                @if ($filtered)
                    <p class="font-bold text-heading">{{ __('inventory::stock.empty_filtered') }}</p>
                    <x-button variant="secondary" class="mt-4" :href="route('inventory.stock.index')">{{ __('ui.actions.reset') }}</x-button>
                @else
                    <p class="font-bold text-heading">{{ __('inventory::stock.empty') }}</p>
                @endif
            </x-slot:empty>

            <x-slot:footer>
                <x-pagination :paginator="$pools" />
            </x-slot:footer>
        </x-table>
    </div>
</x-layouts.app>
