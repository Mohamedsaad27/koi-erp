<?php

namespace App\Modules\Customers\Database\Factories;

use App\Modules\Customers\Enums\CustomerType;
use App\Modules\Customers\Models\Customer;
use App\Shared\Enums\RecordStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => CustomerType::Pharmacy,
            'name' => 'صيدلية '.fake()->unique()->numberBetween(1, 999999),
            'normalized_phone' => null,
            'address' => null,
            'status' => RecordStatus::Active,
        ];
    }

    public function withPhone(string $normalizedPhone): static
    {
        return $this->state(fn () => ['normalized_phone' => $normalizedPhone]);
    }
}
