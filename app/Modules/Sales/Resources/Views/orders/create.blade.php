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

    $customerOptions = collect($customers)
        ->map(fn (array $customer) => $customer['phone'] ? $customer['name'].' — '.$customer['phone'] : $customer['name'])
        ->all();
    $contacts = collect($customers)->map(fn (array $customer) => ['phone' => $customer['phone'], 'address' => $customer['address']])->all();
@endphp

<x-layouts.app :title="__('sales::orders.create_title')">
    <x-page-header
        :title="__('sales::orders.create_title')"
        :subtitle="__('sales::orders.create_subtitle')"
        :breadcrumbs="[
            ['label' => __('sales::orders.title'), 'href' => route('sales.orders.index')],
            ['label' => __('sales::orders.create_crumb')],
        ]"
    >
        <x-slot:actions>
            <x-button variant="secondary" icon="arrow-back" :href="route('sales.orders.index')">{{ __('ui.actions.back') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <form method="POST" action="{{ route('sales.orders.store') }}" data-submit-once novalidate
          data-confirm="{{ __('sales::orders.confirm_save') }}"
          x-on:scroll.window="closeAllPickers()" x-on:resize.window="closeAllPickers()"
          x-data="documentLines(@js($initialRows), @js($skuOptions), @js(__('ui.line_picker.unknown')))"
          x-init="shippingFee = @js((string) old('shipping_fee', ''))" class="space-y-6">
        @csrf
        <input type="hidden" name="operation_key" value="{{ old('operation_key', $operationKey) }}">

        @if ($errors->hasAny(['operation_key', 'lines']))
            <x-alert tone="danger">{{ $errors->first('operation_key') ?: $errors->first('lines') }}</x-alert>
        @endif

        <section class="w-full rounded-card border border-line bg-surface p-6 shadow-card 2xl:p-8"
                 x-data="{ contacts: @js($contacts) }">
            <x-form.section :title="__('sales::orders.sections.customer')">
                <x-form.select name="customer_id" :label="__('sales::orders.fields.customer')" required
                               :hint="__('sales::orders.hints.customer')"
                               :options="['' => '—'] + $customerOptions"
                               x-on:change="const contact = contacts[$event.target.value]; if (contact) { $refs.customerPhone.value = contact.phone ?? ''; $refs.deliveryAddress.value = contact.address ?? ''; }" />
                <x-form.input name="order_date" type="date" :label="__('sales::orders.fields.order_date')"
                              :value="$today" :max="$today" ltr required />
                <x-form.input name="customer_phone" type="tel" :label="__('sales::orders.fields.customer_phone')"
                              :hint="__('sales::orders.hints.contact')" ltr required maxlength="30" autocomplete="off" x-ref="customerPhone" />
                <x-form.textarea name="delivery_address" :label="__('sales::orders.fields.delivery_address')" rows="2" required maxlength="500" x-ref="deliveryAddress" />
            </x-form.section>

            <x-form.section :title="__('sales::orders.sections.warehouse')">
                <x-form.select name="location_id" :label="__('sales::orders.fields.location')" required
                               :options="['' => '—'] + $locations" :selected="$defaultLocationId" />
                <x-form.input name="shipping_fee" :label="__('sales::orders.fields.shipping_fee')"
                              :hint="__('sales::orders.hints.shipping_fee')" ltr inputmode="decimal" placeholder="0.00"
                              maxlength="17" autocomplete="off" x-model="shippingFee" />
            </x-form.section>
        </section>

        <div class="relative min-w-0 overflow-hidden rounded-card border border-line bg-surface shadow-card">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-4 py-3 sm:px-6">
                <div>
                    <h2 class="text-section font-bold text-heading">{{ __('sales::orders.sections.lines') }}</h2>
                    <p class="text-helper text-muted">{{ __('sales::orders.hints.price') }} {{ __('sales::orders.hints.out_of_stock_allowed') }}</p>
                </div>
                <x-button type="button" variant="secondary" size="sm" icon="plus" x-on:click="addRow()">{{ __('sales::orders.actions.add_line') }}</x-button>
            </div>

            <div class="relative overflow-x-auto" x-on:scroll="closeAllPickers()">
                <table class="min-w-full text-body">
                    <thead class="bg-canvas">
                        <tr>
                            <th scope="col" class="h-12 w-12 px-4 text-start font-bold text-ink sm:px-6">{{ __('sales::orders.fields.line_no') }}</th>
                            <th scope="col" class="h-12 min-w-56 px-4 text-start font-bold text-ink">{{ __('sales::orders.fields.sku') }}</th>
                            <th scope="col" class="h-12 min-w-28 px-4 text-start font-bold text-ink">{{ __('sales::orders.fields.quantity') }}</th>
                            <th scope="col" class="h-12 min-w-36 px-4 text-start font-bold text-ink">{{ __('sales::orders.fields.unit_price') }}</th>
                            <th scope="col" class="h-12 min-w-36 px-4 text-start font-bold text-ink">{{ __('sales::orders.fields.discount') }}</th>
                            <th scope="col" class="h-12 min-w-32 px-4 text-end font-bold text-ink">{{ __('sales::orders.fields.line_total') }}</th>
                            <th scope="col" class="h-12 px-4 sm:px-6"><span class="sr-only">{{ __('sales::orders.fields.actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        <template x-for="(row, index) in rows" :key="index">
                            <tr class="align-top">
                                <td class="px-4 pt-5 text-muted tabular-nums-ltr sm:px-6" x-text="index + 1"></td>
                                <td class="px-4 py-3">
                                    <x-form.line-sku :label="__('sales::orders.fields.sku')" />
                                </td>
                                <td class="px-4 py-3">
                                    <label class="sr-only" :for="`line-${index}-quantity`">{{ __('sales::orders.fields.quantity') }}</label>
                                    <input :id="`line-${index}-quantity`" :name="`lines[${index}][quantity]`" x-model="row.quantity"
                                           type="number" min="1" step="1" dir="ltr" inputmode="numeric" class="form-control"
                                           :aria-invalid="row.errors?.quantity ? 'true' : null"
                                           :aria-describedby="row.errors?.quantity ? `line-${index}-quantity-error` : null">
                                    <p x-show="row.errors?.quantity" :id="`line-${index}-quantity-error`" class="mt-1 text-helper text-danger" x-text="row.errors?.quantity"></p>
                                </td>
                                <td class="px-4 py-3">
                                    <label class="sr-only" :for="`line-${index}-unit_price`">{{ __('sales::orders.fields.unit_price') }}</label>
                                    <input :id="`line-${index}-unit_price`" :name="`lines[${index}][unit_price]`" x-model="row.unit_price"
                                           dir="ltr" inputmode="decimal" placeholder="0.00" class="form-control"
                                           :aria-invalid="row.errors?.unit_price ? 'true' : null"
                                           :aria-describedby="row.errors?.unit_price ? `line-${index}-unit_price-error` : null">
                                    <p x-show="row.errors?.unit_price" :id="`line-${index}-unit_price-error`" class="mt-1 text-helper text-danger" x-text="row.errors?.unit_price"></p>
                                </td>
                                <td class="px-4 py-3">
                                    <label class="sr-only" :for="`line-${index}-discount`">{{ __('sales::orders.fields.discount') }}</label>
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
                                            :aria-label="@js(__('sales::orders.actions.remove_line_named', ['number' => '__N__'])).replace('__N__', index + 1)">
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
                <x-form.textarea name="notes" :label="__('sales::orders.fields.notes')" rows="3" maxlength="500" />
            </section>

            <section class="min-w-0 rounded-card border border-line bg-surface p-6 shadow-card">
                <h2 class="text-section font-bold text-heading">{{ __('sales::orders.sections.totals') }}</h2>
                <p class="mt-4 flex items-baseline justify-between gap-3">
                    <span class="font-bold text-ink">{{ __('sales::orders.fields.items_total') }}</span>
                    <span class="font-bold text-heading whitespace-nowrap"><bdi dir="ltr" class="tabular-nums-ltr" x-text="grandTotal"></bdi> <span class="text-muted">{{ __('ui.currency') }}</span></span>
                </p>
                <p class="mt-2 flex items-baseline justify-between gap-3">
                    <span class="font-bold text-ink">{{ __('sales::orders.fields.shipping_fee') }}</span>
                    <span class="font-bold text-heading whitespace-nowrap"><bdi dir="ltr" class="tabular-nums-ltr" x-text="formatAmount(shippingFee)"></bdi> <span class="text-muted">{{ __('ui.currency') }}</span></span>
                </p>
                <p class="mt-3 flex items-baseline justify-between gap-3 border-t border-line pt-3">
                    <span class="font-bold text-ink">{{ __('sales::orders.fields.total') }}</span>
                    <span class="text-kpi font-bold text-heading whitespace-nowrap"><bdi dir="ltr" class="tabular-nums-ltr" x-text="grandTotalWith(shippingFee)"></bdi> <span class="text-body text-muted">{{ __('ui.currency') }}</span></span>
                </p>
                <p class="mt-2 text-helper text-muted">{{ __('sales::orders.hints.preview') }}</p>
            </section>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3">
            <x-button icon="check-circle">{{ __('sales::orders.actions.save') }}</x-button>
            <x-button variant="secondary" :href="route('sales.orders.index')">{{ __('ui.actions.cancel') }}</x-button>
        </div>
    </form>
</x-layouts.app>
