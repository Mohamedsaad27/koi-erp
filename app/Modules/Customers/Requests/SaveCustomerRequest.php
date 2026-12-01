<?php

namespace App\Modules\Customers\Requests;

use App\Modules\Customers\Enums\CustomerType;
use App\Modules\Customers\Models\Customer;
use App\Shared\Support\EgyptianPhone;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * The phone is normalized before validation, so "+20 100 123 4567" and
 * "01001234567" are the same number for the uniqueness check.
 */
class SaveCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        $customer = $this->customer();

        return $customer
            ? $this->user()->can('update', $customer)
            : $this->user()->can('create', Customer::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(CustomerType::class)],
            'name' => ['required', 'string', 'max:200'],
            'phone' => [
                'nullable',
                'string',
                'max:30',
                function (string $attribute, mixed $value, Closure $fail) {
                    if (EgyptianPhone::normalize((string) $value) === null) {
                        $fail(__('customers::customers.errors.invalid_phone'));
                    }
                },
            ],
            'address' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Uniqueness is checked on the normalized number but reported on the
     * visible phone field. The database unique key is the race backstop.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            $normalized = $this->input('normalized_phone');

            if ($normalized === null || $validator->errors()->has('phone')) {
                return;
            }

            $taken = Customer::query()
                ->where('normalized_phone', $normalized)
                ->when($this->customer(), fn ($query, Customer $customer) => $query->whereKeyNot($customer->id))
                ->exists();

            if ($taken) {
                $validator->errors()->add('phone', __('customers::customers.errors.duplicate_phone'));
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'type' => __('customers::customers.fields.type'),
            'name' => __('customers::customers.fields.name'),
            'phone' => __('customers::customers.fields.phone'),
            'address' => __('customers::customers.fields.address'),
        ];
    }

    protected function prepareForValidation(): void
    {
        $phone = $this->filled('phone') ? trim((string) $this->input('phone')) : null;

        $this->merge([
            'name' => trim((string) $this->input('name')),
            'phone' => $phone,
            'normalized_phone' => $phone !== null ? EgyptianPhone::normalize($phone) : null,
            'address' => $this->filled('address') ? trim((string) $this->input('address')) : null,
        ]);
    }

    private function customer(): ?Customer
    {
        $customer = $this->route('customer');

        return $customer instanceof Customer ? $customer : null;
    }
}
