<?php

namespace App\Modules\Inventory\Database\Seeders;

use App\Modules\Inventory\Enums\LocationType;
use App\Modules\Inventory\Models\StockLocation;
use App\Shared\Enums\RecordStatus;
use Illuminate\Database\Seeder;

/**
 * Reference system locations: one transit and one returns location.
 * Safe to re-run: existing rows (possibly renamed) are never changed.
 */
class SystemLocationsSeeder extends Seeder
{
    public function run(): void
    {
        $systemLocations = [
            [LocationType::Transit, 'بضاعة في الطريق'],
            [LocationType::Returns, 'مرتجعات قيد الفحص'],
        ];

        foreach ($systemLocations as [$type, $name]) {
            $exists = StockLocation::query()->where('type', $type->value)->where('is_system', true)->exists();

            if ($exists) {
                continue;
            }

            $location = new StockLocation(['name' => $name]);
            $location->type = $type;
            $location->is_system = true;
            $location->status = RecordStatus::Active;
            $location->save();
        }
    }
}
