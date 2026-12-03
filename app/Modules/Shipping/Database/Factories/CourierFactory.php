<?php

namespace App\Modules\Shipping\Database\Factories;

use App\Modules\Shipping\Models\Courier;
use App\Shared\Enums\RecordStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Courier>
 */
class CourierFactory extends Factory
{
    protected $model = Courier::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'شركة شحن '.fake()->unique()->numberBetween(1, 999999),
            'normalized_phone' => null,
            'notes' => null,
            'status' => RecordStatus::Active,
        ];
    }

    public function archived(): static
    {
        return $this->state(fn () => ['status' => RecordStatus::Archived]);
    }
}
