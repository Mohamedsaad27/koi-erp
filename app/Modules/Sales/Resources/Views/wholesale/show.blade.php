@php
    use App\Shared\Money\Decimal;
    use App\Shared\Support\DisplayTime;

    $grossProfit = Decimal::money(Decimal::of($sale->total)->minus(Decimal::of($sale->cost_total)));
@endphp

<x-layouts.app :title="__('sales::wholesale.show_title', ['number' => $sale->number])">
    <x-page-header
        :title="__('sales::wholesale.show_title', ['number' => $sale->number])"
        :subtitle="$sale->customer_name"
        :breadcrumbs="[
            ['label' => __('sales::wholesale.title'), 'href' => route('sales.wholesale.index')],
            ['label' => __('sales::wholesale.show_crumb')],
        ]"
    >
        <x-slot:actions>
            <x-status-badge :tone="$sale->status->tone()">{{ $sale->status->label() }}</x-status-badge>
            <x-button variant="secondary" icon="printer" :href="route('sales.wholesale.print', $sale)" target="_blank" rel="noopener">{{ __('sales::wholesale.actions.print') }}</x-button>
            <x-button variant="secondary" icon="arrow-back" :href="route('sales.wholesale.index')">{{ __('ui.actions.back') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-6">
        @if ($sale->isCancelled())
            <x-alert tone="warning">{{ __('sales::wholesale.cancelled_notice') }}</x-alert>
        @endif

        <x-card :title="__('sales::wholesale.sections.summary')">
            <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2 xl:grid-cols-4">
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('sales::wholesale.fields.number') }}</dt>
                    <dd class="mt-1"><bdi dir="ltr" class="tabular-nums-ltr">{{ $sale->number }}</bdi></dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('sales::wholesale.fields.customer') }}</dt>
                    <dd class="mt-1">{{ $sale->customer_name }}</dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('sales::wholesale.fields.sale_date') }}</dt>
                    <dd class="mt-1 tabular-nums-ltr">{{ DisplayTime::calendarDate($sale->sale_date) }}</dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('sales::wholesale.fields.financial_account') }}</dt>
                    <dd class="mt-1">{{ $treasuryName }}</dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('sales::wholesale.fields.location') }}</dt>
                    <dd class="mt-1">{{ $locationName }}</dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('sales::wholesale.fields.created_by') }}</dt>
                    <dd class="mt-1">{{ $sale->creator?->name ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('sales::wholesale.fields.posted_at') }}</dt>
                    <dd class="mt-1 tabular-nums-ltr">{{ DisplayTime::dateTime($sale->posted_at) }}</dd>
                </div>
                @can('view-finance')
                    <div>
                        <dt class="text-helper font-bold text-muted">{{ __('sales::wholesale.fields.journal') }}</dt>
                        <dd class="mt-1">
                            @if ($sale->journal_entry_id)
                                <a href="{{ route('finance.journals.show', $sale->journal_entry_id) }}" class="font-bold text-primary underline">{{ __('sales::wholesale.actions.view_journal') }}</a>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    @if ($sale->cancellation_journal_id)
                        <div>
                            <dt class="text-helper font-bold text-muted">{{ __('sales::wholesale.fields.cancellation_journal') }}</dt>
                            <dd class="mt-1"><a href="{{ route('finance.journals.show', $sale->cancellation_journal_id) }}" class="font-bold text-primary underline">{{ __('sales::wholesale.actions.view_journal') }}</a></dd>
                        </div>
                    @endif
                @endcan
                @if ($sale->notes)
                    <div class="sm:col-span-2 xl:col-span-4">
                        <dt class="text-helper font-bold text-muted">{{ __('sales::wholesale.fields.notes') }}</dt>
                        <dd class="mt-1 whitespace-pre-line">{{ $sale->notes }}</dd>
                    </div>
                @endif
            </dl>
        </x-card>

        <x-table>
            <x-slot:toolbar>
                <h2 class="text-section font-bold text-heading">{{ __('sales::wholesale.sections.lines') }}</h2>
            </x-slot:toolbar>

            <x-slot:head>
                <tr>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink sm:px-6">{{ __('sales::wholesale.fields.line_no') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('sales::wholesale.fields.variant') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('sales::wholesale.fields.quantity') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('sales::wholesale.fields.unit_price') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('sales::wholesale.fields.discount') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('sales::wholesale.fields.unit_cost') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink sm:px-6">{{ __('sales::wholesale.fields.line_total') }}</th>
                </tr>
            </x-slot:head>

            @foreach ($sale->items as $item)
                <tr>
                    <td class="px-4 py-3 text-muted tabular-nums-ltr sm:px-6">{{ $item->line_no }}</td>
                    <td class="px-4 py-3">
                        <bdi dir="ltr" class="tabular-nums-ltr text-muted">{{ $item->sku }}</bdi>
                        <span class="ms-2">{{ $item->name }}</span>
                    </td>
                    <td class="px-4 py-3 text-end tabular-nums-ltr">{{ $item->quantity }}</td>
                    <td class="px-4 py-3 text-end"><x-money :amount="$item->unit_price" /></td>
                    <td class="px-4 py-3 text-end">@if ($item->discount !== '0.00')<x-money :amount="$item->discount" />@else — @endif</td>
                    <td class="px-4 py-3 text-end whitespace-nowrap"><bdi dir="ltr" class="tabular-nums-ltr">{{ $item->unit_cost }}</bdi> {{ __('ui.currency') }}</td>
                    <td class="px-4 py-3 text-end font-bold sm:px-6"><x-money :amount="$item->line_total" /></td>
                </tr>
            @endforeach

            <tr class="bg-canvas font-bold text-heading">
                <td class="px-4 py-3 sm:px-6" colspan="6">{{ __('sales::wholesale.fields.total') }}</td>
                <td class="px-4 py-3 text-end sm:px-6"><x-money :amount="$sale->total" /></td>
            </tr>
        </x-table>

        @include('sales::returns.partials.order-returns', ['order' => $sale])

        <x-card :title="__('sales::wholesale.sections.profit')">
            <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-3">
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('sales::wholesale.fields.total') }}</dt>
                    <dd class="mt-1 font-bold"><x-money :amount="$sale->total" /></dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('sales::wholesale.fields.cost_total') }}</dt>
                    <dd class="mt-1 font-bold"><x-money :amount="$sale->cost_total" /></dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('sales::wholesale.fields.gross_profit') }}</dt>
                    <dd class="mt-1 font-bold"><x-money :amount="$grossProfit" /></dd>
                </div>
            </dl>
        </x-card>

        @if ($sale->isCancelled())
            <x-card :title="__('sales::wholesale.sections.cancellation')">
                <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div>
                        <dt class="text-helper font-bold text-muted">{{ __('sales::wholesale.fields.cancelled_at') }}</dt>
                        <dd class="mt-1 tabular-nums-ltr">{{ DisplayTime::dateTime($sale->cancelled_at) }}</dd>
                    </div>
                    <div>
                        <dt class="text-helper font-bold text-muted">{{ __('sales::wholesale.fields.cancelled_by') }}</dt>
                        <dd class="mt-1">{{ $sale->canceller?->name ?? '—' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-helper font-bold text-muted">{{ __('sales::wholesale.fields.cancellation_reason') }}</dt>
                        <dd class="mt-1">{{ $sale->cancellation_reason }}</dd>
                    </div>
                </dl>
            </x-card>
        @elseif ($sale->isCompleted())
            @can('cancel', $sale)
                <section class="w-full rounded-card border border-line bg-surface p-6 shadow-card 2xl:p-8">
                    <h2 class="text-section font-bold text-heading">{{ __('sales::wholesale.sections.cancellation') }}</h2>

                    <form method="POST" action="{{ route('sales.wholesale.cancel', $sale) }}" data-submit-once novalidate
                          data-confirm="{{ __('sales::wholesale.cancel_notice') }}" class="mt-5">
                        @csrf

                        <x-alert tone="warning">{{ __('sales::wholesale.cancel_notice') }}</x-alert>

                        <div class="@container mt-5">
                            <div class="grid grid-cols-1 gap-x-6 gap-y-5 @3xl:grid-cols-2">
                                <x-form.input name="reason" :label="__('sales::wholesale.fields.cancellation_reason')" required maxlength="500" />
                            </div>
                        </div>

                        <x-form.footer>
                            <x-button variant="danger">{{ __('sales::wholesale.actions.cancel_sale') }}</x-button>
                        </x-form.footer>
                    </form>
                </section>
            @endcan
        @endif
    </div>
</x-layouts.app>
