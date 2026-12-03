<?php

namespace App\Modules\Shipping\Requests;

use App\Modules\Shipping\Models\Shipment;
use App\Shared\Support\CalendarDate;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Courier outcome of a shipment: delivered (with the delivery date), failed or
 * received back (each with a reason). The route name decides which.
 */
class ShipmentOutcomeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $shipment = $this->route('shipment');

        return $shipment instanceof Shipment && $this->user()->can('recordOutcome', $shipment);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        if ($this->routeIs('shipping.shipments.deliver')) {
            return [
                'delivered_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.CalendarDate::today()],
            ];
        }

        return [
            'reason' => ['required', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'delivered_on' => __('shipping::shipments.fields.delivered_on'),
            'reason' => __('shipping::shipments.fields.reason'),
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('reason')) {
            $this->merge(['reason' => trim((string) $this->input('reason'))]);
        }
    }
}
