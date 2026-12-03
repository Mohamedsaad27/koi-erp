<?php

namespace App\Modules\Sales\Requests;

use App\Modules\Sales\Models\SalesOrder;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Cancellation of a COD order before it is handed to a courier; a reason is mandatory.
 */
class CancelCodOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $order = $this->route('order');

        return $order instanceof SalesOrder && $this->user()->can('cancel', $order);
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
        return ['reason' => __('sales::orders.fields.cancellation_reason')];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['reason' => trim((string) $this->input('reason'))]);
    }
}
