<?php

namespace App\Modules\Shipping\Queries;

use App\Modules\Shipping\Models\Courier;
use App\Shared\Enums\RecordStatus;

/**
 * Courier names and eligibility for pickers and documents.
 */
class CourierOptions
{
    /**
     * Active couriers, plus an optional current one even if archived.
     *
     * @return array<int, string>
     */
    public function selectable(?int $includeId = null): array
    {
        return Courier::query()
            ->where(fn ($query) => $query
                ->where('status', RecordStatus::Active->value)
                ->when($includeId, fn ($q) => $q->orWhere('id', $includeId)))
            ->orderBy('name')
            ->limit(500)
            ->pluck('name', 'id')
            ->all();
    }

    public function isSelectable(int $courierId): bool
    {
        return Courier::query()->whereKey($courierId)->where('status', RecordStatus::Active->value)->exists();
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, string>
     */
    public function names(array $ids): array
    {
        return Courier::query()->whereIn('id', $ids)->pluck('name', 'id')->all();
    }
}
