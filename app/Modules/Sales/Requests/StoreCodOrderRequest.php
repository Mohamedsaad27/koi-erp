<?php

namespace App\Modules\Sales\Requests;

use App\Modules\Catalog\Queries\FindVariant;
use App\Modules\Customers\Queries\CustomerOptions;
use App\Modules\Inventory\Queries\WarehouseOptions;
use App\Modules\Sales\DTOs\CashSaleLine;
use App\Modules\Sales\DTOs\CodOrder;
use App\Modules\Sales\Models\SalesOrder;
use App\Shared\Money\Decimal;
use App\Shared\Support\CalendarDate;
use App\Shared\Support\EgyptianPhone;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Manual COD order form. Field-level validation with Arabic messages; stock is
 * not checked here (an out-of-stock order is allowed and waits for purchase).
 * The action re-checks every rule and computes all totals itself.
 */
class StoreCodOrderRequest extends FormRequest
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
            'customer_id' => ['required', 'integer', $this->selectable(fn (int $id) => app(CustomerOptions::class)->isSelectableIndividual($id))],
            'order_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.CalendarDate::today()],
            'customer_phone' => [
                'required',
                'string',
                'max:30',
                function (string $attribute, mixed $value, Closure $fail) {
                    if (EgyptianPhone::normalize((string) $value) === null) {
                        $fail(__('sales::orders.errors.invalid_phone'));
                    }
                },
            ],
            'delivery_address' => ['required', 'string', 'max:500'],
            'location_id' => ['required', 'integer', $this->selectable(fn (int $id) => array_key_exists($id, app(WarehouseOptions::class)->receivable()))],
            'shipping_fee' => ['nullable', 'regex:'.self::AMOUNT],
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
                        $validator->errors()->add("lines.$index.sku", __('sales::orders.errors.variant_not_selectable'));
                    }

                    $this->validateDiscount($validator, $index, $line);
                }
            },
        ];
    }

    public function toOrder(): CodOrder
    {
        return new CodOrder(
            operationKey: $this->validated('operation_key'),
            customerId: (int) $this->validated('customer_id'),
            orderDate: $this->validated('order_date'),
            customerPhone: $this->validated('customer_phone'),
            deliveryAddress: $this->validated('delivery_address'),
            locationId: (int) $this->validated('location_id'),
            shippingFee: $this->validated('shipping_fee') ?? '0',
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
            'customer_id' => __('sales::orders.fields.customer'),
            'order_date' => __('sales::orders.fields.order_date'),
            'customer_phone' => __('sales::orders.fields.customer_phone'),
            'delivery_address' => __('sales::orders.fields.delivery_address'),
            'location_id' => __('sales::orders.fields.location'),
            'shipping_fee' => __('sales::orders.fields.shipping_fee'),
            'notes' => __('sales::orders.fields.notes'),
            'lines' => __('sales::orders.fields.lines'),
            'lines.*.sku' => __('sales::orders.fields.sku'),
            'lines.*.quantity' => __('sales::orders.fields.quantity'),
            'lines.*.unit_price' => __('sales::orders.fields.unit_price'),
            'lines.*.discount' => __('sales::orders.fields.discount'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'operation_key.*' => __('sales::orders.errors.form_expired'),
            'order_date.before_or_equal' => __('sales::orders.errors.invalid_date'),
            'lines.required' => __('sales::orders.errors.no_lines'),
            'lines.min' => __('sales::orders.errors.no_lines'),
            'lines.*.sku.distinct' => __('sales::orders.errors.duplicate_variant'),
            'lines.*.unit_price.regex' => __('sales::orders.errors.amount_format'),
            'lines.*.unit_price.not_regex' => __('sales::orders.errors.price_positive'),
            'lines.*.discount.regex' => __('sales::orders.errors.amount_format'),
            'shipping_fee.regex' => __('sales::orders.errors.amount_format'),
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

        $blankToNull = fn (string $key) => trim((string) $this->input($key)) === '' ? null : trim((string) $this->input($key));

        $this->merge([
            'customer_phone' => $blankToNull('customer_phone'),
            'delivery_address' => $blankToNull('delivery_address'),
            'shipping_fee' => $blankToNull('shipping_fee'),
            'notes' => $blankToNull('notes'),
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
            $validator->errors()->add("lines.$index.discount", __('sales::orders.errors.discount_too_large'));
        }
    }

    /**
     * @param  Closure(int): bool  $isSelectable
     */
    private function selectable(Closure $isSelectable): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($isSelectable) {
            if (filter_var($value, FILTER_VALIDATE_INT) !== false && ! $isSelectable((int) $value)) {
                $fail(__('sales::orders.errors.not_selectable', ['attribute' => $this->attributes()[$attribute] ?? $attribute]));
            }
        };
    }
}
