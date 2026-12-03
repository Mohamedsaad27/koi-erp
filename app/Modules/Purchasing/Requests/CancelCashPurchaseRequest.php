<?php

namespace App\Modules\Purchasing\Requests;

use App\Modules\Purchasing\Models\PurchaseInvoice;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Owner cancellation of a posted cash purchase; a reason is mandatory.
 */
class CancelCashPurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $invoice = $this->route('invoice');

        return $invoice instanceof PurchaseInvoice && $this->user()->can('cancel', $invoice);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['reason' => __('purchasing::invoices.fields.cancellation_reason')];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['reason' => trim((string) $this->input('reason'))]);
    }
}
