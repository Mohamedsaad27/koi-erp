@php use App\Shared\Support\DisplayTime; @endphp

<x-layouts.app :title="__('purchasing::invoices.title')">
    <x-page-header :title="__('purchasing::invoices.title')" :subtitle="__('purchasing::invoices.index_subtitle')">
        <x-slot:actions>
            @can('create', \App\Modules\Purchasing\Models\PurchaseInvoice::class)
                <x-button :href="route('purchasing.invoices.create')" icon="plus">{{ __('purchasing::invoices.add') }}</x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-table :is-empty="$invoices->isEmpty()">
        <x-slot:toolbar>
            <form method="GET" action="{{ route('purchasing.invoices.index') }}" role="search" class="flex w-full flex-wrap items-center gap-3">
                <div class="relative w-full sm:w-80">
                    <label for="q" class="sr-only">{{ __('purchasing::invoices.search_label') }}</label>
                    <x-icon name="search" class="pointer-events-none absolute inset-y-0 start-3 my-auto size-[18px] text-muted" />
                    <input id="q" name="q" type="search" value="{{ $search }}" maxlength="50"
                           placeholder="{{ __('purchasing::invoices.search_placeholder') }}" class="form-control ps-10">
                </div>

                <div class="w-full sm:w-40">
                    <label for="status" class="sr-only">{{ __('purchasing::invoices.fields.status') }}</label>
                    <select id="status" name="status" class="form-control">
                        <option value="">{{ __('purchasing::invoices.all_statuses') }}</option>
                        @foreach ($statuses as $option)
                            <option value="{{ $option->value }}" @selected($status === $option)>{{ $option->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <x-button variant="secondary">{{ __('ui.actions.apply') }}</x-button>

                @if ($filtered)
                    <x-button variant="tertiary" :href="route('purchasing.invoices.index')">{{ __('ui.actions.reset') }}</x-button>
                @endif
            </form>
        </x-slot:toolbar>

        <x-slot:head>
            <tr>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink sm:px-6">{{ __('purchasing::invoices.fields.number') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('purchasing::invoices.fields.invoice_date') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('purchasing::invoices.fields.supplier') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('purchasing::invoices.fields.supplier_reference') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('purchasing::invoices.fields.items_count') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('purchasing::invoices.fields.paid_total') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('purchasing::invoices.fields.status') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink sm:px-6"><span class="sr-only">{{ __('purchasing::invoices.fields.actions') }}</span></th>
            </tr>
        </x-slot:head>

        @foreach ($invoices as $invoice)
            <tr class="transition hover:bg-canvas/60">
                <td class="px-4 py-3 font-bold text-heading sm:px-6"><bdi dir="ltr" class="tabular-nums-ltr">{{ $invoice->number }}</bdi></td>
                <td class="px-4 py-3 whitespace-nowrap tabular-nums-ltr">{{ DisplayTime::calendarDate($invoice->invoice_date) }}</td>
                <td class="px-4 py-3">{{ $supplierNames[$invoice->supplier_id] ?? '—' }}</td>
                <td class="px-4 py-3"><bdi dir="ltr">{{ $invoice->supplier_reference }}</bdi></td>
                <td class="px-4 py-3"><span class="tabular-nums-ltr">{{ $invoice->items_count }}</span></td>
                <td class="px-4 py-3 text-end"><x-money :amount="$invoice->paidTotal()" /></td>
                <td class="px-4 py-3"><x-status-badge :tone="$invoice->status->tone()">{{ $invoice->status->label() }}</x-status-badge></td>
                <td class="px-4 py-3 text-end sm:px-6">
                    <x-button variant="tertiary" size="sm" icon="eye" :href="route('purchasing.invoices.show', $invoice)"
                              aria-label="{{ __('purchasing::invoices.view_named', ['number' => $invoice->number]) }}">
                        {{ __('ui.actions.view') }}
                    </x-button>
                </td>
            </tr>
        @endforeach

        <x-slot:empty>
            <x-icon name="receipt" class="mx-auto mb-3 size-8 text-muted" />
            @if ($filtered)
                <p class="font-bold text-heading">{{ __('purchasing::invoices.empty_filtered') }}</p>
                <x-button variant="secondary" class="mt-4" :href="route('purchasing.invoices.index')">{{ __('ui.actions.reset') }}</x-button>
            @else
                <p class="font-bold text-heading">{{ __('purchasing::invoices.empty') }}</p>
                <x-button class="mt-4" icon="plus" :href="route('purchasing.invoices.create')">{{ __('purchasing::invoices.add') }}</x-button>
            @endif
        </x-slot:empty>

        <x-slot:footer>
            <x-pagination :paginator="$invoices" />
        </x-slot:footer>
    </x-table>
</x-layouts.app>
