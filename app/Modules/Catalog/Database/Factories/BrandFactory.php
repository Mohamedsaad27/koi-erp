<?php

namespace App\Modules\Catalog\Database\Factories;

use App\Modules\Catalog\Models\Brand;
use App\Shared\Enums\RecordStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Brand>
 */
class BrandFactory extends Factory
{
    protected $model = Brand::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'ماركة '.fake()->unique()->numberBetween(1, 999999),
            'status' => RecordStatus::Active,
        ];
    }

    public function archived(): static
    {
        return $this->state(fn () => ['status' => RecordStatus::Archived]);
    }
}
