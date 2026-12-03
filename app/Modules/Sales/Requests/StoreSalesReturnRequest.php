<?php

namespace App\Modules\Sales\Requests;

use App\Modules\Finance\Queries\TreasuryOptions;
use App\Modules\Sales\DTOs\SalesReturnEntry;
use App\Modules\Sales\DTOs\SalesReturnEntryLine;
use App\Modules\Sales\Enums\ReturnSettlement;
use App\Modules\Sales\Models\SalesItem;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesReturn;
use App\Modules\Sales\Queries\ReturnedQuantities;
use App\Shared\Support\CalendarDate;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * One-step sales return form: per original line, saleable and damaged units
 * (damaged need a reason), the settlement and, for an immediate refund, the
 * treasury account. Quantities above what is still returnable are shown per
 * line here; RecordSalesReturn re-checks everything under lock.
 */
class StoreSalesReturnRequest extends FormRequest
{
    private ?SalesOrder $order = null;

    public function authorize(): bool
    {
        $order = $this->order();

        return $order !== null && $this->user()->can('create', [SalesReturn::class, $order]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $order = $this->order();
        $settlements = $order === null ? [] : array_map(fn (ReturnSettlement $s) => $s->value, ReturnSettlement::forChannel($order->channel));

        return [
            'operation_key' => ['required', 'uuid'],
            'order_id' => ['required', 'integer'],
            'return_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.CalendarDate::today()],
            'settlement' => ['required', Rule::in($settlements)],
            'financial_account_id' => [
                Rule::requiredIf($this->input('settlement') === ReturnSettlement::RefundNow->value),
                'nullable', 'integer',
                $this->selectable(fn (int $id) => app(TreasuryOptions::class)->ledgerAccountId($id) !== null),
            ],
            'reason' => ['required', 'string', 'max:500'],
            'lines' => ['required', 'array', 'min:1', 'max:100'],
            'lines.*.saleable' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'lines.*.damaged' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'lines.*.damage_reason' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Lines must belong to the order, bring back at least one unit overall, stay
     * within what is still returnable, and give a reason for damaged units.
     *
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $order = $this->order();
                $lines = $this->input('lines');

                if ($order === null || ! is_array($lines) || $validator->errors()->has('lines')) {
                    return;
                }

                // A resubmit of a saved form: its units now count as returned, so let the action return the original.
                if (is_string($this->input('operation_key')) && SalesReturn::query()->where('operation_key', $this->input('operation_key'))->exists()) {
                    return;
                }

                if ($order->sale_date !== null && is_string($this->input('return_date'))
                    && ! $validator->errors()->has('return_date')
                    && $this->input('return_date') < $order->sale_date->toDateString()) {
                    $validator->errors()->add('return_date', __('sales::returns.errors.invalid_date'));
                }

                $items = SalesItem::query()->where('sales_order_id', $order->id)->get()->keyBy('id');
                $returned = app(ReturnedQuantities::class)->forOrder($order->id);
                $units = 0;

                foreach ($lines as $itemId => $line) {
                    $item = is_array($line) ? $items->get((int) $itemId) : null;

                    if ($item === null) {
                        $validator->errors()->add('lines', __('sales::returns.errors.invalid_line'));

                        return;
                    }

                    $saleable = (int) ($line['saleable'] ?? 0);
                    $damaged = (int) ($line['damaged'] ?? 0);
                    $returnable = $item->quantity - ($returned[$item->id] ?? 0);
                    $units += $saleable + $damaged;

                    if ($saleable + $damaged > $returnable && ! $validator->errors()->has("lines.$itemId.saleable") && ! $validator->errors()->has("lines.$itemId.damaged")) {
                        $validator->errors()->add("lines.$itemId.saleable", __('sales::returns.errors.quantity_above_returnable', ['sku' => $item->sku, 'returnable' => $returnable]));
                    }

                    if ($damaged > 0 && trim((string) ($line['damage_reason'] ?? '')) === '') {
                        $validator->errors()->add("lines.$itemId.damage_reason", __('sales::returns.errors.damage_reason_required'));
                    }
                }

                if ($units === 0) {
                    $validator->errors()->add('lines', __('sales::returns.errors.no_units'));
                }
            },
        ];
    }

    public function toEntry(): SalesReturnEntry
    {
        $lines = [];

        foreach ($this->validated('lines') as $itemId => $line) {
            $saleable = (int) ($line['saleable'] ?? 0);
            $damaged = (int) ($line['damaged'] ?? 0);

            if ($saleable + $damaged === 0) {
                continue;
            }

            $lines[] = new SalesReturnEntryLine(
                salesItemId: (int) $itemId,
                saleableQuantity: $saleable,
                damagedQuantity: $damaged,
                damageReason: $damaged > 0 ? ($line['damage_reason'] ?? null) : null,
            );
        }

        $settlement = ReturnSettlement::from($this->validated('settlement'));

        return new SalesReturnEntry(
            operationKey: $this->validated('operation_key'),
            orderId: (int) $this->validated('order_id'),
            returnDate: $this->validated('return_date'),
            settlement: $settlement,
            financialAccountId: $settlement === ReturnSettlement::RefundNow ? (int) $this->validated('financial_account_id') : null,
            reason: $this->validated('reason'),
            lines: $lines,
        );
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'return_date' => __('sales::returns.fields.return_date'),
            'settlement' => __('sales::returns.fields.settlement'),
            'financial_account_id' => __('sales::returns.fields.financial_account'),
            'reason' => __('sales::returns.fields.reason'),
            'lines' => __('sales::returns.fields.lines'),
            'lines.*.saleable' => __('sales::returns.fields.saleable_quantity'),
            'lines.*.damaged' => __('sales::returns.fields.damaged_quantity'),
            'lines.*.damage_reason' => __('sales::returns.fields.damage_reason'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'operation_key.*' => __('sales::returns.errors.form_expired'),
            'return_date.before_or_equal' => __('sales::returns.errors.invalid_date'),
            'financial_account_id.required' => __('sales::returns.errors.treasury_required'),
        ];
    }

    protected function prepareForValidation(): void
    {
        $lines = $this->input('lines');

        if (is_array($lines)) {
            $lines = array_map(fn ($line) => is_array($line) ? [
                'saleable' => trim((string) ($line['saleable'] ?? '')) === '' ? null : trim((string) $line['saleable']),
                'damaged' => trim((string) ($line['damaged'] ?? '')) === '' ? null : trim((string) $line['damaged']),
                'damage_reason' => trim((string) ($line['damage_reason'] ?? '')) === '' ? null : trim((string) $line['damage_reason']),
            ] : $line, $lines);
        }

        $this->merge([
            'reason' => trim((string) $this->input('reason')),
            'financial_account_id' => trim((string) $this->input('financial_account_id')) === '' ? null : $this->input('financial_account_id'),
            'lines' => $lines,
        ]);
    }

    private function order(): ?SalesOrder
    {
        $id = filter_var($this->input('order_id'), FILTER_VALIDATE_INT);

        if ($id === false) {
            return null;
        }

        return $this->order ??= SalesOrder::query()->find($id);
    }

    private function selectable(Closure $isSelectable): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($isSelectable) {
            if ($value !== null && filter_var($value, FILTER_VALIDATE_INT) !== false && ! $isSelectable((int) $value)) {
                $fail(__('sales::returns.errors.treasury_not_selectable'));
            }
        };
    }
}
