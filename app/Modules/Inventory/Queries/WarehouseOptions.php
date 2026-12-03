<?php

namespace App\Modules\Inventory\Queries;

use App\Modules\Inventory\Enums\LocationType;
use App\Modules\Inventory\Models\StockLocation;
use App\Shared\Enums\RecordStatus;

/**
 * Public Inventory boundary: locations that may receive owned stock (active
 * internal locations; owner decision 2026-12-02: one KOI warehouse).
 */
class WarehouseOptions
{
    /**
     * @return array<int, string>
     */
    public function receivable(): array
    {
        return StockLocation::query()
            ->where('type', LocationType::Internal->value)
            ->where('status', RecordStatus::Active->value)
            ->orderBy('name')
            ->limit(100)
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, string>
     */
    public function names(array $ids): array
    {
        return StockLocation::query()->whereIn('id', $ids)->pluck('name', 'id')->all();
    }
}
