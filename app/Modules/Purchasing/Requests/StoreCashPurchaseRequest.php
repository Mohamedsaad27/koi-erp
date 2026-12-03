<?php

namespace App\Modules\Purchasing\Requests;

use App\Modules\Catalog\Queries\FindVariant;
use App\Modules\Finance\Queries\TreasuryOptions;
use App\Modules\Inventory\Queries\WarehouseOptions;
use App\Modules\Purchasing\DTOs\CashPurchase;
use App\Modules\Purchasing\DTOs\CashPurchaseLine;
use App\Modules\Purchasing\Enums\PurchaseInvoiceStatus;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Modules\Suppliers\Queries\SupplierOptions;
use App\Shared\Money\Decimal;
use App\Shared\Support\CalendarDate;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Cash purchase form. Field-level validation with Arabic messages; the action
 * re-checks every rule and computes all totals itself.
 */
class StoreCashPurchaseRequest extends FormRequest
{
    private const AMOUNT = '/^\d{1,14}(\.\d{1,2})?$/';

    public function authorize(): bool
    {
        return $this->user()->can('create', PurchaseInvoice::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'operation_key' => ['required', 'uuid'],
            'supplier_id' => ['required', 'integer', $this->selectable(fn (int $id) => app(SupplierOptions::class)->isSelectable($id))],
            'supplier_reference' => [
                'required', 'string', 'max:50',
                // A resubmission of the same form (same operation key) is not a duplicate:
                // the action returns the invoice it already recorded.
                Rule::unique('purchase_invoices', 'supplier_reference')
                    ->where('supplier_id', (int) $this->input('supplier_id'))
                    ->where('status', PurchaseInvoiceStatus::Posted->value)
                    ->ignore((string) $this->input('operation_key'), 'operation_key'),
            ],
            'invoice_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.CalendarDate::today()],
            'financial_account_id' => ['required', 'integer', $this->selectable(fn (int $id) => app(TreasuryOptions::class)->ledgerAccountId($id) !== null)],
            'location_id' => ['required', 'integer', $this->selectable(fn (int $id) => array_key_exists($id, app(WarehouseOptions::class)->receivable()))],
            'shipping_cost' => ['nullable', 'regex:'.self::AMOUNT],
            'notes' => ['nullable', 'string', 'max:500'],
            'lines' => ['required', 'array', 'min:1', 'max:100'],
            'lines.*.sku' => ['required', 'string', 'max:30', 'distinct'],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'lines.*.unit_price' => ['required', 'regex:'.self::AMOUNT, 'not_regex:/^0+(\.0+)?$/'],
            'lines.*.discount' => ['nullable', 'regex:'.self::AMOUNT],
        ];
    }

