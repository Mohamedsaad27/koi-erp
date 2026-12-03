@php use App\Shared\Support\DisplayTime; @endphp

<x-layouts.app :title="__('sales::wholesale.title')">
    <x-page-header :title="__('sales::wholesale.title')" :subtitle="__('sales::wholesale.index_subtitle')">
        <x-slot:actions>
            @can('create', \App\Modules\Sales\Models\SalesOrder::class)
                <x-button :href="route('sales.wholesale.create')" icon="plus">{{ __('sales::wholesale.add') }}</x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-table :is-empty="$sales->isEmpty()">
        <x-slot:toolbar>
            <form method="GET" action="{{ route('sales.wholesale.index') }}" role="search" class="flex w-full flex-wrap items-center gap-3">
                <div class="relative w-full sm:w-80">
                    <label for="q" class="sr-only">{{ __('sales::wholesale.search_label') }}</label>
                    <x-icon name="search" class="pointer-events-none absolute inset-y-0 start-3 my-auto size-[18px] text-muted" />
                    <input id="q" name="q" type="search" value="{{ $search }}" maxlength="50"
                           placeholder="{{ __('sales::wholesale.search_placeholder') }}" class="form-control ps-10">
                </div>

                <div class="w-full sm:w-40">
                    <label for="status" class="sr-only">{{ __('sales::wholesale.fields.status') }}</label>
                    <select id="status" name="status" class="form-control">
                        <option value="">{{ __('sales::wholesale.all_statuses') }}</option>
                        @foreach ($statuses as $option)
                            <option value="{{ $option->value }}" @selected($status === $option)>{{ $option->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <x-button variant="secondary">{{ __('ui.actions.apply') }}</x-button>

                @if ($filtered)
                    <x-button variant="tertiary" :href="route('sales.wholesale.index')">{{ __('ui.actions.reset') }}</x-button>
                @endif
            </form>
        </x-slot:toolbar>

        <x-slot:head>
            <tr>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink sm:px-6">{{ __('sales::wholesale.fields.number') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('sales::wholesale.fields.sale_date') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('sales::wholesale.fields.customer') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('sales::wholesale.fields.items_count') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('sales::wholesale.fields.total') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('sales::wholesale.fields.status') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink sm:px-6"><span class="sr-only">{{ __('sales::wholesale.fields.actions') }}</span></th>
            </tr>
        </x-slot:head>

        @foreach ($sales as $sale)
            <tr class="transition hover:bg-canvas/60">
                <td class="px-4 py-3 font-bold text-heading sm:px-6"><bdi dir="ltr" class="tabular-nums-ltr">{{ $sale->number }}</bdi></td>
                <td class="px-4 py-3 whitespace-nowrap tabular-nums-ltr">{{ DisplayTime::calendarDate($sale->sale_date) }}</td>
                <td class="px-4 py-3">{{ $sale->customer_name }}</td>
                <td class="px-4 py-3"><span class="tabular-nums-ltr">{{ $sale->items_count }}</span></td>
                <td class="px-4 py-3 text-end"><x-money :amount="$sale->total" /></td>
                <td class="px-4 py-3"><x-status-badge :tone="$sale->status->tone()">{{ $sale->status->label() }}</x-status-badge></td>
                <td class="px-4 py-3 text-end sm:px-6">
                    <x-button variant="tertiary" size="sm" icon="eye" :href="route('sales.wholesale.show', $sale)"
                              aria-label="{{ __('sales::wholesale.view_named', ['number' => $sale->number]) }}">
                        {{ __('ui.actions.view') }}
                    </x-button>
                </td>
            </tr>
        @endforeach

        <x-slot:empty>
            <x-icon name="receipt" class="mx-auto mb-3 size-8 text-muted" />
            @if ($filtered)
                <p class="font-bold text-heading">{{ __('sales::wholesale.empty_filtered') }}</p>
                <x-button variant="secondary" class="mt-4" :href="route('sales.wholesale.index')">{{ __('ui.actions.reset') }}</x-button>
            @else
                <p class="font-bold text-heading">{{ __('sales::wholesale.empty') }}</p>
                <x-button class="mt-4" icon="plus" :href="route('sales.wholesale.create')">{{ __('sales::wholesale.add') }}</x-button>
            @endif
        </x-slot:empty>

        <x-slot:footer>
            <x-pagination :paginator="$sales" />
        </x-slot:footer>
    </x-table>
</x-layouts.app>
