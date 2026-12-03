@php use App\Shared\Support\DisplayTime; @endphp

<x-layouts.app :title="__('purchasing::invoices.show_title', ['number' => $invoice->number])">
    <x-page-header
        :title="__('purchasing::invoices.show_title', ['number' => $invoice->number])"
        :subtitle="$supplierName"
        :breadcrumbs="[
            ['label' => __('purchasing::invoices.title'), 'href' => route('purchasing.invoices.index')],
            ['label' => __('purchasing::invoices.show_crumb')],
        ]"
    >
        <x-slot:actions>
            <x-status-badge :tone="$invoice->status->tone()">{{ $invoice->status->label() }}</x-status-badge>
            <x-button variant="secondary" icon="printer" :href="route('purchasing.invoices.print', $invoice)" target="_blank" rel="noopener">{{ __('purchasing::invoices.actions.print') }}</x-button>
            <x-button variant="secondary" icon="arrow-back" :href="route('purchasing.invoices.index')">{{ __('ui.actions.back') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-6">
        @unless ($invoice->isPosted())
            <x-alert tone="warning">{{ __('purchasing::invoices.cancelled_notice') }}</x-alert>
        @endunless

        <x-card :title="__('purchasing::invoices.sections.summary')">
            <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2 xl:grid-cols-4">
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('purchasing::invoices.fields.number') }}</dt>
                    <dd class="mt-1"><bdi dir="ltr" class="tabular-nums-ltr">{{ $invoice->number }}</bdi></dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('purchasing::invoices.fields.supplier') }}</dt>
                    <dd class="mt-1">{{ $supplierName }}</dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('purchasing::invoices.fields.supplier_reference') }}</dt>
                    <dd class="mt-1"><bdi dir="ltr">{{ $invoice->supplier_reference }}</bdi></dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('purchasing::invoices.fields.invoice_date') }}</dt>
                    <dd class="mt-1 tabular-nums-ltr">{{ DisplayTime::calendarDate($invoice->invoice_date) }}</dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('purchasing::invoices.fields.financial_account') }}</dt>
                    <dd class="mt-1">{{ $treasuryName }}</dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('purchasing::invoices.fields.location') }}</dt>
                    <dd class="mt-1">{{ $locationName }}</dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('purchasing::invoices.fields.created_by') }}</dt>
                    <dd class="mt-1">{{ $invoice->creator?->name ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('purchasing::invoices.fields.posted_at') }}</dt>
                    <dd class="mt-1 tabular-nums-ltr">{{ DisplayTime::dateTime($invoice->posted_at) }}</dd>
                </div>
                @can('view-finance')
                    <div>
                        <dt class="text-helper font-bold text-muted">{{ __('purchasing::invoices.fields.journal') }}</dt>
                        <dd class="mt-1">
                            @if ($invoice->journal_entry_id)
                                <a href="{{ route('finance.journals.show', $invoice->journal_entry_id) }}" class="font-bold text-primary underline">{{ __('purchasing::invoices.actions.view_journal') }}</a>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    @if ($invoice->cancellation_journal_id)
                        <div>
                            <dt class="text-helper font-bold text-muted">{{ __('purchasing::invoices.fields.cancellation_journal') }}</dt>
                            <dd class="mt-1"><a href="{{ route('finance.journals.show', $invoice->cancellation_journal_id) }}" class="font-bold text-primary underline">{{ __('purchasing::invoices.actions.view_journal') }}</a></dd>
                        </div>
                    @endif
                @endcan
                @if ($invoice->notes)
                    <div class="sm:col-span-2 xl:col-span-4">
                        <dt class="text-helper font-bold text-muted">{{ __('purchasing::invoices.fields.notes') }}</dt>
                        <dd class="mt-1 whitespace-pre-line">{{ $invoice->notes }}</dd>
                    </div>
                @endif
            </dl>
        </x-card>

        <x-table>
            <x-slot:toolbar>
                <h2 class="text-section font-bold text-heading">{{ __('purchasing::invoices.sections.lines') }}</h2>
            </x-slot:toolbar>

            <x-slot:head>
                <tr>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink sm:px-6">{{ __('purchasing::invoices.fields.line_no') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('purchasing::invoices.fields.variant') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('purchasing::invoices.fields.quantity') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('purchasing::invoices.fields.unit_price') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('purchasing::invoices.fields.discount') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('purchasing::invoices.fields.unit_cost') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink sm:px-6">{{ __('purchasing::invoices.fields.line_total') }}</th>
                </tr>
            </x-slot:head>

            @foreach ($invoice->items as $item)
                @php $variant = $variants[$item->variant_id] ?? null; @endphp
                <tr>
                    <td class="px-4 py-3 text-muted tabular-nums-ltr sm:px-6">{{ $item->line_no }}</td>
                    <td class="px-4 py-3">
                        <bdi dir="ltr" class="tabular-nums-ltr text-muted">{{ $variant['sku'] ?? '—' }}</bdi>
                        <span class="ms-2">{{ $variant['name'] ?? '' }}</span>
                    </td>
                    <td class="px-4 py-3 text-end tabular-nums-ltr">{{ $item->quantity }}</td>
                    <td class="px-4 py-3 text-end"><x-money :amount="$item->unit_price" /></td>
                    <td class="px-4 py-3 text-end">@if ($item->discount !== '0.00')<x-money :amount="$item->discount" />@else — @endif</td>
                    <td class="px-4 py-3 text-end whitespace-nowrap"><bdi dir="ltr" class="tabular-nums-ltr">{{ $item->unit_cost }}</bdi> {{ __('ui.currency') }}</td>
                    <td class="px-4 py-3 text-end font-bold sm:px-6"><x-money :amount="$item->line_total" /></td>
                </tr>
            @endforeach

            <tr class="bg-canvas font-bold text-heading">
                <td class="px-4 py-3 sm:px-6" colspan="6">{{ __('purchasing::invoices.fields.items_total') }}</td>
                <td class="px-4 py-3 text-end sm:px-6"><x-money :amount="$invoice->total" /></td>
            </tr>
            <tr class="bg-canvas font-bold text-heading">
                <td class="px-4 py-3 sm:px-6" colspan="6">{{ __('purchasing::invoices.fields.shipping_cost') }}</td>
                <td class="px-4 py-3 text-end sm:px-6">@if ($invoice->shipping_cost !== '0.00')<x-money :amount="$invoice->shipping_cost" />@else — @endif</td>
            </tr>
            <tr class="bg-canvas font-extrabold text-heading">
                <td class="px-4 py-3 sm:px-6" colspan="6">{{ __('purchasing::invoices.fields.paid_total') }}</td>
                <td class="px-4 py-3 text-end sm:px-6"><x-money :amount="$invoice->paidTotal()" /></td>
            </tr>
        </x-table>

        @if (! $invoice->isPosted())
            <x-card :title="__('purchasing::invoices.sections.cancellation')">
                <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div>
                        <dt class="text-helper font-bold text-muted">{{ __('purchasing::invoices.fields.cancelled_at') }}</dt>
                        <dd class="mt-1 tabular-nums-ltr">{{ DisplayTime::dateTime($invoice->cancelled_at) }}</dd>
                    </div>
                    <div>
                        <dt class="text-helper font-bold text-muted">{{ __('purchasing::invoices.fields.cancelled_by') }}</dt>
                        <dd class="mt-1">{{ $invoice->canceller?->name ?? '—' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-helper font-bold text-muted">{{ __('purchasing::invoices.fields.cancellation_reason') }}</dt>
                        <dd class="mt-1">{{ $invoice->cancellation_reason }}</dd>
                    </div>
                </dl>
            </x-card>
        @else
            @can('cancel', $invoice)
                <section class="w-full rounded-card border border-line bg-surface p-6 shadow-card 2xl:p-8">
                    <h2 class="text-section font-bold text-heading">{{ __('purchasing::invoices.sections.cancellation') }}</h2>

                    <form method="POST" action="{{ route('purchasing.invoices.cancel', $invoice) }}" data-submit-once novalidate
                          data-confirm="{{ __('purchasing::invoices.cancel_notice') }}" class="mt-5">
                        @csrf

                        <x-alert tone="warning">{{ __('purchasing::invoices.cancel_notice') }} {{ __('purchasing::invoices.cancel_blocked_hint') }}</x-alert>

                        <div class="@container mt-5">
                            <div class="grid grid-cols-1 gap-x-6 gap-y-5 @3xl:grid-cols-2">
                                <x-form.input name="reason" :label="__('purchasing::invoices.fields.cancellation_reason')" required maxlength="500" />
                            </div>
                        </div>

                        <x-form.footer>
                            <x-button variant="danger">{{ __('purchasing::invoices.actions.cancel_invoice') }}</x-button>
                        </x-form.footer>
                    </form>
                </section>
            @endcan
        @endif
    </div>
</x-layouts.app>
