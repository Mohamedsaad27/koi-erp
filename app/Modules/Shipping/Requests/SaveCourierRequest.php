<?php

namespace App\Modules\Shipping\Requests;

use App\Modules\Shipping\Models\Courier;
use App\Shared\Support\EgyptianPhone;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Courier form. The name is unique (database unique key is the race backstop).
 */
class SaveCourierRequest extends FormRequest
{
    public function authorize(): bool
    {
        $courier = $this->courier();

        return $courier
            ? $this->user()->can('update', $courier)
            : $this->user()->can('create', Courier::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150', Rule::unique('couriers', 'name')->ignore($this->courier()?->id)],
            'phone' => [
                'nullable',
                'string',
                'max:30',
                function (string $attribute, mixed $value, Closure $fail) {
                    if (EgyptianPhone::normalize((string) $value) === null) {
                        $fail(__('shipping::couriers.errors.invalid_phone'));
                    }
                },
            ],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.unique' => __('shipping::couriers.errors.duplicate_name'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('shipping::couriers.fields.name'),
            'phone' => __('shipping::couriers.fields.phone'),
            'notes' => __('shipping::couriers.fields.notes'),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'phone' => $this->filled('phone') ? trim((string) $this->input('phone')) : null,
            'notes' => $this->filled('notes') ? trim((string) $this->input('notes')) : null,
        ]);
    }

    private function courier(): ?Courier
    {
        $courier = $this->route('courier');

        return $courier instanceof Courier ? $courier : null;
    }
}
