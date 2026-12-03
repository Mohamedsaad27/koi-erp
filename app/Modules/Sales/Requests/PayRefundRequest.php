<?php

namespace App\Modules\Sales\Requests;

use App\Modules\Finance\Queries\TreasuryOptions;
use App\Modules\Sales\DTOs\RefundPayment;
use App\Modules\Sales\Models\SalesReturn;
use App\Shared\Support\CalendarDate;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Payment of (part of) the refund owed on a sales return. The amount is checked
 * against the outstanding refund again by PayRefund under lock.
 */
class PayRefundRequest extends FormRequest
{
    private const AMOUNT = '/^\d{1,14}(\.\d{1,2})?$/';

    public function authorize(): bool
    {
        $return = $this->route('return');

        return $return instanceof SalesReturn && $this->user()->can('refund', $return);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'operation_key' => ['required', 'uuid'],
            'refund_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.CalendarDate::today()],
            'financial_account_id' => ['required', 'integer', function (string $attribute, mixed $value, Closure $fail) {
                if (filter_var($value, FILTER_VALIDATE_INT) !== false && app(TreasuryOptions::class)->ledgerAccountId((int) $value) === null) {
                    $fail(__('sales::returns.errors.treasury_not_selectable'));
                }
            }],
            'amount' => ['required', 'regex:'.self::AMOUNT, 'not_regex:/^0+(\.0+)?$/'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function toPayment(): RefundPayment
    {
        /** @var SalesReturn $return */
        $return = $this->route('return');

        return new RefundPayment(
            operationKey: $this->validated('operation_key'),
            returnId: $return->id,
            refundDate: $this->validated('refund_date'),
            financialAccountId: (int) $this->validated('financial_account_id'),
            amount: $this->validated('amount'),
            notes: $this->validated('notes'),
        );
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'refund_date' => __('sales::returns.fields.refund_date'),
            'financial_account_id' => __('sales::returns.fields.financial_account'),
            'amount' => __('sales::returns.fields.refund_amount'),
            'notes' => __('sales::returns.fields.notes'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'operation_key.*' => __('sales::returns.errors.form_expired'),
            'refund_date.before_or_equal' => __('sales::returns.errors.invalid_refund_date'),
            'amount.regex' => __('sales::returns.errors.amount_format'),
            'amount.not_regex' => __('sales::returns.errors.amount_positive'),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'amount' => trim((string) $this->input('amount')),
            'notes' => trim((string) $this->input('notes')) === '' ? null : trim((string) $this->input('notes')),
        ]);
    }
}
