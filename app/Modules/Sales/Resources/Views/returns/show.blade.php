@php
    use App\Modules\Sales\Enums\ReturnSettlement;
    use App\Shared\Support\DisplayTime;

    $outstanding = $return->refundOutstanding();
@endphp

<x-layouts.app :title="__('sales::returns.show_title', ['number' => $return->number])">
    <x-page-header
        :title="__('sales::returns.show_title', ['number' => $return->number])"
        :subtitle="$return->customer_name"
        :breadcrumbs="[
            ['label' => __('sales::returns.title'), 'href' => route('sales.returns.index')],
            ['label' => __('sales::returns.show_crumb')],
        ]"
    >
        <x-slot:actions>
            <x-button variant="secondary" icon="receipt" :href="$orderUrl">{{ __('sales::returns.actions.view_order') }}</x-button>
            <x-button variant="secondary" icon="arrow-back" :href="route('sales.returns.index')">{{ __('ui.actions.back') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-6">
        @if ($return->settlement === ReturnSettlement::NotPaid)
            <x-alert tone="info">{{ __('sales::returns.not_paid_notice') }}</x-alert>
        @endif

        <x-card :title="__('sales::returns.sections.summary')">
            <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2 xl:grid-cols-4">
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('sales::returns.fields.number') }}</dt>
                    <dd class="mt-1"><bdi dir="ltr" class="tabular-nums-ltr">{{ $return->number }}</bdi></dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('sales::returns.fields.order') }}</dt>
                    <dd class="mt-1">
                        <a href="{{ $orderUrl }}" class="font-bold text-primary underline"><bdi dir="ltr" class="tabular-nums-ltr">{{ $return->order_number }}</bdi></a>
                        <span class="ms-1 text-helper text-muted">{{ $return->channel->label() }}</span>
                    </dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('sales::returns.fields.customer') }}</dt>
                    <dd class="mt-1">{{ $return->customer_name }}</dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('sales::returns.fields.return_date') }}</dt>
                    <dd class="mt-1 tabular-nums-ltr">{{ DisplayTime::calendarDate($return->return_date) }}</dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('sales::returns.fields.settlement') }}</dt>
                    <dd class="mt-1">{{ __('sales::returns.settlement_short.'.$return->settlement->value) }}</dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('sales::returns.fields.location') }}</dt>
                    <dd class="mt-1">{{ $locationName }}</dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('sales::returns.fields.created_by') }}</dt>
                    <dd class="mt-1">{{ $return->creator?->name ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('sales::returns.fields.created_at') }}</dt>
                    <dd class="mt-1 tabular-nums-ltr">{{ DisplayTime::dateTime($return->created_at) }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-helper font-bold text-muted">{{ __('sales::returns.fields.reason') }}</dt>
                    <dd class="mt-1">{{ $return->reason }}</dd>
                </div>
                @can('view-finance')
                    <div>
                        <dt class="text-helper font-bold text-muted">{{ __('sales::returns.fields.journal') }}</dt>
                        <dd class="mt-1">
                            @if ($return->journal_entry_id)
                                <a href="{{ route('finance.journals.show', $return->journal_entry_id) }}" class="font-bold text-primary underline">{{ __('sales::returns.actions.view_journal') }}</a>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                @endcan
            </dl>
        </x-card>

        <x-table>
            <x-slot:toolbar>
                <h2 class="text-section font-bold text-heading">{{ __('sales::returns.sections.lines') }}</h2>
            </x-slot:toolbar>

            <x-slot:head>
                <tr>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink sm:px-6">{{ __('sales::returns.fields.variant') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('sales::returns.fields.condition') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('sales::returns.fields.quantity') }}</th>
                    @can('view-finance')
                        <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('sales::returns.fields.cost_total') }}</th>
                    @endcan
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('sales::returns.fields.damage_reason') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink sm:px-6">{{ __('sales::returns.fields.amount') }}</th>
                </tr>
            </x-slot:head>

            @foreach ($return->items as $item)
                <tr>
                    <td class="px-4 py-3 sm:px-6">
                        <bdi dir="ltr" class="tabular-nums-ltr text-muted">{{ $item->sku }}</bdi>
                        <span class="ms-2">{{ $item->name }}</span>
                    </td>
                    <td class="px-4 py-3"><x-status-badge :tone="$item->condition->tone()">{{ $item->condition->label() }}</x-status-badge></td>
                    <td class="px-4 py-3 text-end tabular-nums-ltr">{{ $item->quantity }}</td>
                    @can('view-finance')
                        <td class="px-4 py-3 text-end"><x-money :amount="$item->cost_total" /></td>
                    @endcan
                    <td class="px-4 py-3">{{ $item->damage_reason ?? '—' }}</td>
                    <td class="px-4 py-3 text-end font-bold sm:px-6"><x-money :amount="$item->amount" /></td>
                </tr>
            @endforeach

            <tr class="bg-canvas font-bold text-heading">
                <td class="px-4 py-3 sm:px-6" colspan="{{ auth()->user()->can('view-finance') ? 5 : 4 }}">{{ __('sales::returns.fields.total') }}</td>
                <td class="px-4 py-3 text-end sm:px-6"><x-money :amount="$return->total" /></td>
            </tr>
        </x-table>

        <x-card :title="__('sales::returns.sections.totals')">
            <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2 xl:grid-cols-4">
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('sales::returns.fields.total') }}</dt>
                    <dd class="mt-1 font-bold"><x-money :amount="$return->total" /></dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('sales::returns.fields.refund_due') }}</dt>
                    <dd class="mt-1 font-bold"><x-money :amount="$return->refund_due" /></dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('sales::returns.fields.refunded_total') }}</dt>
                    <dd class="mt-1 font-bold"><x-money :amount="$return->refunded_total" /></dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('sales::returns.fields.refund_outstanding') }}</dt>
                    <dd class="mt-1 font-bold"><x-money :amount="$outstanding" /></dd>
                </div>
                @can('view-finance')
                    <div>
                        <dt class="text-helper font-bold text-muted">{{ __('sales::returns.fields.restocked_cost') }}</dt>
                        <dd class="mt-1 font-bold"><x-money :amount="$return->restocked_cost" /></dd>
                    </div>
                    <div>
                        <dt class="text-helper font-bold text-muted">{{ __('sales::returns.fields.written_off_cost') }}</dt>
                        <dd class="mt-1 font-bold"><x-money :amount="$return->written_off_cost" /></dd>
                    </div>
                @endcan
            </dl>
        </x-card>

        @if ($return->refunds->isNotEmpty())
            <x-table>
                <x-slot:toolbar>
                    <h2 class="text-section font-bold text-heading">{{ __('sales::returns.sections.refunds') }}</h2>
                </x-slot:toolbar>

                <x-slot:head>
                    <tr>
                        <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink sm:px-6">{{ __('sales::returns.fields.refund_number') }}</th>
                        <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('sales::returns.fields.refund_date') }}</th>
                        <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('sales::returns.fields.financial_account') }}</th>
                        <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('sales::returns.fields.created_by') }}</th>
                        <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('sales::returns.fields.notes') }}</th>
                        <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink sm:px-6">{{ __('sales::returns.fields.refund_amount') }}</th>
                    </tr>
                </x-slot:head>

                @foreach ($return->refunds as $refund)
                    <tr>
                        <td class="px-4 py-3 sm:px-6">
                            <bdi dir="ltr" class="tabular-nums-ltr">{{ $refund->number }}</bdi>
                            @can('view-finance')
                                @if ($refund->journal_entry_id)
                                    <a href="{{ route('finance.journals.show', $refund->journal_entry_id) }}" class="ms-2 text-helper font-bold text-primary underline">{{ __('sales::returns.actions.view_journal') }}</a>
                                @endif
                            @endcan
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap tabular-nums-ltr">{{ DisplayTime::calendarDate($refund->refund_date) }}</td>
                        <td class="px-4 py-3">{{ $treasuryNames[$refund->financial_account_id] ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $refund->creator?->name ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $refund->notes ?? '—' }}</td>
                        <td class="px-4 py-3 text-end font-bold sm:px-6"><x-money :amount="$refund->amount" /></td>
                    </tr>
                @endforeach
            </x-table>
        @endif

        @if ($outstanding !== '0.00')
            @can('refund', $return)
                <section class="w-full rounded-card border border-line bg-surface p-6 shadow-card 2xl:p-8">
                    <form method="POST" action="{{ route('sales.returns.refund', $return) }}" data-submit-once novalidate>
                        @csrf
                        <input type="hidden" name="operation_key" value="{{ old('operation_key', $operationKey) }}">

                        @error('operation_key')
                            <x-alert tone="danger" class="mb-5">{{ $message }}</x-alert>
                        @enderror

                        <x-form.section :title="__('sales::returns.sections.pay_refund')">
                            <x-form.input name="amount" :label="__('sales::returns.fields.refund_amount')" :value="$outstanding"
                                          inputmode="decimal" ltr required :hint="__('sales::returns.hints.refund_amount')" />
                            <x-form.input name="refund_date" type="date" :label="__('sales::returns.fields.refund_date')"
                                          :value="$today" :min="$return->return_date->toDateString()" :max="$today" ltr required />
                            <x-form.select name="financial_account_id" :label="__('sales::returns.fields.financial_account')" required
                                           :options="['' => '—'] + $treasuryAccounts" />
                            <x-form.input name="notes" :label="__('sales::returns.fields.notes')" maxlength="500" />
                        </x-form.section>

                        <x-form.footer>
                            <x-button icon="wallet">{{ __('sales::returns.actions.pay_refund') }}</x-button>
                        </x-form.footer>
                    </form>
                </section>
            @endcan
        @elseif ($return->refund_due !== '0.00')
            <x-alert tone="success">{{ __('sales::returns.fully_refunded') }}</x-alert>
        @endif
    </div>
</x-layouts.app>
