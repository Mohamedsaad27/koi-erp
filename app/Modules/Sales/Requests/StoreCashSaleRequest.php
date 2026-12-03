<?php

namespace App\Modules\Sales\Requests;

use App\Modules\Catalog\Queries\FindVariant;
use App\Modules\Customers\Queries\CustomerOptions;
use App\Modules\Finance\Queries\TreasuryOptions;
use App\Modules\Inventory\Queries\StockAvailability;
use App\Modules\Inventory\Queries\WarehouseOptions;
use App\Modules\Sales\DTOs\CashSale;
use App\Modules\Sales\DTOs\CashSaleLine;
use App\Modules\Sales\Models\SalesOrder;
use App\Shared\Money\Decimal;
use App\Shared\Support\CalendarDate;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Wholesale cash sale form. Field-level validation with Arabic messages,
 * including early per-line stock feedback; the action re-checks every rule under
 * row locks and computes all totals and costs itself.
 */
class StoreCashSaleRequest extends FormRequest
{
    private const AMOUNT = '/^\d{1,14}(\.\d{1,2})?$/';

    public function authorize(): bool
    {
        return $this->user()->can('create', SalesOrder::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'operation_key' => ['required', 'uuid'],
            'customer_id' => ['required', 'integer', $this->selectable(fn (int $id) => app(CustomerOptions::class)->isSelectablePharmacy($id))],
            'sale_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.CalendarDate::today()],
            'financial_account_id' => ['required', 'integer', $this->selectable(fn (int $id) => app(TreasuryOptions::class)->ledgerAccountId($id) !== null)],
            'location_id' => ['required', 'integer', $this->selectable(fn (int $id) => array_key_exists($id, app(WarehouseOptions::class)->receivable()))],
            'notes' => ['nullable', 'string', 'max:500'],
            'lines' => ['required', 'array', 'min:1', 'max:100'],
            'lines.*.sku' => ['required', 'string', 'max:30', 'distinct'],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'lines.*.unit_price' => ['required', 'regex:'.self::AMOUNT, 'not_regex:/^0+(\.0+)?$/'],
            'lines.*.discount' => ['nullable', 'regex:'.self::AMOUNT],
        ];
    }

    /**
     * Unknown SKUs, quantities above free stock and discounts that leave nothing
     * to pay, per line.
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
                $locationId = filter_var($this->input('location_id'), FILTER_VALIDATE_INT);
                $available = $locationId === false || $validator->errors()->has('location_id')
                    ? null
                    : app(StockAvailability::class)->atLocation($locationId);

                foreach ($lines as $index => $line) {
                    if (! is_array($line)) {
                        continue;
                    }

                    $sku = $line['sku'] ?? null;

                    if (is_string($sku) && ! $validator->errors()->has("lines.$index.sku") && ! isset($known[$sku])) {
                        $validator->errors()->add("lines.$index.sku", __('sales::wholesale.errors.variant_not_selectable'));
                    } elseif (is_string($sku) && isset($known[$sku]) && $available !== null && ctype_digit((string) ($line['quantity'] ?? ''))
                        && ! $validator->errors()->has("lines.$index.quantity")
                        && (int) $line['quantity'] > ($available[$known[$sku]['id']] ?? 0)) {
                        $validator->errors()->add("lines.$index.quantity", __('sales::wholesale.errors.insufficient_stock', ['available' => $available[$known[$sku]['id']] ?? 0]));
                    }

                    $this->validateDiscount($validator, $index, $line);
                }
            },
        ];
    }

    public function toSale(): CashSale
    {
        return new CashSale(
            operationKey: $this->validated('operation_key'),
            customerId: (int) $this->validated('customer_id'),
            saleDate: $this->validated('sale_date'),
            financialAccountId: (int) $this->validated('financial_account_id'),
            locationId: (int) $this->validated('location_id'),
            lines: array_values(array_map(fn (array $line) => new CashSaleLine(
                sku: $line['sku'],
                quantity: (int) $line['quantity'],
                unitPrice: $line['unit_price'],
                discount: $line['discount'] ?? '0',
            ), $this->validated('lines'))),
            notes: $this->validated('notes'),
        );
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'customer_id' => __('sales::wholesale.fields.customer'),
            'sale_date' => __('sales::wholesale.fields.sale_date'),
            'financial_account_id' => __('sales::wholesale.fields.financial_account'),
            'location_id' => __('sales::wholesale.fields.location'),
            'notes' => __('sales::wholesale.fields.notes'),
            'lines' => __('sales::wholesale.fields.lines'),
            'lines.*.sku' => __('sales::wholesale.fields.sku'),
            'lines.*.quantity' => __('sales::wholesale.fields.quantity'),
            'lines.*.unit_price' => __('sales::wholesale.fields.unit_price'),
            'lines.*.discount' => __('sales::wholesale.fields.discount'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'operation_key.*' => __('sales::wholesale.errors.form_expired'),
            'sale_date.before_or_equal' => __('sales::wholesale.errors.invalid_date'),
            'lines.required' => __('sales::wholesale.errors.no_lines'),
            'lines.min' => __('sales::wholesale.errors.no_lines'),
            'lines.*.sku.distinct' => __('sales::wholesale.errors.duplicate_variant'),
            'lines.*.unit_price.regex' => __('sales::wholesale.errors.amount_format'),
            'lines.*.unit_price.not_regex' => __('sales::wholesale.errors.price_positive'),
            'lines.*.discount.regex' => __('sales::wholesale.errors.amount_format'),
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
            $validator->errors()->add("lines.$index.discount", __('sales::wholesale.errors.discount_too_large'));
        }
    }

    /**
     * @param  Closure(int): bool  $isSelectable
     */
    private function selectable(Closure $isSelectable): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($isSelectable) {
            if (filter_var($value, FILTER_VALIDATE_INT) !== false && ! $isSelectable((int) $value)) {
                $fail(__('sales::wholesale.errors.not_selectable', ['attribute' => $this->attributes()[$attribute] ?? $attribute]));
            }
        };
    }
}