    /**
     * Unknown SKUs and discounts that leave nothing to pay, per line.
     *
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $lines = $this->input('lines');

                if (! is_array($lines) || $validator->errors()->has('lines')) {
                    return;
                }

                $skus = array_values(array_filter(array_map(fn ($line) => is_array($line) && is_string($line['sku'] ?? null) ? $line['sku'] : null, $lines)));
                $known = app(FindVariant::class)->selectableBySkus($skus);

                foreach ($lines as $index => $line) {
                    if (! is_array($line)) {
                        continue;
                    }

                    $sku = $line['sku'] ?? null;

                    if (is_string($sku) && ! $validator->errors()->has("lines.$index.sku") && ! isset($known[$sku])) {
                        $validator->errors()->add("lines.$index.sku", __('purchasing::invoices.errors.variant_not_selectable'));
                    }

                    $this->validateDiscount($validator, $index, $line);
                }
            },
        ];
    }

    public function toPurchase(): CashPurchase
    {
        return new CashPurchase(
            operationKey: $this->validated('operation_key'),
            supplierId: (int) $this->validated('supplier_id'),
            supplierReference: $this->validated('supplier_reference'),
            invoiceDate: $this->validated('invoice_date'),
            financialAccountId: (int) $this->validated('financial_account_id'),
            locationId: (int) $this->validated('location_id'),
            lines: array_values(array_map(fn (array $line) => new CashPurchaseLine(
                sku: $line['sku'],
                quantity: (int) $line['quantity'],
                unitPrice: $line['unit_price'],
                discount: $line['discount'] ?? '0',
            ), $this->validated('lines'))),
            notes: $this->validated('notes'),
            shippingCost: $this->validated('shipping_cost') ?? '0',
        );
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'supplier_id' => __('purchasing::invoices.fields.supplier'),
            'supplier_reference' => __('purchasing::invoices.fields.supplier_reference'),
            'invoice_date' => __('purchasing::invoices.fields.invoice_date'),
            'financial_account_id' => __('purchasing::invoices.fields.financial_account'),
            'location_id' => __('purchasing::invoices.fields.location'),
            'shipping_cost' => __('purchasing::invoices.fields.shipping_cost'),
            'notes' => __('purchasing::invoices.fields.notes'),
            'lines' => __('purchasing::invoices.fields.lines'),
            'lines.*.sku' => __('purchasing::invoices.fields.sku'),
            'lines.*.quantity' => __('purchasing::invoices.fields.quantity'),
            'lines.*.unit_price' => __('purchasing::invoices.fields.unit_price'),
            'lines.*.discount' => __('purchasing::invoices.fields.discount'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'operation_key.*' => __('purchasing::invoices.errors.form_expired'),
            'supplier_reference.unique' => __('purchasing::invoices.errors.duplicate_reference'),
            'invoice_date.before_or_equal' => __('purchasing::invoices.errors.invalid_date'),
            'lines.required' => __('purchasing::invoices.errors.no_lines'),
            'lines.min' => __('purchasing::invoices.errors.no_lines'),
            'lines.*.sku.distinct' => __('purchasing::invoices.errors.duplicate_variant'),
            'lines.*.unit_price.regex' => __('purchasing::invoices.errors.amount_format'),
            'lines.*.unit_price.not_regex' => __('purchasing::invoices.errors.price_positive'),
            'lines.*.discount.regex' => __('purchasing::invoices.errors.amount_format'),
            'shipping_cost.regex' => __('purchasing::invoices.errors.amount_format'),
        ];
    }

    protected function prepareForValidation(): void
    {
        $lines = $this->input('lines');

        if (is_array($lines)) {
            // Blank rows of the line editor are ignored; SKUs are matched case-insensitively.
            $lines = array_values(array_filter($lines, fn ($line) => is_array($line)
                && collect(['sku', 'quantity', 'unit_price', 'discount'])->contains(fn (string $key) => trim((string) ($line[$key] ?? '')) !== '')));

            $lines = array_map(fn (array $line) => [
                'sku' => mb_strtoupper(trim((string) ($line['sku'] ?? ''))),
                'quantity' => trim((string) ($line['quantity'] ?? '')),
                'unit_price' => trim((string) ($line['unit_price'] ?? '')),
                'discount' => trim((string) ($line['discount'] ?? '')) === '' ? null : trim((string) $line['discount']),
            ], $lines);
        }

        $this->merge([
            'supplier_reference' => trim((string) $this->input('supplier_reference')),
            'shipping_cost' => trim((string) $this->input('shipping_cost')) === '' ? null : trim((string) $this->input('shipping_cost')),
            'notes' => trim((string) $this->input('notes')) === '' ? null : trim((string) $this->input('notes')),
            'lines' => $lines,
        ]);
    }

    /**
     * @param  array<string, mixed>  $line
     */
    private function validateDiscount(Validator $validator, int $index, array $line): void
    {
        $quantity = $line['quantity'] ?? null;
        $price = $line['unit_price'] ?? null;
        $discount = $line['discount'] ?? null;

        if ($discount === null
            || $validator->errors()->hasAny(["lines.$index.quantity", "lines.$index.unit_price", "lines.$index.discount"])
            || ! is_string($price) || ! ctype_digit((string) $quantity)) {
            return;
        }

        if (Decimal::of($price)->multipliedBy((int) $quantity)->isLessThanOrEqualTo(Decimal::of($discount))) {
            $validator->errors()->add("lines.$index.discount", __('purchasing::invoices.errors.discount_too_large'));
        }
    }

    /**
     * @param  Closure(int): bool  $isSelectable
     */
    private function selectable(Closure $isSelectable): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($isSelectable) {
            if (filter_var($value, FILTER_VALIDATE_INT) !== false && ! $isSelectable((int) $value)) {
                $fail(__('purchasing::invoices.errors.not_selectable', ['attribute' => $this->attributes()[$attribute] ?? $attribute]));
            }
        };
    }
}
