@php
    // Rows restored after a validation error, each with its own field errors.
    $initialRows = collect(old('lines', []))
        ->filter(fn ($line) => is_array($line))
        ->values()
        ->map(fn (array $line, int $index) => [
            'sku' => (string) ($line['sku'] ?? ''),
            'quantity' => (string) ($line['quantity'] ?? ''),
            'unit_price' => (string) ($line['unit_price'] ?? ''),
            'discount' => (string) ($line['discount'] ?? ''),
            'errors' => array_filter([
                'sku' => $errors->first("lines.$index.sku"),
                'quantity' => $errors->first("lines.$index.quantity"),
                'unit_price' => $errors->first("lines.$index.unit_price"),
                'discount' => $errors->first("lines.$index.discount"),
            ]),
        ])
        ->all();
@endphp

<x-layouts.app :title="__('purchasing::invoices.create_title')">
    <x-page-header
        :title="__('purchasing::invoices.create_title')"
        :subtitle="__('purchasing::invoices.create_subtitle')"
        :breadcrumbs="[
            ['label' => __('purchasing::invoices.title'), 'href' => route('purchasing.invoices.index')],
            ['label' => __('purchasing::invoices.create_crumb')],
        ]"
    >
        <x-slot:actions>
            <x-button variant="secondary" icon="arrow-back" :href="route('purchasing.invoices.index')">{{ __('ui.actions.back') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <form method="POST" action="{{ route('purchasing.invoices.store') }}" data-submit-once novalidate
          data-confirm="{{ __('purchasing::invoices.confirm_save') }}"
          x-on:scroll.window="closeAllPickers()" x-on:resize.window="closeAllPickers()"
          x-data="documentLines(@js($initialRows), @js($skuOptions), @js(__('ui.line_picker.unknown')))"
          x-init="shippingFee = @js((string) old('shipping_cost', ''))" class="space-y-6">
        @csrf
        <input type="hidden" name="operation_key" value="{{ old('operation_key', $operationKey) }}">

        @if ($errors->hasAny(['operation_key', 'lines']))
            <x-alert tone="danger">{{ $errors->first('operation_key') ?: $errors->first('lines') }}</x-alert>
        @endif

        <section class="w-full rounded-card border border-line bg-surface p-6 shadow-card 2xl:p-8">
            <x-form.section :title="__('purchasing::invoices.sections.header')">
                <x-form.select name="supplier_id" :label="__('purchasing::invoices.fields.supplier')" required
                               :options="['' => '—'] + $suppliers" />
                <x-form.input name="supplier_reference" :label="__('purchasing::invoices.fields.supplier_reference')"
                              :hint="__('purchasing::invoices.hints.supplier_reference')" ltr required maxlength="50" autocomplete="off" />
                <x-form.input name="invoice_date" type="date" :label="__('purchasing::invoices.fields.invoice_date')"
                              :value="$today" :max="$today" ltr required />
            </x-form.section>

            <x-form.section :title="__('purchasing::invoices.sections.payment')">
                <x-form.select name="financial_account_id" :label="__('purchasing::invoices.fields.financial_account')" required
                               :options="['' => '—'] + $treasuryAccounts" />
                <x-form.select name="location_id" :label="__('purchasing::invoices.fields.location')" required
                               :hint="__('purchasing::invoices.hints.location')"
                               :options="['' => '—'] + $locations" :selected="$defaultLocationId" />
                <x-form.input name="shipping_cost" :label="__('purchasing::invoices.fields.shipping_cost')"
                              :hint="__('purchasing::invoices.hints.shipping_cost')" ltr inputmode="decimal" placeholder="0.00"
                              maxlength="17" autocomplete="off" x-model="shippingFee" />
            </x-form.section>
        </section>

        <div class="relative min-w-0 overflow-hidden rounded-card border border-line bg-surface shadow-card">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-4 py-3 sm:px-6">
                <h2 class="text-section font-bold text-heading">{{ __('purchasing::invoices.sections.lines') }}</h2>
                <x-button type="button" variant="secondary" size="sm" icon="plus" x-on:click="addRow()">{{ __('purchasing::invoices.actions.add_line') }}</x-button>
            </div>

            <div class="relative overflow-x-auto" x-on:scroll="closeAllPickers()">
                <table class="min-w-full text-body">
                    <thead class="bg-canvas">
                        <tr>
                            <th scope="col" class="h-12 w-12 px-4 text-start font-bold text-ink sm:px-6">{{ __('purchasing::invoices.fields.line_no') }}</th>
                            <th scope="col" class="h-12 min-w-56 px-4 text-start font-bold text-ink">{{ __('purchasing::invoices.fields.sku') }}</th>
                            <th scope="col" class="h-12 min-w-28 px-4 text-start font-bold text-ink">{{ __('purchasing::invoices.fields.quantity') }}</th>
                            <th scope="col" class="h-12 min-w-36 px-4 text-start font-bold text-ink">{{ __('purchasing::invoices.fields.unit_price') }}</th>
                            <th scope="col" class="h-12 min-w-36 px-4 text-start font-bold text-ink">{{ __('purchasing::invoices.fields.discount') }}</th>
                            <th scope="col" class="h-12 min-w-32 px-4 text-end font-bold text-ink">{{ __('purchasing::invoices.fields.line_total') }}</th>
                            <th scope="col" class="h-12 px-4 sm:px-6"><span class="sr-only">{{ __('purchasing::invoices.fields.actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        <template x-for="(row, index) in rows" :key="index">
                            <tr class="align-top">
                                <td class="px-4 pt-5 text-muted tabular-nums-ltr sm:px-6" x-text="index + 1"></td>
                                <td class="px-4 py-3">
                                    <x-form.line-sku :label="__('purchasing::invoices.fields.sku')" />
                                </td>
                                <td class="px-4 py-3">
                                    <label class="sr-only" :for="`line-${index}-quantity`">{{ __('purchasing::invoices.fields.quantity') }}</label>
                                    <input :id="`line-${index}-quantity`" :name="`lines[${index}][quantity]`" x-model="row.quantity"
                                           type="number" min="1" step="1" dir="ltr" inputmode="numeric" class="form-control"
                                           :aria-invalid="row.errors?.quantity ? 'true' : null"
                                           :aria-describedby="row.errors?.quantity ? `line-${index}-quantity-error` : null">
                                    <p x-show="row.errors?.quantity" :id="`line-${index}-quantity-error`" class="mt-1 text-helper text-danger" x-text="row.errors?.quantity"></p>
                                </td>
                                <td class="px-4 py-3">
                                    <label class="sr-only" :for="`line-${index}-unit_price`">{{ __('purchasing::invoices.fields.unit_price') }}</label>
                                    <input :id="`line-${index}-unit_price`" :name="`lines[${index}][unit_price]`" x-model="row.unit_price"
                                           dir="ltr" inputmode="decimal" placeholder="0.00" class="form-control"
                                           :aria-invalid="row.errors?.unit_price ? 'true' : null"
                                           :aria-describedby="row.errors?.unit_price ? `line-${index}-unit_price-error` : null">
                                    <p x-show="row.errors?.unit_price" :id="`line-${index}-unit_price-error`" class="mt-1 text-helper text-danger" x-text="row.errors?.unit_price"></p>
                                </td>
                                <td class="px-4 py-3">
                                    <label class="sr-only" :for="`line-${index}-discount`">{{ __('purchasing::invoices.fields.discount') }}</label>
                                    <input :id="`line-${index}-discount`" :name="`lines[${index}][discount]`" x-model="row.discount"
                                           dir="ltr" inputmode="decimal" placeholder="0.00" class="form-control"
                                           :aria-invalid="row.errors?.discount ? 'true' : null"
                                           :aria-describedby="row.errors?.discount ? `line-${index}-discount-error` : null">
                                    <p x-show="row.errors?.discount" :id="`line-${index}-discount-error`" class="mt-1 text-helper text-danger" x-text="row.errors?.discount"></p>
                                </td>
                                <td class="px-4 pt-5 text-end whitespace-nowrap">
                                    <bdi dir="ltr" class="tabular-nums-ltr" x-text="formatLine(row)"></bdi>
                                </td>
                                <td class="px-4 py-3 text-end sm:px-6">
                                    <button type="button" x-on:click="removeRow(index)"
                                            class="inline-flex min-h-11 items-center justify-center rounded-control px-3 text-muted transition hover:bg-canvas hover:text-danger"
                                            :aria-label="@js(__('purchasing::invoices.actions.remove_line_named', ['number' => '__N__'])).replace('__N__', index + 1)">
                                        <x-icon name="x" />
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
            <section class="min-w-0 rounded-card border border-line bg-surface p-6 shadow-card xl:col-span-2">
                <x-form.textarea name="notes" :label="__('purchasing::invoices.fields.notes')" rows="3" maxlength="500" />
            </section>

            <section class="min-w-0 rounded-card border border-line bg-surface p-6 shadow-card">
                <h2 class="text-section font-bold text-heading">{{ __('purchasing::invoices.sections.totals') }}</h2>
                <p class="mt-4 flex items-baseline justify-between gap-3">
                    <span class="font-bold text-ink">{{ __('purchasing::invoices.fields.items_total') }}</span>
                    <span class="font-bold text-heading whitespace-nowrap"><bdi dir="ltr" class="tabular-nums-ltr" x-text="grandTotal"></bdi> <span class="text-muted">{{ __('ui.currency') }}</span></span>
                </p>
                <p class="mt-2 flex items-baseline justify-between gap-3">
                    <span class="font-bold text-ink">{{ __('purchasing::invoices.fields.shipping_cost') }}</span>
                    <span class="font-bold text-heading whitespace-nowrap"><bdi dir="ltr" class="tabular-nums-ltr" x-text="formatAmount(shippingFee)"></bdi> <span class="text-muted">{{ __('ui.currency') }}</span></span>
                </p>
                <p class="mt-3 flex items-baseline justify-between gap-3 border-t border-line pt-3">
                    <span class="font-bold text-ink">{{ __('purchasing::invoices.fields.paid_total') }}</span>
                    <span class="text-kpi font-bold text-heading whitespace-nowrap"><bdi dir="ltr" class="tabular-nums-ltr" x-text="grandTotalWith(shippingFee)"></bdi> <span class="text-body text-muted">{{ __('ui.currency') }}</span></span>
                </p>
                <p class="mt-2 text-helper text-muted">{{ __('purchasing::invoices.hints.preview') }}</p>
            </section>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3">
            <x-button icon="check-circle">{{ __('purchasing::invoices.actions.save') }}</x-button>
            <x-button variant="secondary" :href="route('purchasing.invoices.index')">{{ __('ui.actions.cancel') }}</x-button>
        </div>
    </form>
</x-layouts.app>
