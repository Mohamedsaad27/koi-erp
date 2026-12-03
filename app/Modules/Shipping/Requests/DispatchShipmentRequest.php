<?php

namespace App\Modules\Shipping\Requests;

use App\Modules\Shipping\Models\Shipment;
use App\Modules\Shipping\Queries\CourierOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Handing a ready COD order to a courier. Readiness and stock are re-checked by
 * the actions under row locks; this only validates the form.
 */
class DispatchShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Shipment::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'operation_key' => ['required', 'uuid'],
            'order_id' => ['required', 'integer', 'min:1'],
            'courier_id' => ['required', 'integer', 'min:1'],
            'tracking_number' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (! $validator->errors()->has('courier_id') && ! app(CourierOptions::class)->isSelectable((int) $this->input('courier_id'))) {
                    $validator->errors()->add('courier_id', __('shipping::shipments.errors.courier_not_selectable'));
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'courier_id' => __('shipping::shipments.fields.courier'),
            'tracking_number' => __('shipping::shipments.fields.tracking_number'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'operation_key.*' => __('shipping::shipments.errors.form_expired'),
            'order_id.*' => __('shipping::shipments.errors.invalid_dispatch'),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['tracking_number' => trim((string) $this->input('tracking_number'))]);
    }
}
