<?php

namespace App\Modules\Suppliers\Database\Factories;

use App\Modules\Suppliers\Models\Supplier;
use App\Shared\Enums\RecordStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Supplier>
 */
class SupplierFactory extends Factory
{
    protected $model = Supplier::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'مورد '.fake()->unique()->numberBetween(1, 999999),
            'phone' => null,
            'address' => null,
            'status' => RecordStatus::Active,
        ];
    }

    public function archived(): static
    {
        return $this->state(fn () => ['status' => RecordStatus::Archived]);
    }
}
